<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Implémentation d'un générateur de nombres pseudo-aléatoires déterministe (DRBG)
 * basé sur HMAC-SHA256.
 *
 * Un DRBG (Deterministic Random Bit Generator) est un générateur qui produit
 * une suite pseudo-aléatoire reproductible à partir d'une seed (graine).
 *
 * Propriétés importantes :
 * 1. **Déterminisme** : Même seed → même suite de nombres
 * 2. **Reproductibilité** : Permet d'auditer et vérifier les tirages
 * 3. **Sécurité cryptographique** : HMAC-SHA256 garantit l'imprévisibilité
 * 4. **Pas de biais** : Distribution uniforme des valeurs
 *
 * L'algorithme suit le standard NIST SP 800-90A (HMAC_DRBG) simplifié.
 *
 * Fonctionnement :
 * - État interne : deux valeurs K (clé HMAC) et V (valeur)
 * - À chaque génération, on met à jour K et V via HMAC
 * - Pour nextInt(n), on génère des bytes et on évite les biais via rejection sampling
 *
 * @author Tirage au Sort - Pédagogique
 */
final class Drbg
{
    /**
     * Clé HMAC (32 bytes pour SHA-256).
     */
    private string $k;

    /**
     * Valeur interne (32 bytes pour SHA-256).
     */
    private string $v;

    /**
     * Initialise le générateur avec une seed.
     *
     * La seed est une chaîne arbitraire qui va initialiser l'état interne
     * du générateur (K et V) via l'algorithme HMAC_DRBG_Instantiate.
     *
     * Processus d'initialisation :
     * 1. K = 0x00 (32 bytes) et V = 0x01 (32 bytes)
     * 2. K = HMAC(K, V || 0x00 || seed)
     * 3. V = HMAC(K, V)
     * 4. K = HMAC(K, V || 0x01 || seed)
     * 5. V = HMAC(K, V)
     *
     * Cette initialisation garantit que même une seed courte ou faible
     * produira un état interne fort et bien mélangé.
     *
     * @param string $seed Graine d'initialisation (peut être n'importe quelle chaîne)
     */
    public function __construct(string $seed)
    {
        // Étape 1 : Initialisation de K et V
        // K = 32 bytes de 0x00
        $this->k = str_repeat("\x00", 32);
        // V = 32 bytes de 0x01
        $this->v = str_repeat("\x01", 32);

        // Étape 2 : Premier update avec 0x00
        $this->k = hash_hmac('sha256', $this->v."\x00".$seed, $this->k, true);
        $this->v = hash_hmac('sha256', $this->v, $this->k, true);

        // Étape 3 : Second update avec 0x01
        $this->k = hash_hmac('sha256', $this->v."\x01".$seed, $this->k, true);
        $this->v = hash_hmac('sha256', $this->v, $this->k, true);

        // À ce stade, K et V sont initialisés et prêts pour la génération
    }

    /**
     * Génère le prochain entier pseudo-aléatoire dans l'intervalle [0, max-1].
     *
     * Cette méthode garantit une distribution uniforme sans biais.
     *
     * Algorithme :
     * 1. Déterminer combien de bytes sont nécessaires pour représenter max
     * 2. Générer des bytes aléatoires via generateBytes()
     * 3. Convertir ces bytes en entier
     * 4. Si l'entier >= max, rejeter et regénérer (rejection sampling)
     * 5. Sinon, retourner l'entier
     *
     * Le rejection sampling évite le biais de modulo :
     * - Mauvaise approche : rand() % max → biais si RAND_MAX n'est pas multiple de max
     * - Bonne approche : rejeter les valeurs hors intervalle → distribution parfaitement uniforme
     *
     * Complexité : O(1) en moyenne (probabilité de rejet < 50%)
     *
     * @param int $max Borne supérieure exclusive (doit être > 0)
     *
     * @return int Entier dans [0, max-1]
     *
     * @throws \InvalidArgumentException Si max <= 0
     */
    public function nextInt(int $max): int
    {
        if ($max <= 0) {
            throw new \InvalidArgumentException("max doit être strictement positif, reçu : {$max}");
        }

        // Cas trivial : si max = 1, toujours retourner 0
        if (1 === $max) {
            return 0;
        }

        // Calculer combien de bytes on a besoin pour représenter max
        // Par exemple, max=256 nécessite 2 bytes, max=65536 nécessite 3 bytes
        $bytesNeeded = (int) ceil(log($max, 256));

        // Calculer la limite pour le rejection sampling
        // On veut rejeter les valeurs >= limit pour éviter le biais
        // limit = floor((2^(bytesNeeded*8)) / max) * max
        $maxValue = 256 ** $bytesNeeded;
        $limit = (int) floor($maxValue / $max) * $max;

        // Rejection sampling : générer jusqu'à obtenir une valeur valide
        while (true) {
            // Générer bytesNeeded bytes aléatoires
            $bytes = $this->generateBytes($bytesNeeded);

            // Convertir les bytes en entier (big-endian)
            $value = 0;
            for ($i = 0; $i < $bytesNeeded; ++$i) {
                $value = ($value << 8) | ord($bytes[$i]);
            }

            // Si la valeur est dans l'intervalle acceptable, on l'utilise
            if ($value < $limit) {
                return $value % $max;
            }

            // Sinon, on boucle et on regénère (rejection sampling)
        }
    }

    /**
     * Génère n bytes pseudo-aléatoires via HMAC_DRBG_Generate.
     *
     * C'est le cœur de l'algorithme HMAC-DRBG :
     * 1. Tant qu'on n'a pas généré assez de bytes :
     *    - V = HMAC(K, V)
     *    - Concaténer V au résultat
     * 2. Après génération, mettre à jour l'état :
     *    - K = HMAC(K, V || 0x00)
     *    - V = HMAC(K, V)
     *
     * Cette mise à jour garantit que l'état interne évolue et qu'on ne
     * peut pas prédire les valeurs futures même en connaissant les précédentes.
     *
     * @param int $length Nombre de bytes à générer
     *
     * @return string Chaîne binaire de $length bytes
     */
    private function generateBytes(int $length): string
    {
        $result = '';

        // Générer des blocs de 32 bytes (taille de SHA-256) jusqu'à avoir assez
        while (strlen($result) < $length) {
            $this->v = hash_hmac('sha256', $this->v, $this->k, true);
            $result .= $this->v;
        }

        // Tronquer au nombre exact de bytes demandés
        $result = substr($result, 0, $length);

        // Mise à jour de l'état interne (reseed)
        $this->k = hash_hmac('sha256', $this->v."\x00", $this->k, true);
        $this->v = hash_hmac('sha256', $this->v, $this->k, true);

        return $result;
    }
}
