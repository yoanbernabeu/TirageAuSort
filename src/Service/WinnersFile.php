<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Lot;
use App\DTO\Participant;
use App\DTO\Winner;

/**
 * Service de gestion du fichier winners.csv.
 *
 * Ce service est responsable de :
 * 1. Initialiser le fichier avec les métadonnées (seed, checksums)
 * 2. Écrire les gagnants de manière incrémentale
 * 3. Lire le fichier pour reconstituer les résultats
 * 4. Extraire les métadonnées pour audit et vérification
 *
 * Format du fichier winners.csv :
 * ```
 * # SEED=<seed-value>
 * # PARTICIPANTS_CHECKSUM=<sha256-hash>
 * # LOTS_CHECKSUM=<sha256-hash>
 * fullName,email,lotName
 * Jean Dupont,jean@example.com,iPhone 15 Pro
 * Marie Martin,marie@example.com,MacBook Air
 * ...
 * ```
 *
 * Les lignes commençant par # sont des métadonnées.
 * Ces métadonnées permettent de :
 * - Reproduire le tirage (avec la même seed)
 * - Vérifier que les fichiers d'entrée n'ont pas changé (checksums)
 * - Auditer les résultats
 *
 * Le fichier winners.csv est la seule source de vérité pour les résultats.
 * Aucune base de données n'est utilisée.
 *
 * @author Tirage au Sort - Pédagogique
 */
final class WinnersFile
{
    /**
     * @param string $filePath Chemin vers le fichier winners.csv
     */
    public function __construct(
        private readonly string $filePath,
    ) {
    }

    /**
     * Initialise le fichier winners.csv avec les métadonnées.
     *
     * Cette méthode crée un nouveau fichier (ou écrase l'existant) et écrit :
     * 1. Les métadonnées en commentaires (seed, checksums)
     * 2. La ligne d'en-tête CSV
     *
     * Les métadonnées permettent de :
     * - Reproduire le tirage ultérieurement
     * - Vérifier l'intégrité des fichiers d'entrée
     * - Tracer l'historique des tirages
     *
     * Format des métadonnées :
     * - # SEED=<seed> : graine du DRBG
     * - # PARTICIPANTS_CHECKSUM=<hash> : SHA-256 de participants.csv
     * - # LOTS_CHECKSUM=<hash> : SHA-256 de lots.csv
     *
     * @param string $seed                 Seed utilisée pour le DRBG
     * @param string $participantsChecksum SHA-256 du fichier participants.csv
     * @param string $lotsChecksum         SHA-256 du fichier lots.csv
     *
     * @throws \RuntimeException Si le fichier ne peut pas être créé
     */
    public function initialize(string $seed, string $participantsChecksum, string $lotsChecksum): void
    {
        // Ouvrir le fichier en écriture (écrase si existe)
        $handle = fopen($this->filePath, 'w');
        if (false === $handle) {
            throw new \RuntimeException("Impossible de créer le fichier : {$this->filePath}");
        }

        try {
            // Écrire les métadonnées sous forme de commentaires CSV
            fwrite($handle, "# SEED={$seed}\n");
            fwrite($handle, "# PARTICIPANTS_CHECKSUM={$participantsChecksum}\n");
            fwrite($handle, "# LOTS_CHECKSUM={$lotsChecksum}\n");

            // Écrire l'en-tête CSV
            fputcsv($handle, ['fullName', 'email', 'lotName'], ',', '"', '');
        } finally {
            fclose($handle);
        }
    }

    /**
     * Ajoute un gagnant à la fin du fichier winners.csv.
     *
     * Cette méthode écrit une ligne supplémentaire dans le fichier CSV
     * sans modifier les lignes existantes (écriture incrémentale).
     *
     * L'écriture incrémentale permet de :
     * - Ne pas charger tout le fichier en mémoire
     * - Écrire au fur et à mesure (utile pour les animations)
     * - Garantir la persistance même en cas d'interruption
     *
     * Le fichier doit avoir été initialisé au préalable via initialize().
     *
     * Gestion des caractères spéciaux :
     * - fputcsv() gère automatiquement l'échappement des virgules et guillemets
     * - Les noms comme "Dupont, Jean" ou 'Bon d\'achat "Premium"' sont correctement encodés
     *
     * @param Winner $winner Le gagnant à ajouter
     *
     * @throws \RuntimeException Si le fichier ne peut pas être ouvert
     */
    public function appendWinner(Winner $winner): void
    {
        // Ouvrir le fichier en mode append (ajout à la fin)
        $handle = fopen($this->filePath, 'a');
        if (false === $handle) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier : {$this->filePath}");
        }

