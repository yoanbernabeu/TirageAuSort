<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Exception levée lorsqu'un tirage est déjà en cours.
 *
 * Cette exception est utilisée par le système de file locking
 * pour empêcher les tirages concurrents.
 *
 * Scénario typique :
 * -----------------
 * 1. Admin A lance un tirage (acquiert le verrou)
 * 2. Admin B tente de lancer un tirage simultanément
 * 3. Le système détecte le verrou et lève cette exception
 * 4. Admin B reçoit un message "Un tirage est déjà en cours"
 *
 * Cette exception permet d'avoir un message d'erreur clair
 * et spécifique pour l'utilisateur, plutôt qu'une erreur générique.
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
final class DrawInProgressException extends DrawException
{
    /**
     * Constructeur avec message par défaut.
     *
     * Le message est fixe car il n'y a qu'un seul cas d'usage.
     */
    public function __construct()
    {
        parent::__construct('Un tirage au sort est déjà en cours. Veuillez patienter quelques instants et réessayer.');
    }
}
