<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Winner;
use App\Exception\DrawException;
use App\Exception\DrawInProgressException;
use App\Exception\InsufficientParticipantsException;
use App\Exception\InvalidCsvException;
use App\Service\Factory\DrbgFactory;
use App\Service\Factory\WinnersFileFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Service d'orchestration du tirage au sort.
 *
 * Ce service coordonne l'ensemble du processus de tirage au sort :
 * - Lecture des fichiers CSV (participants et lots)
 * - Génération d'un seed déterministe et horodaté
 * - Calcul des checksums pour audit
 * - Initialisation du générateur aléatoire (DRBG)
 * - Sélection des gagnants via DrawEngine
 * - Sauvegarde des résultats dans winners.csv
 * - Gestion de la concurrence (file locking)
 *
 * Responsabilités :
 * - Gérer le cycle de vie complet d'un tirage
 * - Assurer la traçabilité (seed, checksums)
 * - Coordonner les services techniques (CsvReader, Drbg, DrawEngine, WinnersFile)
 * - Fournir une API simple pour les controllers
 * - Garantir qu'un seul tirage peut s'exécuter à la fois
 *
 * Refactoring Lead Dev :
 * ----------------------
 * - ✅ Injection de dépendances (plus d'instanciations directes)
 * - ✅ Logging structuré pour l'audit et le debugging
 * - ✅ File locking pour prévenir les race conditions
 * - ✅ Seed cryptographiquement sûr (random_bytes)
 * - ✅ Validation du data_dir au constructeur
 */
final class DrawOrchestrator
{
    private const LOCK_FILE_NAME = 'draw.lock';

    /**
     * @param string             $dataDir            Répertoire contenant les fichiers CSV (injecté via paramètre)
     * @param CsvReader          $csvReader          Service de lecture et validation des CSV
     * @param DrawEngine         $drawEngine         Moteur de tirage (Fisher-Yates)
     * @param DrbgFactory        $drbgFactory        Factory pour créer des instances Drbg
     * @param WinnersFileFactory $winnersFileFactory Factory pour créer des instances WinnersFile
     * @param LoggerInterface    $logger             Logger pour audit et debugging
     */
    public function __construct(
        #[Autowire('%app.data_dir%')]
        private readonly string $dataDir,
        private readonly CsvReader $csvReader,
        private readonly DrawEngine $drawEngine,
        private readonly DrbgFactory $drbgFactory,
        private readonly WinnersFileFactory $winnersFileFactory,
        private readonly LoggerInterface $logger,
    ) {
        // Validation du data_dir au constructeur (fail-fast)
        if (!is_dir($this->dataDir)) {
            throw new \InvalidArgumentException("Le répertoire de données n'existe pas : {$this->dataDir}");
        }

        if (!is_readable($this->dataDir)) {
            throw new \InvalidArgumentException("Le répertoire de données n'est pas accessible en lecture : {$this->dataDir}");
        }

        if (!is_writable($this->dataDir)) {
            throw new \InvalidArgumentException("Le répertoire de données n'est pas accessible en écriture : {$this->dataDir}");
        }
    }

    /**
     * Exécute un tirage au sort complet.
     *
     * Processus :
     * 1. Acquisition d'un verrou exclusif (prévention race conditions)
     * 2. Lecture et validation des fichiers participants.csv et lots.csv
     * 3. Calcul des checksums SHA-256 pour audit
     * 4. Génération d'un seed cryptographiquement sûr
     * 5. Initialisation du DRBG avec le seed
     * 6. Tirage des gagnants pour chaque lot
     * 7. Sauvegarde dans winners.csv avec métadonnées
     * 8. Libération du verrou
     *
     * Sécurité :
     * - File locking pour garantir qu'un seul tirage s'exécute à la fois
     * - Seed basé sur random_bytes() (cryptographiquement sûr)
     * - Validation complète des données d'entrée
     *
     * @return array<string, mixed>
     */
    public function executeDraw(): array
    {
        $lockFile = $this->dataDir.'/'.self::LOCK_FILE_NAME;
        $lock = null;

        try {
            // Étape 1 : Acquisition du verrou
            $lock = fopen($lockFile, 'c');
            if (false === $lock) {
                throw new \RuntimeException('Impossible de créer le fichier de verrou');
            }

            // Tentative d'acquisition du verrou exclusif (non-bloquant)
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                $this->logger->warning('Tentative de lancement d\'un tirage alors qu\'un autre est en cours');

                throw new DrawInProgressException();
            }

            $this->logger->info('Début du tirage au sort', [
                'timestamp' => time(),
                'data_dir' => $this->dataDir,
            ]);

            // Étape 2 : Lecture des participants et lots (injection de dépendances)
            $participantsFile = $this->dataDir.'/participants.csv';
            $participants = $this->csvReader->readParticipants($participantsFile);
            $checksumParticipants = $this->csvReader->calculateChecksum($participantsFile);

            $lotsFile = $this->dataDir.'/lots.csv';
            $lots = $this->csvReader->readLots($lotsFile);
            $checksumLots = $this->csvReader->calculateChecksum($lotsFile);

            $this->logger->info('Fichiers CSV chargés', [
                'participants' => count($participants),
                'lots' => count($lots),
                'checksumParticipants' => $checksumParticipants,
                'checksumLots' => $checksumLots,
            ]);

            // Étape 3 : Génération du seed (random_bytes = cryptographiquement sûr)
            $seed = $this->generateSeed();

            // Étape 4 : Initialisation du DRBG via la factory
            $drbg = $this->drbgFactory->create($seed);

            // Étape 5 : Initialisation du fichier de résultats via la factory
            $winnersFile = $this->winnersFileFactory->create($this->dataDir.'/winners.csv');
            $winnersFile->initialize($seed, $checksumParticipants, $checksumLots);

            // Étape 6 : Tirage pour chaque lot
            $totalWinners = 0;
            $eligibleParticipants = $participants;

            foreach ($lots as $lot) {
                // Vérifier qu'on a assez de participants
                if (count($eligibleParticipants) < $lot->quantity) {
                    throw InsufficientParticipantsException::forLot($lot->name, $lot->quantity, count($eligibleParticipants));
                }

                // Tirer les gagnants pour ce lot (injection du drawEngine)
                $winners = $this->drawEngine->pickWinners($eligibleParticipants, $lot->quantity, $drbg);

                // Sauvegarder dans le fichier
                foreach ($winners as $participant) {
                    $winner = new Winner($participant, $lot);
                    $winnersFile->appendWinner($winner);
                }

                // Retirer les gagnants de la liste des participants éligibles
                $eligibleParticipants = array_values(array_filter(
                    $eligibleParticipants,
                    fn ($p) => !in_array($p, $winners, true)
                ));

                $totalWinners += count($winners);

                $this->logger->debug('Lot tiré', [
                    'lot' => $lot->name,
                    'winners_count' => count($winners),
                ]);
            }

            $this->logger->info('Tirage réussi', [
                'seed' => $seed,
                'total_participants' => count($participants),
                'total_lots' => count($lots),
                'total_winners' => $totalWinners,
                'checksums' => [
                    'participants' => $checksumParticipants,
                    'lots' => $checksumLots,
                ],
            ]);

            return [
                'success' => true,
                'message' => 'Tirage au sort effectué avec succès',
                'stats' => [
                    'participants' => count($participants),
                    'lots' => count($lots),
                    'winners' => $totalWinners,
                    'seed' => $seed,
                    'checksumParticipants' => $checksumParticipants,
                    'checksumLots' => $checksumLots,
                ],
            ];
        } catch (DrawException $e) {
            // Erreurs métier (DrawInProgressException, InvalidCsvException, etc.)
            $this->logger->warning('Erreur métier lors du tirage', [
                'exception_class' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            // Erreurs système inattendues
            $this->logger->critical('Erreur système lors du tirage', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Une erreur inattendue est survenue. Veuillez contacter l\'administrateur.',
            ];
        } finally {
            // Libération garantie du verrou (même en cas d'exception)
            if (null !== $lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
                @unlink($lockFile); // Suppression du fichier de verrou (@ pour éviter warning si déjà supprimé)
            }
        }
    }

    /**
     * Récupère les résultats d'un tirage (pour l'admin).
     *
     * Retourne :
     * - Liste complète des gagnants avec emails
     * - Métadonnées (seed, checksums)
     *
     * @return array<string, mixed>
     */
    public function getResults(): array
    {
        try {
            $winnersFile = $this->getWinnersFile();

            if (!$winnersFile->exists()) {
                return [
                    'success' => false,
                    'error' => 'Aucun résultat disponible',
                ];
            }

            $winners = $winnersFile->readWinners();
            $metadata = $winnersFile->getMetadata();

            $this->logger->debug('Résultats récupérés', [
                'winners_count' => count($winners),
            ]);

            return [
                'success' => true,
                'winners' => $winners,
                'metadata' => $metadata,
            ];
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des résultats', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Récupère les résultats pour l'affichage public (sans emails).
     *
     * Les résultats sont groupés par lot pour faciliter l'animation.
     * Conforme RGPD : les emails ne sont pas exposés.
     *
     * @return array<string, mixed>
     */
    public function getResultsForPublic(): array
    {
        try {
            $winnersFile = $this->getWinnersFile();

            if (!$winnersFile->exists()) {
                return [
                    'success' => false,
                    'error' => 'Aucun résultat disponible',
                ];
            }

            $winners = $winnersFile->readWinners();

            // Grouper par lot
            $lotGroups = [];
            foreach ($winners as $winner) {
                $lotName = $winner->lot->name;

                if (!isset($lotGroups[$lotName])) {
                    $lotGroups[$lotName] = [
                        'lotName' => $lotName,
                        'winners' => [],
                    ];
                }

                // IMPORTANT : On ne retourne PAS les emails (RGPD)
                $lotGroups[$lotName]['winners'][] = [
                    'fullName' => $winner->participant->fullName,
                ];
            }

            $this->logger->debug('Résultats publics récupérés', [
                'lots_count' => count($lotGroups),
                'total_winners' => count($winners),
            ]);

            return [
                'success' => true,
                'lots' => array_values($lotGroups),
                'totalWinners' => count($winners),
            ];
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des résultats publics', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Vérifie si des résultats existent.
     */
    public function hasResults(): bool
    {
        $winnersFile = $this->getWinnersFile();

        return $winnersFile->exists();
    }

    /**
     * Supprime les résultats du tirage.
     *
     * @return array{success: bool, message?: string, error?: string}
     */
    public function deleteResults(): array
    {
        try {
            $winnersFilePath = $this->dataDir.'/winners.csv';

            if (!file_exists($winnersFilePath)) {
                return [
                    'success' => false,
                    'error' => 'Aucun résultat à supprimer',
                ];
            }

            unlink($winnersFilePath);

            $this->logger->info('Résultats supprimés', [
                'file' => $winnersFilePath,
            ]);

            return [
                'success' => true,
                'message' => 'Résultats supprimés avec succès',
            ];
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la suppression des résultats', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Génère un seed cryptographiquement sûr et unique.
     *
     * Format : YYYY-MM-DD-HH-MM-SS-{32 caractères hexadécimaux}
     *
     * Le seed permet de :
     * - Reproduire exactement le même tirage (déterminisme)
     * - Dater précisément le moment du tirage
     * - Garantir l'unicité via random_bytes() (CSPRNG)
     *
     * Sécurité :
     * ----------
     * ✅ Utilisation de random_bytes() au lieu de md5(uniqid())
     * ✅ 128 bits d'entropie cryptographiquement sûrs (2^128 combinaisons)
     * ✅ Conforme aux standards NIST/ANSSI
     * ✅ Résistant aux attaques par prédiction
     */
    private function generateSeed(): string
    {
        $timestamp = date('Y-m-d-H-i-s');

        // random_bytes() utilise le CSPRNG du système
        // - /dev/urandom sur Linux/Unix
        // - CryptGenRandom sur Windows
        $randomBytes = random_bytes(16); // 128 bits d'entropie
        $uniqueId = bin2hex($randomBytes); // Conversion en hexadécimal (32 caractères)

        return $timestamp.'-'.$uniqueId;
    }

    /**
     * Retourne une instance de WinnersFile (évite la duplication de code).
     *
     * Méthode privée pour centraliser la création de WinnersFile
     * et éviter de répéter le chemin 4 fois dans le code.
     *
     * @return WinnersFile Instance configurée pour le fichier winners.csv
     */
    private function getWinnersFile(): WinnersFile
    {
        return $this->winnersFileFactory->create($this->dataDir.'/winners.csv');
    }
}
