const assert = require('assert');

const element = (id) => ({
    id,
    checked: false,
    disabled: false,
    hidden: false,
    textContent: '',
    className: '',
    classList: { add() {}, remove() {} },
    listeners: {},
    addEventListener(type, callback) { (this.listeners[type] = this.listeners[type] || []).push(callback); },
});

const confirmBox = element('brtop-demo-confirm');
const installButton = element('brtop-demo-install');
installButton.disabled = true;
const cleanupConfirm = element('brtop-demo-cleanup-confirm');
const cleanupButton = element('brtop-demo-cleanup');
cleanupButton.disabled = true;
const status = element('brtop-demo-status');
const notice = element('brtop-demo-notice');
notice.hidden = true;

const byId = {
    'brtop-demo-confirm': confirmBox,
    'brtop-demo-install': installButton,
    'brtop-demo-cleanup-confirm': cleanupConfirm,
    'brtop-demo-cleanup': cleanupButton,
    'brtop-demo-status': status,
    'brtop-demo-notice': notice,
};

const calls = [];
let nextResponse = { result: { meetingId: 41, tops: 7, accounts: { createdUsers: 1 } } };
global.window = {
    BRTop: {
        api: {
            request: async (path, options = {}) => {
                calls.push([path, options.method || 'GET', options.body || null]);
                if (nextResponse instanceof Error) throw nextResponse;
                return nextResponse;
            },
        },
    },
};
global.t = (_app, text) => text;
global.document = { getElementById: (id) => byId[id] || null };

require('../../js/admin-demo.js');

const fire = async (el, type, event = {}) => { for (const callback of el.listeners[type] || []) await callback(event); };

setImmediate(async () => {
    // Ohne Bestätigung bleiben die Buttons deaktiviert und es gibt keine Requests.
    await fire(installButton, 'click');
    assert.deepStrictEqual(calls, []);
    assert.strictEqual(installButton.disabled, true);

    // Bestätigung aktiviert den Install-Button; Klick sendet confirmed:true per POST.
    confirmBox.checked = true;
    await fire(confirmBox, 'change');
    assert.strictEqual(installButton.disabled, false);
    await fire(installButton, 'click');
    assert.deepStrictEqual(calls, [['/api/admin/demo-pack/install', 'POST', '{"confirmed":true}']]);
    assert.strictEqual(confirmBox.checked, false, 'Nach Erfolg muss die Bestätigung zurückgesetzt werden.');
    assert.strictEqual(installButton.disabled, true, 'Nach Erfolg muss der Button wieder deaktiviert sein.');
    assert.strictEqual(status.textContent, 'Demo-Pack ist aktiv.');
    assert.strictEqual(notice.hidden, false);

    // Fehlerfall: Notice zeigt die Fehlermeldung, kein Status-Wechsel.
    nextResponse = new Error('');
    confirmBox.checked = true;
    await fire(confirmBox, 'change');
    await fire(installButton, 'click');
    assert.strictEqual(calls.length, 2);
    assert.ok(notice.textContent.includes('nicht installiert'));
    assert.strictEqual(status.textContent, 'Demo-Pack ist aktiv.');

    // Cleanup: erst nach Bestätigung, POST mit confirmed:true, Status zurückgesetzt.
    nextResponse = { result: { meetings: [41], deletedUsers: 1, deletedGroups: 1, keptGroups: [] } };
    cleanupConfirm.checked = true;
    await fire(cleanupConfirm, 'change');
    assert.strictEqual(cleanupButton.disabled, false);
    await fire(cleanupButton, 'click');
    assert.deepStrictEqual(calls[2], ['/api/admin/demo-pack/cleanup', 'POST', '{"confirmed":true}']);
    assert.strictEqual(status.textContent, 'Demo-Pack ist nicht aktiv.');

    console.log('BRTop admin demo smoke test passed.');
});
