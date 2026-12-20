(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const request = window.BRTop?.api?.request;
    if (!request) return;

    const confirmation = document.getElementById('brtop-demo-confirm');
    const button = document.getElementById('brtop-demo-install');
    const notice = document.getElementById('brtop-demo-notice');
    if (!confirmation || !button || !notice) return;
    const cleanupConfirmation = document.getElementById('brtop-demo-cleanup-confirm');
    const cleanupButton = document.getElementById('brtop-demo-cleanup');
    const status = document.getElementById('brtop-demo-status');

    function setStatus(text) {
        if (status) status.textContent = text;
    }

    function wireAction(confirmBox, actionButton, path, pendingText, successText, failureText, onSuccess) {
        if (!confirmBox || !actionButton) return;
        confirmBox.addEventListener('change', () => { actionButton.disabled = !confirmBox.checked; });
        actionButton.addEventListener('click', async () => {
            if (!confirmBox.checked || actionButton.disabled) return;
            actionButton.disabled = true;
            notice.hidden = false;
            notice.className = 'brtop-admin-notice';
            notice.textContent = pendingText;
            try {
                const response = await request(path, { method: 'POST', body: '{"confirmed":true}' });
                notice.classList.add('is-success');
                notice.textContent = successText(response);
                confirmBox.checked = false;
                if (onSuccess) onSuccess(response);
            } catch (error) {
                notice.classList.add('is-error');
                notice.textContent = error.message || failureText;
                actionButton.disabled = false;
            }
        });
    }

    wireAction(
        confirmation,
        button,
        '/api/admin/demo-pack/install',
        translate('brtop', 'Demo-Pack wird installiert …'),
        () => translate('brtop', 'Demo-Sitzung mit synthetischen TOPs wurde angelegt.'),
        translate('brtop', 'Das Demo-Pack konnte nicht installiert werden.'),
        () => setStatus(translate('brtop', 'Demo-Pack ist aktiv.'))
    );
    wireAction(
        cleanupConfirmation,
        cleanupButton,
        '/api/admin/demo-pack/cleanup',
        translate('brtop', 'Demo-Pack wird entfernt …'),
        () => translate('brtop', 'Demo-Sitzung und Demokonto wurden entfernt.'),
        translate('brtop', 'Das Demo-Pack konnte nicht entfernt werden.'),
        () => setStatus(translate('brtop', 'Demo-Pack ist nicht aktiv.'))
    );
}());
