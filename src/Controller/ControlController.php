<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DrawOrchestrator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Contrôleur d'administration pour le tirage au sort.
 *
 * Ce contrôleur permet de :
 * - Afficher l'interface d'administration
 * - Lancer un nouveau tirage
 * - Supprimer les résultats
 *
 * La logique métier est déléguée au service DrawOrchestrator.
 */
#[Route('/admin', name: 'admin_')]
final class ControlController extends AbstractController
{
    public function __construct(
        private readonly DrawOrchestrator $orchestrator,
    ) {
    }

    /**
     * Page d'administration principale.
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $hasResults = $this->orchestrator->hasResults();
        $winners = [];
        $metadata = null;

        if ($hasResults) {
            $result = $this->orchestrator->getResults();
            if ($result['success']) {
                $winners = $result['winners'];
                $metadata = $result['metadata'];
            }
        }

        return $this->render('admin/index.html.twig', [
            'hasResults' => $hasResults,
            'winners' => $winners,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Lance le tirage au sort.
     *
     * Délègue toute la logique métier au service DrawOrchestrator.
     */
    #[Route('/draw', name: 'draw', methods: ['POST'])]
    public function draw(): JsonResponse
    {
        $result = $this->orchestrator->executeDraw();

        if (!$result['success']) {
            return $this->json($result, 400);
        }

        return $this->json($result);
    }

    /**
     * Supprime les résultats du tirage.
     */
    #[Route('/reset', name: 'reset', methods: ['POST'])]
    public function reset(): JsonResponse
    {
        $result = $this->orchestrator->deleteResults();

        if (!$result['success']) {
            return $this->json($result, 404);
        }

        return $this->json($result);
    }
}
