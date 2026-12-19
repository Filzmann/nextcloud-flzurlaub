<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Command;

use OCA\FlzUrlaub\Service\VacationDemoPackService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt den sicheren Urlaubs-Demo-Pack vollständig wieder auf (app-eigene Demo-Urlaube und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private VacationDemoPackService $demoPack) { parent::__construct(); }
    protected function configure(): void { $this->setName('flzurlaub:demo:cleanup')->setDescription('Entfernt die synthetischen Demo-Urlaube und Demokonten des Urlaubs-Demo-Packs vollständig wieder.'); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln("<info>{$result['deletedVacations']} Demo-Urlaube entfernt; {$result['deletedUsers']} Demokonten und {$result['deletedGroups']} Demogruppen gelöscht.</info>");
        return self::SUCCESS;
    }
}
