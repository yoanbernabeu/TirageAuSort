<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\DrawOrchestrator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Commande CLI pour lancer un tirage au sort.
 *
 * Cette commande permet de lancer un tirage au sort depuis le terminal,
 * ce qui est particulièrement utile pour :
 * - Les environnements de production sans interface web
 * - L'automatisation via cron ou scripts
 * - Les tests d'intégration
 * - Les déploiements CI/CD
 *
 * Utilisation :
 * ------------
 * ```bash
 * php bin/console draw:execute
 * php bin/console draw:execute -v  # mode verbose
 * ```
 *
 * Codes de sortie :
 * ----------------
 * - 0 : Tirage réussi
 * - 1 : Erreur (fichier invalide, pas assez de participants, etc.)
 *
 * @author Tirage au Sort - Refactoring Lead Dev
 */
#[AsCommand(
    name: 'draw:execute',
    description: 'Lance un tirage au sort et génère les résultats',
)]
final class DrawExecuteCommand extends Command
{
    public function __construct(
        private readonly DrawOrchestrator $orchestrator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('🎯 Tirage au Sort');

        $io->section('Lancement du tirage...');

        // Exécution du tirage
        $result = $this->orchestrator->executeDraw();

        if (!$result['success']) {
            $io->error('Erreur lors du tirage');
            $io->block($result['error'], null, 'fg=white;bg=red', ' ', true);

            return Command::FAILURE;
        }

        // Affichage des résultats
        $io->success('Tirage effectué avec succès !');

        $stats = $result['stats'];

        $io->section('📊 Statistiques');
        $io->definitionList(
            ['Participants' => $stats['participants']],
            ['Lots' => $stats['lots']],
            ['Gagnants' => $stats['winners']],
            ['Seed' => $stats['seed']],
        );

        $io->section('🔒 Checksums (audit)');
        $io->definitionList(
            ['Participants' => $stats['checksumParticipants']],
            ['Lots' => $stats['checksumLots']],
        );

        $io->note('Les résultats sont disponibles dans data/winners.csv');

        return Command::SUCCESS;
    }
}
