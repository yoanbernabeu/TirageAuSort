<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Exception levée lorsqu'un fichier CSV est invalide.
 *
 * Cette exception couvre tous les problèmes liés aux fichiers CSV :
 * - Fichier introuvable
 * - Format invalide (nombre de colonnes incorrect)
 * - Données invalides (email mal formé, quantité négative)
 * - Doublons détectés
 * - Fichier trop volumineux
 * - Trop de lignes
 *
 * Les méthodes statiques permettent de créer des instances
 * avec des messages standardisés et informatifs.
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
final class InvalidCsvException extends DrawException
{
    /**
     * Fichier CSV introuvable.
     *
     * @param string $path Chemin du fichier
     */
    public static function fileNotFound(string $path): self
    {
        return new self("Fichier CSV introuvable : {$path}");
    }

    /**
     * Format CSV invalide (nombre de colonnes incorrect).
     *
     * @param int    $line     Numéro de ligne
     * @param int    $expected Nombre de colonnes attendu
     * @param int    $found    Nombre de colonnes trouvé
     * @param string $file     Nom du fichier (optionnel)
     */
    public static function invalidFormat(int $line, int $expected, int $found, string $file = ''): self
    {
        $fileInfo = $file ? " dans {$file}" : '';

        return new self("Format CSV invalide{$fileInfo} ligne {$line} : attendu {$expected} colonnes, trouvé {$found}");
    }

    /**
     * Email invalide détecté.
     *
     * @param int    $line  Numéro de ligne
     * @param string $email Email invalide
     */
    public static function invalidEmail(int $line, string $email): self
    {
        return new self("Email invalide ligne {$line} : '{$email}'");
    }

    /**
     * Doublon détecté (email ou lot).
     *
     * @param int    $line  Numéro de ligne
     * @param string $value Valeur dupliquée
     * @param string $field Nom du champ (email, lot, etc.)
     */
    public static function duplicate(int $line, string $value, string $field = 'valeur'): self
    {
        return new self("Doublon détecté ligne {$line} : {$field} '{$value}' déjà présent");
    }

    /**
     * Fichier CSV trop volumineux.
     *
     * @param float  $sizeMb Taille du fichier en Mo
     * @param int    $maxMb  Taille maximale autorisée en Mo
     * @param string $file   Nom du fichier
     */
    public static function fileTooLarge(float $sizeMb, int $maxMb, string $file = ''): self
    {
        $fileInfo = $file ? " ({$file})" : '';

        return new self("Fichier CSV trop volumineux{$fileInfo} : {$sizeMb} Mo (maximum autorisé : {$maxMb} Mo)");
    }

    /**
     * Trop de lignes dans le fichier CSV.
     *
     * @param int    $lines    Nombre de lignes
     * @param int    $maxLines Nombre maximal autorisé
     * @param string $file     Nom du fichier
     */
    public static function tooManyLines(int $lines, int $maxLines, string $file = ''): self
    {
        $fileInfo = $file ? " ({$file})" : '';

        return new self("Trop de lignes dans le fichier CSV{$fileInfo} : {$lines} lignes (maximum autorisé : {$maxLines})");
    }

    /**
     * Champ vide détecté.
     *
     * @param int    $line      Numéro de ligne
     * @param string $fieldName Nom du champ vide
     */
    public static function emptyField(int $line, string $fieldName): self
    {
        return new self("Champ '{$fieldName}' vide ligne {$line}");
    }

    /**
     * Fichier CSV vide (aucune donnée).
     *
     * @param string $file Nom du fichier
     */
    public static function emptyFile(string $file): self
    {
        return new self("Fichier CSV vide ou ne contenant que l'en-tête : {$file}");
    }
}
