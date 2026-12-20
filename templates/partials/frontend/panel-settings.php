        <?php if ($_['canAccessSettings'] ?? false): ?>
        <section id="brtop-settings-panel" class="brtop-settings-panel" role="tabpanel" aria-labelledby="brtop-settings-tab" hidden>
            <?php if ($_['canManageSettings'] ?? false): ?><?php require __DIR__ . '/../../admin.php'; ?><?php endif; ?>
            <?php if ($_['canAssignBrDpo'] ?? false): ?>
                <section class="brtop-card flz-box" aria-labelledby="brtop-br-dpo-heading">
                    <h2 id="brtop-br-dpo-heading">BR-Datenschutzberechtigung</h2>
                    <p>Der BR-Vorsitz kann diese einzelne Berechtigung ausschließlich aktuellen Betriebsratsmitgliedern übertragen. Sie erlaubt die Steuerung zeitlich begrenzter Adminfreigaben, aber keine Weiterdelegation.</p>
                    <form id="brtop-br-dpo-form">
                        <label for="brtop-br-dpo-member-select">Berechtigte BR-Mitglieder</label>
                        <select id="brtop-br-dpo-member-select" name="memberUids" multiple size="6" aria-describedby="brtop-br-dpo-help"></select>
                        <small id="brtop-br-dpo-help">Mehrere Personen können mit Strg beziehungsweise Cmd ausgewählt werden.</small>
                        <button type="submit" class="primary">Berechtigung speichern</button>
                    </form>
                    <p id="brtop-br-dpo-status" role="status" aria-live="polite"></p>
                </section>
            <?php endif; ?>

        </section>
        <?php endif; ?>
        <section id="brtop-sessions-panel" role="tabpanel" aria-labelledby="brtop-sessions-tab">
