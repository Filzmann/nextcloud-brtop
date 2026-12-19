<?php

declare(strict_types=1);

namespace OCA\BrTop\Command;

use OCA\BrTop\Service\BrtopDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt den sicheren BRTop-Demo-Pack vollständig wieder auf (app-eigene Demo-Sitzung und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private BrtopDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    protected function configure(): void { $this->setName('brtop:demo:cleanup')->setDescription($this->t('Entfernt die synthetische Demo-Sitzung und das registrierte Demokonto vollständig wieder.')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln('<info>' . $this->t('Demo-Sitzung wurde entfernt.') . '</info>');
        $output->writeln((string)$result['deletedUsers'] . ' ' . $this->t('Demokonten und') . ' ' . (string)$result['deletedGroups'] . ' ' . $this->t('Demogruppen entfernt.'));
        return self::SUCCESS;
    }
}
