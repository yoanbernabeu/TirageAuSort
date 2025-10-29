<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\Participant;
use App\Service\DrawEngine;
use App\Service\Drbg;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour le service DrawEngine.
 *
 * Ces tests vérifient que l'algorithme de tirage (Fisher-Yates shuffle)
 * produit des sélections équitables, sans doublon, et reproductibles.
 */
final class DrawEngineTest extends TestCase
{
    /**
     * Crée un tableau de participants pour les tests.
     *
     * @return Participant[]
     */
    private function createParticipants(int $count): array
    {
        $participants = [];
        for ($i = 1; $i <= $count; ++$i) {
            $participants[] = new Participant(
                "Participant {$i}",
                "participant{$i}@example.com"
            );
        }

        return $participants;
    }

    /**
     * Teste qu'on peut tirer k gagnants parmi n participants.
     */
    public function testPickWinnersReturnsCorrectCount(): void
    {
        $participants = $this->createParticipants(10);
        $drbg = new Drbg('test-seed');
        $engine = new DrawEngine();

        $winners = $engine->pickWinners($participants, 3, $drbg);

        $this->assertCount(3, $winners);
        foreach ($winners as $winner) {
            $this->assertInstanceOf(Participant::class, $winner);
        }
    }

    /**
     * Teste qu'il n'y a pas de doublons dans les gagnants.
     */
    public function testPickWinnersNoDuplicates(): void
    {
        $participants = $this->createParticipants(20);
        $drbg = new Drbg('no-duplicates-seed');
        $engine = new DrawEngine();

        $winners = $engine->pickWinners($participants, 10, $drbg);

        // Vérifier l'unicité via les emails
        $emails = array_map(fn ($p) => $p->email, $winners);
        $uniqueEmails = array_unique($emails);

        $this->assertCount(10, $uniqueEmails);
        $this->assertCount(10, $emails);
    }

    /**
     * Teste que tous les gagnants font partie des participants initiaux.
     */
    public function testPickWinnersAreFromOriginalPool(): void
    {
        $participants = $this->createParticipants(15);
        $drbg = new Drbg('original-pool-seed');
        $engine = new DrawEngine();

        $winners = $engine->pickWinners($participants, 5, $drbg);

        $participantEmails = array_map(fn ($p) => $p->email, $participants);

        foreach ($winners as $winner) {
            $this->assertContains($winner->email, $participantEmails);
        }
    }

    /**
     * Teste la reproductibilité : même seed = mêmes gagnants.
     */
    public function testPickWinnersReproducibility(): void
    {
        $participants = $this->createParticipants(50);
        $seed = 'reproducibility-test';

        $engine = new DrawEngine();

        // Premier tirage
        $drbg1 = new Drbg($seed);
        $winners1 = $engine->pickWinners($participants, 10, $drbg1);

        // Second tirage avec la même seed
        $drbg2 = new Drbg($seed);
        $winners2 = $engine->pickWinners($participants, 10, $drbg2);

        // Les deux listes doivent être identiques (même ordre, mêmes emails)
        $this->assertCount(count($winners1), $winners2);

        for ($i = 0; $i < count($winners1); ++$i) {
            $this->assertSame($winners1[$i]->email, $winners2[$i]->email);
        }
    }

    /**
     * Teste l'exception si k > nombre de participants.
     */
    public function testPickWinnersThrowsExceptionIfKTooLarge(): void
    {
        $participants = $this->createParticipants(5);
        $drbg = new Drbg('too-large-k');
        $engine = new DrawEngine();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Impossible de tirer 10 gagnants');
        $engine->pickWinners($participants, 10, $drbg);
    }

    /**
     * Teste le cas limite : tirer 0 gagnants.
     */
    public function testPickWinnersWithZero(): void
    {
        $participants = $this->createParticipants(10);
        $drbg = new Drbg('zero-winners');
        $engine = new DrawEngine();

        $winners = $engine->pickWinners($participants, 0, $drbg);

        $this->assertCount(0, $winners);
        $this->assertSame([], $winners);
    }

    /**
     * Teste le cas limite : tirer tous les participants.
     */
    public function testPickWinnersWithAll(): void
    {
        $participants = $this->createParticipants(5);
        $drbg = new Drbg('all-winners');
        $engine = new DrawEngine();

        $winners = $engine->pickWinners($participants, 5, $drbg);

        $this->assertCount(5, $winners);

        // Tous les participants doivent être gagnants
        $participantEmails = array_map(fn ($p) => $p->email, $participants);
        $winnerEmails = array_map(fn ($p) => $p->email, $winners);
        sort($participantEmails);
        sort($winnerEmails);

        $this->assertSame($participantEmails, $winnerEmails);
    }

    /**
     * Teste avec un seul participant.
     */
    public function testPickWinnersWithSingleParticipant(): void
    {
        $participants = $this->createParticipants(1);
        $drbg = new Drbg('single-participant');
        $engine = new DrawEngine();

        $winners = $engine->pickWinners($participants, 1, $drbg);

        $this->assertCount(1, $winners);
        $this->assertSame($participants[0]->email, $winners[0]->email);
    }

    /**
     * Teste la distribution approximativement équitable sur plusieurs tirages.
     *
     * Ce test vérifie que l'algorithme ne favorise pas systématiquement
     * certains participants. Sur 1000 tirages indépendants, chaque participant
     * devrait gagner approximativement le même nombre de fois.
     */
    public function testPickWinnersFairDistribution(): void
    {
        $participants = $this->createParticipants(10);
        $engine = new DrawEngine();

        // Compteur de victoires par participant
        $winCounts = array_fill(0, 10, 0);

        // Faire 1000 tirages indépendants (1 gagnant à chaque fois)
        for ($i = 0; $i < 1000; ++$i) {
            $drbg = new Drbg("fair-test-{$i}");
            $winners = $engine->pickWinners($participants, 1, $drbg);

            // Trouver l'index du gagnant
            $winnerEmail = $winners[0]->email;
            $index = (int) filter_var($winnerEmail, FILTER_SANITIZE_NUMBER_INT) - 1;
            ++$winCounts[$index];
        }

        // Chaque participant devrait avoir gagné entre 50 et 150 fois (10% ± 5%)
        // Sur 1000 tirages, la probabilité est 100 par participant ± écart statistique
        foreach ($winCounts as $count) {
            $this->assertGreaterThan(50, $count, 'Distribution non équitable');
            $this->assertLessThan(150, $count, 'Distribution non équitable');
        }
    }
}
