<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\Drbg;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour le service Drbg (Deterministic Random Bit Generator).
 *
 * Ces tests vérifient que le générateur pseudo-aléatoire déterministe
 * produit des suites reproductibles et statistiquement uniformes.
 */
final class DrbgTest extends TestCase
{
    /**
     * Teste que deux instances avec la même seed produisent la même suite.
     * C'est la propriété fondamentale d'un générateur déterministe.
     */
    public function testSameSeedProducesSameSequence(): void
    {
        $seed = 'test-seed-12345';

        $drbg1 = new Drbg($seed);
        $drbg2 = new Drbg($seed);

        // Générer 20 nombres aléatoires avec les deux générateurs
        $sequence1 = [];
        $sequence2 = [];

        for ($i = 0; $i < 20; ++$i) {
            $sequence1[] = $drbg1->nextInt(100);
            $sequence2[] = $drbg2->nextInt(100);
        }

        // Les deux séquences doivent être identiques
        $this->assertSame($sequence1, $sequence2);
    }

    /**
     * Teste que deux seeds différentes produisent des suites différentes.
     */
    public function testDifferentSeedsProduceDifferentSequences(): void
    {
        $drbg1 = new Drbg('seed-1');
        $drbg2 = new Drbg('seed-2');

        $sequence1 = [];
        $sequence2 = [];

        for ($i = 0; $i < 20; ++$i) {
            $sequence1[] = $drbg1->nextInt(100);
            $sequence2[] = $drbg2->nextInt(100);
        }

        // Les deux séquences ne doivent pas être identiques
        $this->assertNotSame($sequence1, $sequence2);
    }

    /**
     * Teste que nextInt(n) produit des valeurs dans l'intervalle [0, n-1].
     */
    public function testNextIntRespectsBounds(): void
    {
        $drbg = new Drbg('bounds-test');
        $max = 50;

        for ($i = 0; $i < 100; ++$i) {
            $value = $drbg->nextInt($max);
            $this->assertGreaterThanOrEqual(0, $value);
            $this->assertLessThan($max, $value);
        }
    }

    /**
     * Teste la distribution approximative (test statistique simple).
     *
     * On génère beaucoup de nombres entre 0 et 9, et on vérifie
     * que chaque chiffre apparaît approximativement 10% du temps.
     * Ce n'est pas un test statistique rigoureux, mais suffisant
     * pour détecter des biais évidents.
     */
    public function testApproximateUniformDistribution(): void
    {
        $drbg = new Drbg('distribution-test');
        $buckets = array_fill(0, 10, 0);
        $iterations = 10000;

        for ($i = 0; $i < $iterations; ++$i) {
            $value = $drbg->nextInt(10);
            ++$buckets[$value];
        }

        // Chaque bucket devrait avoir environ 1000 valeurs (10%)
        // On tolère un écart de ±30% (entre 700 et 1300)
        foreach ($buckets as $count) {
            $this->assertGreaterThan(700, $count);
            $this->assertLessThan(1300, $count);
        }
    }

    /**
     * Teste que nextInt(1) retourne toujours 0.
     */
    public function testNextIntWithOneAlwaysReturnsZero(): void
    {
        $drbg = new Drbg('one-test');

        for ($i = 0; $i < 10; ++$i) {
            $this->assertSame(0, $drbg->nextInt(1));
        }
    }

    /**
     * Teste la gestion d'erreur pour n <= 0.
     */
    public function testNextIntThrowsExceptionForInvalidMax(): void
    {
        $drbg = new Drbg('error-test');

        $this->expectException(\InvalidArgumentException::class);
        $drbg->nextInt(0);
    }

    /**
     * Teste que le générateur est réutilisable (appels successifs).
     */
    public function testMultipleNextIntCalls(): void
    {
        $drbg = new Drbg('reuse-test');

        // Appeler plusieurs fois nextInt() et vérifier qu'on obtient des valeurs
        $values = [];
        for ($i = 0; $i < 100; ++$i) {
            $values[] = $drbg->nextInt(1000);
        }

        // On ne devrait pas avoir que des zéros (probabilité infinitésimale)
        $this->assertNotSame(array_fill(0, 100, 0), $values);

        // Tous les éléments doivent être dans les bornes
        foreach ($values as $value) {
            $this->assertGreaterThanOrEqual(0, $value);
            $this->assertLessThan(1000, $value);
        }
    }
}