        try {
            // Écrire la ligne CSV avec échappement automatique
            fputcsv($handle, [
                $winner->participant->fullName,
                $winner->participant->email,
                $winner->lot->name,
            ], ',', '"', '');
        } finally {
            fclose($handle);
        }
    }

    /**
     * Lit tous les gagnants depuis le fichier winners.csv.
     *
     * Cette méthode reconstruit les objets Winner (DTO) à partir du fichier CSV.
     *
     * Processus de lecture :
     * 1. Ignorer les lignes de métadonnées (commençant par #)
     * 2. Lire l'en-tête (fullName, email, lotName)
     * 3. Pour chaque ligne de données :
     *    - Créer un Participant avec fullName et email
     *    - Créer un Lot avec lotName (quantity = 1 par défaut, non stocké)
     *    - Créer un Winner associant les deux
     *
     * Note sur la quantity :
     * Le fichier winners.csv ne stocke pas la quantity du lot car elle n'est
     * plus pertinente une fois le tirage effectué. On utilise quantity = 1
     * par défaut lors de la reconstruction.
     *
     * @return Winner[] Tableau des gagnants, ou tableau vide si le fichier n'existe pas
     *
     * @throws \RuntimeException Si le fichier est illisible ou mal formaté
     */
    public function readWinners(): array
    {
        // Si le fichier n'existe pas, retourner un tableau vide
        if (!file_exists($this->filePath)) {
            return [];
        }

        $handle = fopen($this->filePath, 'r');
        if (false === $handle) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier : {$this->filePath}");
        }

        $winners = [];
        $lineNumber = 0;

        try {
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                ++$lineNumber;

                // Ignorer les lignes de métadonnées (commençant par #)
                if (isset($row[0]) && str_starts_with($row[0], '#')) {
                    continue;
                }

                // Ignorer la ligne d'en-tête
                if (isset($row[0]) && 'fullName' === $row[0]) {
                    continue;
                }

                // Vérifier qu'on a bien 3 colonnes
                if (3 !== count($row)) {
                    throw new \RuntimeException("Format invalide ligne {$lineNumber} : attendu 3 colonnes, trouvé ".count($row));
                }

                [$fullName, $email, $lotName] = $row;

                // Reconstruction des DTOs
                $participant = new Participant($fullName, $email);
                $lot = new Lot($lotName, 1); // quantity = 1 par défaut
                $winner = new Winner($participant, $lot);

                $winners[] = $winner;
            }
        } finally {
            fclose($handle);
        }

        return $winners;
    }

    /**
     * Extrait les métadonnées du fichier winners.csv.
     *
     * Cette méthode lit les lignes de commentaires au début du fichier
     * et extrait les valeurs de seed et checksums.
     *
     * Les métadonnées permettent de :
     * - Vérifier que le tirage peut être reproduit (seed)
     * - Vérifier que les fichiers d'entrée n'ont pas changé (checksums)
     * - Auditer les résultats
     *
     * Format attendu :
     * - # SEED=<valeur>
     * - # PARTICIPANTS_CHECKSUM=<valeur>
     * - # LOTS_CHECKSUM=<valeur>
     *
     * @return array{seed: string, participants_checksum: string, lots_checksum: string}|null
     *                                                                                        Tableau associatif des métadonnées, ou null si le fichier n'existe pas
     *
     * @throws \RuntimeException Si les métadonnées sont incomplètes ou mal formatées
     */
    public function getMetadata(): ?array
    {
        // Si le fichier n'existe pas, retourner null
        if (!file_exists($this->filePath)) {
            return null;
        }

        $handle = fopen($this->filePath, 'r');
        if (false === $handle) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier : {$this->filePath}");
        }

        $metadata = [];

        try {
            // Lire les premières lignes pour extraire les métadonnées
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);

                // Si la ligne ne commence pas par #, on a fini les métadonnées
                if (!str_starts_with($line, '#')) {
                    break;
                }

                // Parser la ligne de métadonnée : # KEY=VALUE
                if (preg_match('/^# ([A-Z_]+)=(.+)$/', $line, $matches)) {
                    $key = strtolower($matches[1]);
                    $value = $matches[2];
                    $metadata[$key] = $value;
                }
            }
        } finally {
            fclose($handle);
        }

        // Vérifier que toutes les métadonnées requises sont présentes
        if (!isset($metadata['seed'], $metadata['participants_checksum'], $metadata['lots_checksum'])) {
            throw new \RuntimeException("Métadonnées incomplètes dans {$this->filePath}. ".'Attendu : SEED, PARTICIPANTS_CHECKSUM, LOTS_CHECKSUM');
        }

        return $metadata;
    }

    /**
     * Vérifie si le fichier winners.csv existe.
     *
     * @return bool true si le fichier existe, false sinon
     */
    public function exists(): bool
    {
        return file_exists($this->filePath);
    }
}
