<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Participant;

/**
 * Service responsable de la sélection équitable des gagnants.
 *
 * Ce service implémente l'algorithme de Fisher-Yates (ou Knuth shuffle)
 * pour sélectionner k gagnants parmi n participants de manière équitable.
 *
 * L'algorithme de Fisher-Yates garantit que :
 * 1. Toutes les permutations possibles ont la même probabilité
 * 2. Pas de biais dans la sélection
 * 3. Complexité linéaire O(n)
 * 4. Reproductibilité via le DRBG
 *
 * Principe de Fisher-Yates :
 * - Parcourir le tableau de la fin vers le début
 * - À chaque position i, échanger l'élément avec un autre choisi aléatoirement
 *   parmi les positions 0..i
 * - Les k premiers éléments après shuffle sont les gagnants
 *
 * @author Tirage au Sort - Pédagogique
 */
final class DrawEngine
{
    /**
     * Sélectionne k gagnants parmi les participants éligibles.
     *
     * Cette méthode utilise l'algorithme de Fisher-Yates pour mélanger
     * aléatoirement les participants, puis retourne les k premiers.
     *
     * Algorithme de Fisher-Yates (version moderne, in-place) :
     * 1. Pour i allant de n-1 à 1 :
     *    - Choisir j aléatoirement dans [0, i]
     *    - Échanger array[i] et array[j]
     * 2. Les k premiers éléments du tableau mélangé sont les gagnants
     *
     * Propriétés mathématiques :
     * - Chaque permutation a une probabilité de 1/n!
     * - Pour k < n, chaque sous-ensemble de taille k a une probabilité de 1/C(n,k)
     * - Aucun biais statistique (si le RNG est équitable)
     *
     * Complexité :
     * - Temps : O(n) où n = nombre de participants
     * - Espace : O(n) pour la copie du tableau (on ne modifie pas l'original)
     *
     * Sécurité/Reproductibilité :
     * - Le DRBG passé en paramètre garantit la reproductibilité
     * - Même seed → même ordre de mélange → mêmes gagnants
     *
     * @param Participant[] $eligible Tableau des participants éligibles
     * @param int           $k        Nombre de gagnants à sélectionner (0 ≤ k ≤ count($eligible))
     * @param Drbg          $rng      Générateur pseudo-aléatoire déterministe
     *
     * @return Participant[] Tableau des k gagnants sélectionnés
     *
     * @throws \InvalidArgumentException Si k > nombre de participants
     */
    public function pickWinners(array $eligible, int $k, Drbg $rng): array
    {
        $n = count($eligible);

        // Validation : impossible de tirer plus de gagnants que de participants
        if ($k > $n) {
            throw new \InvalidArgumentException("Impossible de tirer {$k} gagnants parmi {$n} participants");
        }

        // Cas trivial : si k = 0, retourner un tableau vide
        if (0 === $k) {
            return [];
        }

        // Cas trivial : si k = n, tous les participants gagnent
        // On pourrait retourner directement $eligible, mais on shuffle quand même
        // pour que l'ordre soit aléatoire (important pour l'affichage)

        // Copie du tableau pour ne pas modifier l'original
        // (principe d'immutabilité des entrées)
        $pool = $eligible;

        // Application de l'algorithme de Fisher-Yates
        // On parcourt de la fin vers le début
        for ($i = $n - 1; $i > 0; --$i) {
            // Générer un index aléatoire j dans [0, i]
            // Note : nextInt($i + 1) retourne une valeur dans [0, i]
            $j = $rng->nextInt($i + 1);

            // Échanger les éléments aux positions i et j
            // Cet échange garantit que chaque élément a une probabilité
            // uniforme d'être à n'importe quelle position
            $temp = $pool[$i];
            $pool[$i] = $pool[$j];
            $pool[$j] = $temp;
        }

        // Après le shuffle, les k premiers éléments sont sélectionnés
        // array_slice crée un nouveau tableau avec les k premiers éléments
        // Les indices sont préservés (0, 1, 2, ..., k-1)
        return array_slice($pool, 0, $k);
    }
}
