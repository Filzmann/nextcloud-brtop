        <nav class="brtop-tabs flz-tabs" role="tablist" aria-label="BRTop-Bereiche">
            <button id="brtop-sessions-tab" type="button" role="tab" aria-selected="true" aria-controls="brtop-sessions-panel" data-brtop-tab>Sitzungen</button>
            <?php if ($_['canAccessSettings'] ?? false): ?><button id="brtop-settings-tab" type="button" role="tab" aria-selected="false" aria-controls="brtop-settings-panel" data-brtop-tab tabindex="-1">Einstellungen</button><?php endif; ?>
        </nav>
