<?php if ($_['hasBrTopAccess'] ?? false): ?>
<div id="document-overlay" class="brtop-document-overlay" hidden>
    <div class="brtop-document-overlay-panel flz-box" role="dialog" aria-modal="true" aria-labelledby="document-overlay-title">
        <div class="brtop-document-overlay-head">
            <h2 id="document-overlay-title">Dokument</h2>
            <?= \OCA\BrTop\View\UiComponents::preset('close', ['id' => 'document-overlay-close']) ?>
        </div>
        <iframe id="document-overlay-frame" title="Dokumentvorschau"></iframe>
    </div>
</div>
<?php endif; ?>

