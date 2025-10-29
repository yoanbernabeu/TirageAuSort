<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Lot;
use App\DTO\Participant;
use App\Exception\InvalidCsvException;

/**
 * Service de lecture et validation des fichiers CSV.
 *
 * Ce service est responsable de :
 * 1. Lire les fichiers participants.csv et lots.csv
 * 2. Valider le format et les données (emails, quantités, doublons)
 * 3. Normaliser les données (trim, lowercase pour emails)
 * 4. Calculer les checksums SHA-256 pour audit et reproductibilité
 * 5. Appliquer des limitations de sécurité (taille fichier, nombre de lignes)
 *
 * Tous les fichiers CSV doivent être encodés en UTF-8 avec une ligne d'en-tête.
 *
 * Sécurité Lead Dev :
 * -------------------
 * ✅ Limitation de taille : 10 Mo maximum par fichier
 * ✅ Limitation de lignes : 100 000 lignes maximum
 * ✅ Protection contre les attaques DoS (Denial of Service)
 * ✅ Prévention des Out of Memory
 *
 * @author Tirage au Sort - Pédagogique
 */
final class CsvReader
{
    /**
     * Taille maximale d'un fichier CSV (en bytes).
     * 10 Mo est largement suffisant pour 100 000 participants.
     */
    private const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10 Mo

    /**
     * Nombre maximal de lignes dans un fichier CSV.
     * Au-delà, le traitement pourrait être trop long.
     */
    private const MAX_LINES = 100_000;

    /**
     * Lit et valide le fichier participants.csv.
     *
     * Format attendu :
     * - En-tête : fullName,email
     * - Chaque ligne : nom complet, email valide
     *
     * Validations effectuées :
     * - Le fichier doit exister et contenir au moins une ligne de données
     * - Les emails doivent être valides (filter_var FILTER_VALIDATE_EMAIL)
     * - Les emails doivent être uniques (pas de doublons)
     * - Les données sont normalisées : trim sur le nom, lowercase sur l'email
     *
     * @param string $filePath Chemin vers le fichier participants.csv
     *
     * @return Participant[] Tableau des participants validés
     *
     * @throws \RuntimeException Si le fichier est invalide ou contient des erreurs
     */
    public function readParticipants(string $filePath): array
    {
        // Vérification de l'existence du fichier
        if (!file_exists($filePath)) {
            throw InvalidCsvException::fileNotFound($filePath);
        }

        // Validation de la taille du fichier (protection DoS)
        $fileSize = filesize($filePath);
        if (false === $fileSize) {
            throw new \RuntimeException("Impossible de lire la taille du fichier : {$filePath}");
        }

        if ($fileSize > self::MAX_FILE_SIZE) {
            $fileSizeMb = round($fileSize / 1024 / 1024, 2);
            $maxSizeMb = self::MAX_FILE_SIZE / 1024 / 1024;

            throw new \RuntimeException("Fichier trop volumineux : {$fileSizeMb} Mo (maximum autorisé : {$maxSizeMb} Mo)");
        }

        // Ouverture du fichier en lecture
        $handle = fopen($filePath, 'r');
        if (false === $handle) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier : {$filePath}");
        }

        $participants = [];
        $emails = []; // Pour détecter les doublons
        $lineNumber = 0;

