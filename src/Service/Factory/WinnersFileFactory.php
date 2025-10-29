<?php

declare(strict_types=1);

namespace App\Service\Factory;

use App\Service\WinnersFile;

/**
 * Factory pour créer des instances de WinnersFile.
 *
 * Cette factory permet de :
 * - Centraliser la logique de création des instances WinnersFile
 * - Faciliter les tests en permettant l'injection de la factory mockée
 * - Éviter la duplication de code (le chemin vers winners.csv est répété 4 fois)
 * - Respecter le principe d'inversion de dépendances (SOLID)
 *
 * Pourquoi une factory ?
 * ----------------------
 * WinnersFile nécessite un chemin de fichier à l'instanciation. Ce chemin
 * dépend du data_dir qui peut varier selon l'environnement. La factory
 * permet d'abstraire cette logique de création.
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
final class WinnersFileFactory
{
    /**
     * Crée une nouvelle instance de WinnersFile pour le fichier spécifié.
     *
     * @param string $filePath Chemin complet vers le fichier winners.csv
     *
     * @return WinnersFile Instance configurée
     */
    public function create(string $filePath): WinnersFile
    {
        return new WinnersFile($filePath);
    }
}
