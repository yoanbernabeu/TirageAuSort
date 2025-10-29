<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DrawOrchestrator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Contrôleur public pour l'affichage du tirage au sort.
 *
 * Ce contrôleur permet de :
 * - Afficher l'animation du tirage
 * - Récupérer les résultats progressivement (pour l'animation)
 *
 * Important : Aucun email n'est affiché dans le frontend public.
 * La logique métier est déléguée au service DrawOrchestrator.
 */
final class PublicController extends AbstractController
{
    public function __construct(
        private readonly DrawOrchestrator $orchestrator,
    ) {
    }

    /**
     * Page publique d'affichage du tirage.
     */
    #[Route('/', name: 'public_index', methods: ['GET'])]
    public function index(): Response
    {
        if (!$this->orchestrator->hasResults()) {
            return $this->render('public/no_results.html.twig');
        }

        return $this->render('public/index.html.twig');
    }

    /**
     * API pour récupérer les résultats du tirage.
     *
     * Retourne les gagnants sans les emails (protection RGPD).
     * Les résultats sont groupés par lot.
     */
    #[Route('/api/winners', name: 'api_winners', methods: ['GET'])]
    public function apiWinners(): JsonResponse
    {
        $result = $this->orchestrator->getResultsForPublic();

        if (!$result['success']) {
            return $this->json($result, 404);
        }

        return $this->json($result);
    }
}
