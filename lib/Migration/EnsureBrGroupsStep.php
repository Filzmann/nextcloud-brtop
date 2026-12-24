<?php

declare(strict_types=1);

namespace OCA\BrTop\Migration;

use OCA\BrTop\Service\BrGroupsService;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

class EnsureBrGroupsStep implements IRepairStep {
    public function __construct(
        private BrGroupsService $groups
    ) {
    }

    public function getName(): string {
        return 'BR-Gruppen vorschlagen (keine automatische Anlage)';
    }

    public function run(IOutput $output): void {
        // Gruppen werden nicht mehr automatisch angelegt: beim ersten Appstart
        // werden sie vorgeschlagen und erst nach expliziter Bestätigung eingerichtet.
        $proposal = $this->groups->proposedGroups();

        if ($proposal['existing'] === [] && $proposal['missing'] === []) {
            $output->info('Keine BR-Rollen konfiguriert; Erststart der Berechtigungsmatrix nicht abgeschlossen.');
            return;
        }

        foreach ($proposal['existing'] as $groupName) {
            $output->info('BR-Gruppe vorhanden: ' . $groupName);
        }
        foreach ($proposal['missing'] as $groupName) {
            $output->info('BR-Gruppe als Neuanlage vorgeschlagen (Erststart erforderlich): ' . $groupName);
        }
        $output->info('Es wurden keine Gruppen automatisch angelegt. Bitte im Erststart der App bzw. der Berechtigungsmatrix bestätigen.');
    }
}
