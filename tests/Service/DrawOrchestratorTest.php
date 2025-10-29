<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\CsvReader;
use App\Service\DrawEngine;
use App\Service\DrawOrchestrator;
use App\Service\Factory\DrbgFactory;
use App\Service\Factory\WinnersFileFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Tests d'intégration pour le service DrawOrchestrator.
 *
 * Ces tests vérifient le comportement du service avec les vraies dépendances.
 * Ils constituent des tests d'intégration plutôt que des tests unitaires purs.
 *
 * Ce service orchestre l'ensemble du processus de tirage au sort :
 * - Lecture des fichiers CSV
 * - Génération du seed
 * - Tirage des gagnants
 * - Sauvegarde des résultats
 *
 * Approche TDD : les tests sont écrits en premier pour définir le comportement attendu.
 *
 * Refactoring Lead Dev :
 * ----------------------
 * ✅ Les dépendances sont injectées (CsvReader, DrawEngine, etc.)
 * ✅ Utilisation de NullLogger pour les tests (pas de logs en sortie)
 * ✅ Tests d'intégration avec vraies implémentations
 */
final class DrawOrchestratorTest extends TestCase
{
    private string $testDir;

    protected function setUp(): void
    {
        // Créer un répertoire temporaire pour les tests
        $this->testDir = sys_get_temp_dir().'/tirage_test_'.uniqid();
        mkdir($this->testDir);
    }

    protected function tearDown(): void
    {
        // Nettoyer le répertoire temporaire
        if (is_dir($this->testDir)) {
            array_map('unlink', glob($this->testDir.'/*'));
            rmdir($this->testDir);
        }
    }

    /**
     * Crée une instance de DrawOrchestrator avec les vraies dépendances pour les tests.
     */
    private function createOrchestrator(): DrawOrchestrator
    {
        return new DrawOrchestrator(
            $this->testDir,
            new CsvReader(),
            new DrawEngine(),
            new DrbgFactory(),
            new WinnersFileFactory(),
            new NullLogger()
        );
    }

    /**
     * Test : Le service doit pouvoir être instancié avec le répertoire de données.
     */
    public function testCanBeInstantiated(): void
    {
        $orchestrator = $this->createOrchestrator();
        $this->assertInstanceOf(DrawOrchestrator::class, $orchestrator);
    }

    /**
     * Test : executeDraw doit lancer un tirage complet et retourner les statistiques.
     */
    public function testExecuteDrawReturnsStatistics(): void
    {
        // Préparer les fichiers CSV de test
        $this->createTestParticipantsFile();
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $result = $orchestrator->executeDraw();

        // Vérifier la structure du résultat
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertArrayHasKey('stats', $result);

        $this->assertTrue($result['success']);
        $this->assertIsArray($result['stats']);
        $this->assertArrayHasKey('participants', $result['stats']);
        $this->assertArrayHasKey('lots', $result['stats']);
        $this->assertArrayHasKey('winners', $result['stats']);
        $this->assertArrayHasKey('seed', $result['stats']);
        $this->assertArrayHasKey('checksumParticipants', $result['stats']);
        $this->assertArrayHasKey('checksumLots', $result['stats']);

        // Vérifier que les valeurs sont cohérentes
        $this->assertEquals(5, $result['stats']['participants']);
        $this->assertEquals(2, $result['stats']['lots']);
        $this->assertEquals(3, $result['stats']['winners']); // 2 + 1
        $this->assertNotEmpty($result['stats']['seed']);
    }

    /**
     * Test : executeDraw doit créer le fichier winners.csv.
     */
    public function testExecuteDrawCreatesWinnersFile(): void
    {
        $this->createTestParticipantsFile();
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $orchestrator->executeDraw();

        $this->assertFileExists($this->testDir.'/winners.csv');
    }

    /**
     * Test : executeDraw doit retourner une erreur si participants.csv n'existe pas.
     */
    public function testExecuteDrawFailsIfParticipantsFileNotFound(): void
    {
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $result = $orchestrator->executeDraw();

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('participants.csv', $result['error']);
    }

    /**
     * Test : executeDraw doit retourner une erreur si lots.csv n'existe pas.
     */
    public function testExecuteDrawFailsIfLotsFileNotFound(): void
    {
        $this->createTestParticipantsFile();

        $orchestrator = $this->createOrchestrator();
        $result = $orchestrator->executeDraw();

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
        $this->assertStringContainsString('lots.csv', $result['error']);
    }

    /**
     * Test : getResults doit retourner les résultats du tirage.
     */
    public function testGetResultsReturnsWinners(): void
    {
        $this->createTestParticipantsFile();
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $orchestrator->executeDraw();

        $result = $orchestrator->getResults();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('winners', $result);
        $this->assertArrayHasKey('metadata', $result);
        $this->assertIsArray($result['winners']);
        $this->assertCount(3, $result['winners']);
    }

    /**
     * Test : getResults doit retourner une erreur si aucun résultat n'existe.
     */
    public function testGetResultsFailsIfNoResultsExist(): void
    {
        $orchestrator = $this->createOrchestrator();
        $result = $orchestrator->getResults();

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
    }

    /**
     * Test : getResultsForPublic doit retourner les résultats groupés par lot sans emails.
     */
    public function testGetResultsForPublicReturnsLotsWithoutEmails(): void
    {
        $this->createTestParticipantsFile();
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $orchestrator->executeDraw();

        $result = $orchestrator->getResultsForPublic();

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('lots', $result);
        $this->assertIsArray($result['lots']);
        $this->assertCount(2, $result['lots']); // 2 lots différents

        // Vérifier qu'aucun email n'est présent
        foreach ($result['lots'] as $lot) {
            $this->assertArrayHasKey('lotName', $lot);
            $this->assertArrayHasKey('winners', $lot);
            foreach ($lot['winners'] as $winner) {
                $this->assertArrayHasKey('fullName', $winner);
                $this->assertArrayNotHasKey('email', $winner);
            }
        }
    }

    /**
     * Test : hasResults doit retourner true si le fichier winners.csv existe.
     */
    public function testHasResultsReturnsTrueWhenFileExists(): void
    {
        $this->createTestParticipantsFile();
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $this->assertFalse($orchestrator->hasResults());

        $orchestrator->executeDraw();
        $this->assertTrue($orchestrator->hasResults());
    }

    /**
     * Test : deleteResults doit supprimer le fichier winners.csv.
     */
    public function testDeleteResultsRemovesWinnersFile(): void
    {
        $this->createTestParticipantsFile();
        $this->createTestLotsFile();

        $orchestrator = $this->createOrchestrator();
        $orchestrator->executeDraw();

        $this->assertTrue($orchestrator->hasResults());

        $result = $orchestrator->deleteResults();
        $this->assertTrue($result['success']);
        $this->assertFalse($orchestrator->hasResults());
    }

    /**
     * Crée un fichier participants.csv de test.
     */
    private function createTestParticipantsFile(): void
    {
        $content = <<<CSV
fullName,email
Alice Dupont,alice@example.com
Bob Martin,bob@example.com
Charlie Bernard,charlie@example.com
David Laurent,david@example.com
Emma Petit,emma@example.com
CSV;
        file_put_contents($this->testDir.'/participants.csv', $content);
    }

    /**
     * Crée un fichier lots.csv de test.
     */
    private function createTestLotsFile(): void
    {
        $content = <<<CSV
name,quantity
iPhone 15,2
MacBook Air,1
CSV;
        file_put_contents($this->testDir.'/lots.csv', $content);
    }
}
