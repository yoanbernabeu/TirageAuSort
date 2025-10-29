<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DrawOrchestrator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Contrôleur de healthcheck pour le monitoring.
 *
 * Ce contrôleur expose un endpoint `/health` qui permet de :
 * - Vérifier que l'application est en ligne
 * - Vérifier que le répertoire de données est accessible
 * - Vérifier que les fichiers CSV requis sont présents
 * - Vérifier si un tirage a été effectué
 *
 * Utilisation :
 * ------------
 * - Monitoring (Datadog, New Relic, etc.)
 * - Load balancer health checks (AWS ELB, etc.)
 * - Scripts de supervision (Nagios, etc.)
 *
 * Réponses :
 * ---------
 * - 200 : Application en bonne santé
 * - 503 : Problème détecté (répertoire inaccessible, etc.)
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
final class HealthController extends AbstractController
{
    public function __construct(
        #[Autowire('%app.data_dir%')]
        private readonly string $dataDir,
        private readonly DrawOrchestrator $orchestrator,
    ) {
    }

    /**
     * Healthcheck endpoint.
     */
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function check(): JsonResponse
    {
        $checks = [
            'status' => 'ok',
            'timestamp' => time(),
            'checks' => [],
        ];

        // Check 1 : Répertoire de données accessible
        $dataDirectoryCheck = [
            'name' => 'data_directory',
            'status' => 'ok',
        ];

        if (!is_dir($this->dataDir)) {
            $dataDirectoryCheck['status'] = 'error';
            $dataDirectoryCheck['message'] = "Répertoire de données inexistant : {$this->dataDir}";
            $checks['status'] = 'error';
        } elseif (!is_readable($this->dataDir)) {
            $dataDirectoryCheck['status'] = 'error';
            $dataDirectoryCheck['message'] = "Répertoire de données non accessible en lecture : {$this->dataDir}";
            $checks['status'] = 'error';
        } elseif (!is_writable($this->dataDir)) {
            $dataDirectoryCheck['status'] = 'warning';
            $dataDirectoryCheck['message'] = "Répertoire de données non accessible en écriture : {$this->dataDir}";
            $checks['status'] = 'warning';
        }

        $checks['checks'][] = $dataDirectoryCheck;

        // Check 2 : Fichiers CSV requis
        $participantsFile = $this->dataDir.'/participants.csv';
        $lotsFile = $this->dataDir.'/lots.csv';

        $csvFilesCheck = [
            'name' => 'csv_files',
            'status' => 'ok',
            'files' => [
                'participants.csv' => file_exists($participantsFile),
                'lots.csv' => file_exists($lotsFile),
            ],
        ];

        if (!file_exists($participantsFile) || !file_exists($lotsFile)) {
            $csvFilesCheck['status'] = 'warning';
            $csvFilesCheck['message'] = 'Fichiers CSV manquants (participants.csv ou lots.csv)';
            $checks['status'] = 'warning';
        }

        $checks['checks'][] = $csvFilesCheck;

        // Check 3 : Résultats de tirage
        $winnersCheck = [
            'name' => 'draw_results',
            'status' => 'info',
            'has_results' => $this->orchestrator->hasResults(),
        ];

        $checks['checks'][] = $winnersCheck;

        // Déterminer le code de statut HTTP
        $httpStatus = ('error' === $checks['status']) ? 503 : 200;

        return $this->json($checks, $httpStatus);
    }
}
