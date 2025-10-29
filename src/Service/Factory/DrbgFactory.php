<?php

declare(strict_types=1);

namespace App\Service\Factory;

use App\Service\Drbg;

/**
 * Factory pour créer des instances de Drbg.
 *
 * Cette factory permet de :
 * - Centraliser la logique de création des instances Drbg
 * - Faciliter les tests en permettant l'injection de la factory mockée
 * - Respecter le principe d'inversion de dépendances (SOLID)
 *
 * Pourquoi une factory ?
 * ----------------------
 * Le Drbg nécessite un seed à l'instanciation. Ce seed est généré
 * dynamiquement lors du tirage. La factory permet d'injecter cette
 * dépendance dans DrawOrchestrator tout en conservant la flexibilité
 * de création avec différents seeds.
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
final class DrbgFactory
{
    /**
     * Crée une nouvelle instance de Drbg avec le seed fourni.
     *
     * @param string $seed Seed d'initialisation du générateur
     *
     * @return Drbg Instance configurée et prête à l'emploi
     */
    public function create(string $seed): Drbg
    {
        return new Drbg($seed);
    }
}
