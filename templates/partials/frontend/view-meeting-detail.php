    <section id="meeting-detail-view" class="brtop-card brtop-view flz-box" aria-hidden="true" hidden>
        <div class="brtop-section-head">
            <h2 id="meeting-detail-heading">Sitzung</h2>
            <div class="brtop-actions flz-buttonset">
                <?= \OCA\BrTop\View\UiComponents::preset('backSessions', ['id' => 'back-to-sessions']) ?>
                <button id="review-absences" type="button" hidden>Verhinderungen prüfen</button>
                <?= \OCA\BrTop\View\UiComponents::preset('createInvitation', ['id' => 'detail-create-invitation']) ?>
                <?= \OCA\BrTop\View\UiComponents::preset('editProtocol', ['id' => 'detail-edit-protocol']) ?>
            </div>
        </div>

        <div id="meeting-detail-content"></div>

        <?php require __DIR__ . '/top-form.php'; ?>

        <div id="meeting-documents"></div>
    </section>