        try {
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                ++$lineNumber;

                // Ignorer la ligne d'en-tête
                if (1 === $lineNumber) {
                    continue;
                }

                // Vérifier qu'on a bien 2 colonnes
                if (2 !== count($row)) {
                    throw new \RuntimeException("Format invalide ligne {$lineNumber} : attendu 2 colonnes, trouvé ".count($row));
                }

                [$fullName, $email] = $row;

                // Normalisation : trim des espaces
                $fullName = trim($fullName);
                $email = trim($email);

                // Normalisation : email en minuscules pour comparaison
                $emailLower = strtolower($email);

                // Validation : nom non vide
                if ('' === $fullName) {
                    throw InvalidCsvException::emptyField($lineNumber, 'fullName');
                }

                // Validation : email non vide
                if ('' === $email) {
                    throw InvalidCsvException::emptyField($lineNumber, 'email');
                }

                // Validation : format d'email valide
                if (!filter_var($emailLower, FILTER_VALIDATE_EMAIL)) {
                    throw InvalidCsvException::invalidEmail($lineNumber, $email);
                }

                // Validation : pas de doublon d'email
                if (isset($emails[$emailLower])) {
                    throw InvalidCsvException::duplicate($lineNumber, $email, 'email');
                }

                // Enregistrement de l'email pour détecter les futurs doublons
                $emails[$emailLower] = $lineNumber;

                // Création du DTO Participant
                $participants[] = new Participant($fullName, $emailLower);
            }
        } finally {
            fclose($handle);
        }

        // Validation : le fichier doit contenir au moins un participant
        if (0 === count($participants)) {
            throw InvalidCsvException::emptyFile($filePath);
        }

        return $participants;
    }

    /**
     * Lit et valide le fichier lots.csv.
     *
     * Format attendu :
     * - En-tête : name,quantity
     * - Chaque ligne : nom du lot, quantité (entier > 0)
     *
     * Validations effectuées :
     * - Le fichier doit exister et contenir au moins une ligne de données
     * - Les quantités doivent être des entiers strictement positifs
     * - Les noms de lots sont trimés
     *
     * @param string $filePath Chemin vers le fichier lots.csv
     *
     * @return Lot[] Tableau des lots validés
     *
     * @throws \RuntimeException Si le fichier est invalide ou contient des erreurs
     */
    public function readLots(string $filePath): array
    {
        // Vérification de l'existence du fichier
        if (!file_exists($filePath)) {
            throw InvalidCsvException::fileNotFound($filePath);
        }

        // Validation de la taille du fichier (protection DoS)
        $fileSize = filesize($filePath);
        if (false === $fileSize) {
            throw new \RuntimeException("Impossible de lire la taille du fichier : {$filePath}");
        }

        if ($fileSize > self::MAX_FILE_SIZE) {
            $fileSizeMb = round($fileSize / 1024 / 1024, 2);
            $maxSizeMb = self::MAX_FILE_SIZE / 1024 / 1024;

            throw new \RuntimeException("Fichier trop volumineux : {$fileSizeMb} Mo (maximum autorisé : {$maxSizeMb} Mo)");
        }

        // Ouverture du fichier en lecture
        $handle = fopen($filePath, 'r');
        if (false === $handle) {
            throw new \RuntimeException("Impossible d'ouvrir le fichier : {$filePath}");
        }

        $lots = [];
        $lineNumber = 0;

        try {
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                ++$lineNumber;

                // Vérification du nombre maximal de lignes (protection DoS)
                if ($lineNumber > self::MAX_LINES) {
                    throw InvalidCsvException::tooManyLines($lineNumber, self::MAX_LINES, 'lots.csv');
                }

                // Ignorer la ligne d'en-tête
                if (1 === $lineNumber) {
                    continue;
                }

                // Vérifier qu'on a bien 2 colonnes
                if (2 !== count($row)) {
                    throw InvalidCsvException::invalidFormat($lineNumber, 2, count($row), 'lots.csv');
                }

                [$name, $quantityStr] = $row;

                // Normalisation : trim des espaces
                $name = trim($name);
                $quantityStr = trim($quantityStr);

                // Validation : nom non vide
                if ('' === $name) {
                    throw InvalidCsvException::emptyField($lineNumber, 'name');
                }

                // Validation : quantité est un entier
                if (!ctype_digit($quantityStr)) {
                    throw new \RuntimeException("Quantité invalide ligne {$lineNumber} : '{$quantityStr}' n'est pas un entier positif");
                }

                $quantity = (int) $quantityStr;

                // Validation : quantité strictement positive
                if ($quantity <= 0) {
                    throw new \RuntimeException("Quantité ligne {$lineNumber} : la quantité doit être strictement positive (trouvé {$quantity})");
                }

                // Création du DTO Lot
                $lots[] = new Lot($name, $quantity);
            }
        } finally {
            fclose($handle);
        }

        // Validation : le fichier doit contenir au moins un lot
        if (0 === count($lots)) {
            throw InvalidCsvException::emptyFile($filePath);
        }

        return $lots;
    }

    /**
     * Calcule le checksum SHA-256 d'un fichier.
     *
     * Ce checksum permet de :
     * 1. Vérifier l'intégrité des fichiers d'entrée
     * 2. Garantir la traçabilité : si les fichiers changent, le checksum change
     * 3. Persister dans winners.csv pour audit ultérieur
     *
     * SHA-256 produit un hash de 256 bits (64 caractères hexadécimaux).
     * C'est une fonction cryptographique résistante aux collisions.
     *
     * @param string $filePath Chemin vers le fichier à hasher
     *
     * @return string Hash SHA-256 en hexadécimal (64 caractères)
     *
     * @throws \RuntimeException Si le fichier est illisible
     */
    public function calculateChecksum(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("Fichier introuvable pour calcul de checksum : {$filePath}");
        }

        // hash_file est optimisé pour les gros fichiers (lecture par blocs)
        $hash = hash_file('sha256', $filePath);

        if (false === $hash) {
            throw new \RuntimeException("Impossible de calculer le checksum de : {$filePath}");
        }

        return $hash;
    }
}
