<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Exception levée lorsqu'il n'y a pas assez de participants pour un lot.
 *
 * Cette exception est levée pendant le tirage si le nombre
 * de participants éligibles est inférieur au nombre de gagnants
 * requis pour un lot donné.
 *
 * Exemple :
 * --------
 * - Participants : 10
 * - Lot 1 (iPhone) : 5 gagnants → OK
 * - Lot 2 (MacBook) : 7 gagnants → ERREUR (10 - 5 = 5 < 7)
 *
 * Cette exception permet de fournir un message d'erreur précis
 * indiquant quel lot pose problème et combien de participants
 * sont disponibles.
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
final class InsufficientParticipantsException extends DrawException
{
    /**
     * Crée une exception pour un lot nécessitant plus de participants.
     *
     * @param string $lotName   Nom du lot
     * @param int    $required  Nombre de gagnants requis
     * @param int    $available Nombre de participants disponibles
     */
    public static function forLot(string $lotName, int $required, int $available): self
    {
        return new self(
            "Pas assez de participants pour le lot '{$lotName}' : {$required} gagnants requis, seulement {$available} participants disponibles"
        );
    }

    /**
     * Crée une exception générale (tous les lots confondus).
     *
     * @param int $totalRequired  Nombre total de gagnants requis
     * @param int $totalAvailable Nombre total de participants
     */
    public static function global(int $totalRequired, int $totalAvailable): self
    {
        return new self(
            "Pas assez de participants au total : {$totalRequired} gagnants requis, seulement {$totalAvailable} participants disponibles"
        );
    }
}
