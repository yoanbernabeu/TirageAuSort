<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\Lot;
use App\DTO\Participant;
use App\DTO\Winner;
use App\Service\WinnersFile;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour le service WinnersFile.
 *
 * Ces tests vérifient la lecture, l'écriture et la mise à jour
 * du fichier winners.csv qui sert de source de vérité pour les résultats.
 */
final class WinnersFileTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        // Création d'un répertoire temporaire pour les tests
        $this->tempDir = sys_get_temp_dir().'/winners_test_'.uniqid();
        mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        // Nettoyage du répertoire temporaire
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir.'/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tempDir);
        }
    }

    /**
     * Teste la création d'un nouveau fichier winners.csv avec métadonnées.
     */
    public function testInitializeCreatesFileWithMetadata(): void
    {
        $filePath = $this->tempDir.'/winners.csv';
        $winnersFile = new WinnersFile($filePath);

        $seed = 'test-seed-123';
        $participantsChecksum = 'abc123def456';
        $lotsChecksum = '789ghi012jkl';

        $winnersFile->initialize($seed, $participantsChecksum, $lotsChecksum);

        // Vérifier que le fichier existe
        $this->assertFileExists($filePath);

        // Lire le contenu pour vérifier les métadonnées
        $content = file_get_contents($filePath);
        $this->assertStringContainsString('# SEED='.$seed, $content);
        $this->assertStringContainsString('# PARTICIPANTS_CHECKSUM='.$participantsChecksum, $content);
        $this->assertStringContainsString('# LOTS_CHECKSUM='.$lotsChecksum, $content);
        $this->assertStringContainsString('fullName,email,lotName', $content);
    }

    /**
     * Teste l'écriture incrémentale de gagnants.
     */
    public function testAppendWinnerAddsLine(): void
    {
        $filePath = $this->tempDir.'/winners.csv';
        $winnersFile = new WinnersFile($filePath);

        $winnersFile->initialize('seed', 'checksum1', 'checksum2');

        $participant = new Participant('Jean Dupont', 'jean@example.com');
        $lot = new Lot('iPhone 15', 1);
        $winner = new Winner($participant, $lot);

        $winnersFile->appendWinner($winner);

        // Vérifier que le fichier contient le gagnant
        $content = file_get_contents($filePath);
        $this->assertStringContainsString('Jean Dupont', $content);
        $this->assertStringContainsString('jean@example.com', $content);
        $this->assertStringContainsString('iPhone 15', $content);
    }

    /**
     * Teste l'écriture de plusieurs gagnants.
     */
    public function testAppendMultipleWinners(): void
    {
        $filePath = $this->tempDir.'/winners.csv';
        $winnersFile = new WinnersFile($filePath);

        $winnersFile->initialize('seed', 'checksum1', 'checksum2');

        $winners = [
            new Winner(new Participant('Alice', 'alice@example.com'), new Lot('Lot A', 1)),
            new Winner(new Participant('Bob', 'bob@example.com'), new Lot('Lot B', 1)),
            new Winner(new Participant('Charlie', 'charlie@example.com'), new Lot('Lot A', 1)),
        ];

        foreach ($winners as $winner) {
            $winnersFile->appendWinner($winner);
        }

        // Vérifier que tous les gagnants sont présents
        $content = file_get_contents($filePath);
        $this->assertStringContainsString('Alice', $content);
        $this->assertStringContainsString('alice@example.com', $content);
        $this->assertStringContainsString('Bob', $content);
        $this->assertStringContainsString('bob@example.com', $content);
        $this->assertStringContainsString('Charlie', $content);
        $this->assertStringContainsString('charlie@example.com', $content);
    }

    /**
     * Teste la lecture complète du fichier winners.csv.
     */
    public function testReadWinnersReturnsAllWinners(): void
    {
        $filePath = $this->tempDir.'/winners.csv';

        // Créer un fichier manuellement
        $content = <<<CSV
# SEED=my-seed
# PARTICIPANTS_CHECKSUM=abc123
# LOTS_CHECKSUM=def456
fullName,email,lotName
Jean Dupont,jean@example.com,iPhone 15
Marie Martin,marie@example.com,MacBook Air
Pierre Durand,pierre@example.com,iPhone 15
CSV;
        file_put_contents($filePath, $content);

        $winnersFile = new WinnersFile($filePath);
        $winners = $winnersFile->readWinners();

        $this->assertCount(3, $winners);
        $this->assertInstanceOf(Winner::class, $winners[0]);
        $this->assertSame('Jean Dupont', $winners[0]->participant->fullName);
        $this->assertSame('jean@example.com', $winners[0]->participant->email);
        $this->assertSame('iPhone 15', $winners[0]->lot->name);
    }

    /**
     * Teste la lecture des métadonnées du fichier.
     */
    public function testGetMetadataReturnsCorrectData(): void
    {
        $filePath = $this->tempDir.'/winners.csv';

        $content = <<<CSV
# SEED=seed-12345
# PARTICIPANTS_CHECKSUM=participantshash
# LOTS_CHECKSUM=lotshash
fullName,email,lotName
CSV;
        file_put_contents($filePath, $content);

        $winnersFile = new WinnersFile($filePath);
        $metadata = $winnersFile->getMetadata();

        $this->assertSame('seed-12345', $metadata['seed']);
        $this->assertSame('participantshash', $metadata['participants_checksum']);
        $this->assertSame('lotshash', $metadata['lots_checksum']);
    }

    /**
     * Teste que la lecture d'un fichier inexistant retourne un tableau vide.
     */
    public function testReadWinnersReturnsEmptyArrayIfFileNotExists(): void
    {
        $filePath = $this->tempDir.'/nonexistent.csv';
        $winnersFile = new WinnersFile($filePath);

        $winners = $winnersFile->readWinners();

        $this->assertSame([], $winners);
    }

    /**
     * Teste que getMetadata retourne null si le fichier n'existe pas.
     */
    public function testGetMetadataReturnsNullIfFileNotExists(): void
    {
        $filePath = $this->tempDir.'/nonexistent.csv';
        $winnersFile = new WinnersFile($filePath);

        $metadata = $winnersFile->getMetadata();

        $this->assertNull($metadata);
    }

    /**
     * Teste la vérification de l'existence du fichier.
     */
    public function testExistsReturnsTrueIfFileExists(): void
    {
        $filePath = $this->tempDir.'/winners.csv';
        $winnersFile = new WinnersFile($filePath);

        $this->assertFalse($winnersFile->exists());

        $winnersFile->initialize('seed', 'c1', 'c2');

        $this->assertTrue($winnersFile->exists());
    }

    /**
     * Teste l'échappement correct des valeurs CSV (virgules, guillemets).
     */
    public function testAppendWinnerEscapesSpecialCharacters(): void
    {
        $filePath = $this->tempDir.'/winners.csv';
        $winnersFile = new WinnersFile($filePath);

        $winnersFile->initialize('seed', 'c1', 'c2');

        // Noms avec caractères spéciaux
        $participant = new Participant('Dupont, Jean "Junior"', 'jean@example.com');
        $lot = new Lot('Bon d\'achat "Premium" 50€', 1);
        $winner = new Winner($participant, $lot);

        $winnersFile->appendWinner($winner);

        // Relire et vérifier que les données sont correctes
        $winners = $winnersFile->readWinners();

        $this->assertCount(1, $winners);
        $this->assertSame('Dupont, Jean "Junior"', $winners[0]->participant->fullName);
        $this->assertSame('Bon d\'achat "Premium" 50€', $winners[0]->lot->name);
    }

    /**
     * Teste la reconstruction correcte des DTOs depuis le fichier.
     */
    public function testReadWinnersReconstructsCorrectDTOs(): void
    {
        $filePath = $this->tempDir.'/winners.csv';
        $winnersFile = new WinnersFile($filePath);

        $winnersFile->initialize('seed', 'c1', 'c2');

        $originalWinners = [
            new Winner(new Participant('Alice', 'alice@example.com'), new Lot('Lot A', 2)),
            new Winner(new Participant('Bob', 'bob@example.com'), new Lot('Lot B', 3)),
        ];

        foreach ($originalWinners as $winner) {
            $winnersFile->appendWinner($winner);
        }

        // Relire le fichier
        $readWinners = $winnersFile->readWinners();

        $this->assertCount(2, $readWinners);

        // Vérifier que les DTOs sont correctement reconstruits
        $this->assertSame('Alice', $readWinners[0]->participant->fullName);
        $this->assertSame('alice@example.com', $readWinners[0]->participant->email);
        $this->assertSame('Lot A', $readWinners[0]->lot->name);

        $this->assertSame('Bob', $readWinners[1]->participant->fullName);
        $this->assertSame('bob@example.com', $readWinners[1]->participant->email);
        $this->assertSame('Lot B', $readWinners[1]->lot->name);
    }
}
