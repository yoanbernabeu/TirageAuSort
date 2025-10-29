<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\Lot;
use App\DTO\Participant;
use App\Exception\InvalidCsvException;
use App\Service\CsvReader;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour le service CsvReader.
 *
 * Ces tests vérifient la lecture, la validation et la canonicalisation
 * des fichiers CSV de participants et de lots.
 */
final class CsvReaderTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        // Création d'un répertoire temporaire pour les tests
        $this->tempDir = sys_get_temp_dir().'/tirage_test_'.uniqid();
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
     * Teste la lecture correcte d'un fichier participants.csv valide.
     */
    public function testReadParticipantsValidFile(): void
    {
        $csvContent = <<<CSV
fullName,email
Jean Dupont,jean.dupont@example.com
Marie Martin,marie.martin@example.com
Pierre Durand,pierre.durand@example.com
CSV;

        $filePath = $this->tempDir.'/participants.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();
        $participants = $reader->readParticipants($filePath);

        $this->assertCount(3, $participants);
        $this->assertInstanceOf(Participant::class, $participants[0]);
        $this->assertSame('Jean Dupont', $participants[0]->fullName);
        $this->assertSame('jean.dupont@example.com', $participants[0]->email);
    }

    /**
     * Teste la détection des doublons d'email dans participants.csv.
     */
    public function testReadParticipantsDetectsDuplicates(): void
    {
        $csvContent = <<<CSV
fullName,email
Jean Dupont,jean@example.com
Marie Martin,marie@example.com
Pierre Durand,jean@example.com
CSV;

        $filePath = $this->tempDir.'/participants.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();

        $this->expectException(InvalidCsvException::class);
        $this->expectExceptionMessage('Doublon détecté');
        $reader->readParticipants($filePath);
    }

    /**
     * Teste la normalisation des espaces et la casse des emails.
     */
    public function testReadParticipantsNormalizesData(): void
    {
        $csvContent = <<<CSV
fullName,email
  Jean Dupont  ,JEAN.DUPONT@EXAMPLE.COM
Marie Martin,  marie.martin@example.com  
CSV;

        $filePath = $this->tempDir.'/participants.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();
        $participants = $reader->readParticipants($filePath);

        $this->assertCount(2, $participants);
        // Les noms sont trimés, les emails en minuscules
        $this->assertSame('Jean Dupont', $participants[0]->fullName);
        $this->assertSame('jean.dupont@example.com', $participants[0]->email);
        $this->assertSame('Marie Martin', $participants[1]->fullName);
        $this->assertSame('marie.martin@example.com', $participants[1]->email);
    }

    /**
     * Teste la validation du format email.
     */
    public function testReadParticipantsValidatesEmailFormat(): void
    {
        $csvContent = <<<CSV
fullName,email
Jean Dupont,invalid-email
CSV;

        $filePath = $this->tempDir.'/participants.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Email invalide');
        $reader->readParticipants($filePath);
    }

    /**
     * Teste la lecture correcte d'un fichier lots.csv valide.
     */
    public function testReadLotsValidFile(): void
    {
        $csvContent = <<<CSV
name,quantity
iPhone 15 Pro,2
Bon d'achat 50€,5
MacBook Air,1
CSV;

        $filePath = $this->tempDir.'/lots.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();
        $lots = $reader->readLots($filePath);

        $this->assertCount(3, $lots);
        $this->assertInstanceOf(Lot::class, $lots[0]);
        $this->assertSame('iPhone 15 Pro', $lots[0]->name);
        $this->assertSame(2, $lots[0]->quantity);
        $this->assertSame('Bon d\'achat 50€', $lots[1]->name);
        $this->assertSame(5, $lots[1]->quantity);
    }

    /**
     * Teste la validation des quantités (doivent être positives).
     */
    public function testReadLotsValidatesPositiveQuantity(): void
    {
        $csvContent = <<<CSV
name,quantity
iPhone 15 Pro,0
CSV;

        $filePath = $this->tempDir.'/lots.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('quantité doit être strictement positive');
        $reader->readLots($filePath);
    }

    /**
     * Teste que le calcul du hash SHA-256 est stable.
     */
    public function testCalculateChecksumIsStable(): void
    {
        $csvContent = "test,data\n1,2\n3,4\n";
        $filePath = $this->tempDir.'/test.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();
        $hash1 = $reader->calculateChecksum($filePath);
        $hash2 = $reader->calculateChecksum($filePath);

        $this->assertSame($hash1, $hash2);
        $this->assertSame(64, strlen($hash1)); // SHA-256 = 64 caractères hexa
    }

    /**
     * Teste la gestion d'un fichier inexistant.
     */
    public function testReadParticipantsFileNotFound(): void
    {
        $reader = new CsvReader();

        $this->expectException(InvalidCsvException::class);
        $this->expectExceptionMessage('Fichier CSV introuvable');
        $reader->readParticipants($this->tempDir.'/nonexistent.csv');
    }

    /**
     * Teste la gestion d'un CSV vide (sans données).
     */
    public function testReadParticipantsEmptyFile(): void
    {
        $csvContent = "fullName,email\n";
        $filePath = $this->tempDir.'/participants.csv';
        file_put_contents($filePath, $csvContent);

        $reader = new CsvReader();

        $this->expectException(InvalidCsvException::class);
        $this->expectExceptionMessage('Fichier CSV vide');
        $reader->readParticipants($filePath);
    }
}
