<?php

declare(strict_types=1);

namespace OCA\BrTop\Command;

use OCA\BrTop\Service\BrtopDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Stellt den sicheren BRTop-Demo-Pack für automatisierte Staging-Setups bereit. */
final class SeedDemoCommand extends Command {
    public function __construct(private BrtopDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    protected function configure(): void { $this->setName('brtop:demo:seed')->setDescription($this->t('Erzeugt eine synthetische Demo-Sitzung mit Demo-TOPs und Demo-Beschlüssen sowie ein Demokonto.')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->install();
        $output->writeln('<info>' . $this->t('Demo-Sitzung mit synthetischen TOPs wurde angelegt.') . '</info>');
        return self::SUCCESS;
    }
}
