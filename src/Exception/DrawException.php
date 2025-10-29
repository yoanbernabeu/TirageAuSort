<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Exception de base pour toutes les erreurs liées au tirage au sort.
 *
 * Cette classe abstraite sert de parent à toutes les exceptions métier
 * du système de tirage. Elle permet de :
 * - Distinguer les erreurs métier des erreurs système
 * - Faciliter le catch sélectif dans les controllers
 * - Améliorer les messages d'erreur pour l'utilisateur
 *
 * Architecture :
 * -------------
 * DrawException (abstraite)
 *   ├── InvalidCsvException (fichiers CSV invalides)
 *   ├── DrawInProgressException (concurrence)
 *   └── InsufficientParticipantsException (pas assez de participants)
 *
 * Utilisation :
 * ------------
 * try {
 *     $orchestrator->executeDraw();
 * } catch (DrawException $e) {
 *     // Erreur métier attendue
 *     $logger->warning('Erreur métier', ['error' => $e->getMessage()]);
 * } catch (\Exception $e) {
 *     // Erreur système inattendue
 *     $logger->critical('Erreur système', ['exception' => $e]);
 * }
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
abstract class DrawException extends \RuntimeException
{
    /**
     * Constructeur avec message par défaut.
     *
     * @param string          $message  Message d'erreur
     * @param int             $code     Code d'erreur (optionnel)
     * @param \Throwable|null $previous Exception précédente (optionnel)
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
