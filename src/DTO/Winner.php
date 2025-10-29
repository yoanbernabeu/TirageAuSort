<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Représente un gagnant du tirage au sort.
 *
 * Cette classe associe un participant à un lot qu'il a gagné.
 * Elle est utilisée pour :
 * - Persister les résultats dans winners.csv
 * - Afficher les résultats à l'utilisateur
 *
 * Un même email ne peut gagner qu'un seul lot (règle métier stricte).
 */
final readonly class Winner
{
    /**
     * @param Participant $participant Le participant gagnant
     * @param Lot         $lot         Le lot qu'il a gagné
     */
    public function __construct(
        public Participant $participant,
        public Lot $lot,
    ) {
    }
}
