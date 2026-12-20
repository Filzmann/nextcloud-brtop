    <section id="sessions-view" class="brtop-card brtop-view flz-box is-active" aria-hidden="false">
        <div class="brtop-section-head">
            <h2>Sitzungen</h2>
            <div class="brtop-actions flz-buttonset">
                <button id="manage-legislature" type="button" hidden>Legislatur verwalten</button>
                <?= \OCA\BrTop\View\UiComponents::preset('newMeeting', ['id' => 'new-meeting']) ?>
            </div>
        </div>
        <div id="state"></div>
    </section>

