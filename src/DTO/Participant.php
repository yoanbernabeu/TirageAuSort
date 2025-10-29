<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Représente un participant au tirage au sort.
 *
 * Cette classe est un simple conteneur de données (DTO) qui stocke
 * les informations d'un participant : son nom complet et son email.
 *
 * L'email sert d'identifiant unique : deux participants avec le même
 * email sont considérés comme identiques (règle métier : un email = une personne).
 */
final readonly class Participant
{
    /**
     * @param string $fullName Nom complet du participant
     * @param string $email    Email du participant (identifiant unique)
     */
    public function __construct(
        public string $fullName,
        public string $email,
    ) {
    }
}
