const assert = require('node:assert/strict');
const {
    FakeButton,
    FakeElement,
    createElementMap,
    installDocument
} = require('../../../test-harness/js/helpers/fake-dom.js');

const elements = createElementMap([
    'brtop-app', 'state', 'new-meeting', 'manage-legislature', 'review-absences',
    'back-to-sessions', 'back-from-legislature', 'back-from-absences', 'back-to-detail',
    'detail-create-invitation', 'detail-edit-protocol', 'generate-protocol-document',
    'protocol-heading', 'protocol-editor', 'sessions-view', 'meeting-detail-view',
    'protocol-view', 'legislature-view', 'absence-view'
]);
const byId = (id) => elements.get(id) || null;
const canonicalTops = [
    { id: 1, subject: 'Protokolle', agenda_number: '1' },
    { id: 2, subject: 'Arbeitsorganisatorisches', agenda_number: '2' },
    { id: 3, subject: 'Personelle Einzelmaßnahmen', agenda_number: '3' },
    { id: 4, subject: 'Bericht aus den Sprechstunden', agenda_number: '4', type: 'consultation_report' },
    { id: 5, subject: 'Weiterer TOP', position: 5 }
];
let meetings = [
    { id: 10, title: 'Reguläre Sitzung', meeting_type: 'regular_br', invitation_status: 'created', tops: canonicalTops },
    { id: 20, title: 'Freie Sitzung', meeting_type: 'custom', invitation_status: 'created', tops: [] },
    { id: 30, title: 'Entwurf', meeting_type: 'regular_br', invitation_status: 'not_created', tops: [] }
];
const calls = [];
const errors = [];
let canManageSession = true;
let prepare = async () => ({ ok: true, imported: 0 });
const currentState = () => ({ meetings, capabilities: { canManageSession } });
let loadMeetingState = async () => currentState();
let mogEintraege = [{ id: 9, sprechstunden_id: 7, date: '2026-12-05', member_uid: 'member', bereich: 'tel', kurzinhalt: 'Synthetisches MoG-Thema', wichtig: false }];
const mogFaelle = [{ id: 3, sprechstunden_id: 7, date: '2026-12-05', status: 'offen', thema: 'Synthetischer MoG-Fall', kontakt_name: 'Max' }];

global.window = {};
global.Element = FakeElement;
global.HTMLTextAreaElement = FakeElement;
installDocument(elements);

require('../../js/shared/model.js');
require('../../js/shared/repository.js');
require('../../js/models/protocol-block.js');
require('../../js/models/generated-document.js');
require('../../js/models/agenda-item.js');
require('../../js/models/meeting.js');
require('../../js/repositories/meeting-repository.js');
require('../../js/repositories/legislature-repository.js');
require('../../js/modules/view-router.js');

const emptyController = { createController: () => ({ init() {}, hide() {}, render() {} }) };
Object.assign(window.BRTop, {
    api: {
        async request(path, options = {}) {
            calls.push({ path, options });
            if (path === '/api/state') {
                return loadMeetingState();
            }
            if (path === '/api/meetings/10/protocol/prepare') {
                return prepare();
            }
            const mogMatch = path.match(/^\/api\/meetings\/(\d+)\/monatsgespraech$/);
            if (mogMatch && (!options.method || options.method === 'GET')) {
                return {
                    ok: true,
                    meeting_id: Number(mogMatch[1]),
                    provider_available: true,
                    monatsgespraech: { eintraege: [...mogEintraege], faelle: mogFaelle.map(f => ({ ...f })) }
                };
            }
            const mogWriteMatch = path.match(/^\/api\/meetings\/(\d+)\/monatsgespraech\/mog$/);
            if (mogWriteMatch && options.method === 'POST') {
                const body = JSON.parse(options.body || '{}');
                if (body.typ === 'eintrag') {
                    mogEintraege = mogEintraege.filter(e => e.id !== body.id);
                }
                return { ok: true, meeting_id: Number(mogWriteMatch[1]), mog: { typ: body.typ, id: body.id, mog: body.mog } };
            }

            throw new Error('Unerwartete Anfrage ' + path);
        }
    },
    ui: {
        byId,
        esc: value => String(value).replace(/[&<>]/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;'
        })[character]),
        fmtDate: value => String(value),
        agendaNumber: top => top.agendaNumberLabel(),
        buttonPresetHtml: () => '',
        showError: (error, message) => errors.push({ error, message })
    },
    meetingList: { sessionTableHtml: () => '' },
    meetingDetail: emptyController,
    topForm: emptyController,
    agendaEditor: emptyController,
    legislatureEditor: emptyController,
    absenceReview: emptyController,
    persistentHorizontalScroll: { bind() {} }
});

require('../../js/components/protocol-editor.js');
require('../../js/main.js');

async function openMeeting(id) {
    await byId('state').listeners.click({ target: new FakeButton({ action: 'edit-meeting', id }) });
}

async function openProtocol() {
    return byId('detail-edit-protocol').listeners.click();
}

(async () => {
    await new Promise(resolve => setImmediate(resolve));
    await openMeeting(10);
    calls.length = 0;

    prepare = async () => {
        canonicalTops[3].protocol_blocks = [
            { id: 40, block_type: 'consultation_heading', content: '10.12.2026 · <Mitglied>' },
            { id: 41, block_type: 'text', content: 'Wichtiges Ereignis' }
        ];
        return { ok: true, imported: 0 };
    };
    await openProtocol();
    assert.deepEqual(calls, [
        { path: '/api/meetings/10/protocol/prepare', options: { method: 'POST' } },
        { path: '/api/state', options: {} },
        { path: '/api/meetings/10/monatsgespraech', options: {} }
    ], 'Die geladene BR-Sitzung wird vorbereitet und der Editor lädt auch bei null eigenen Übernahmen neu.');
    assert.equal(byId('protocol-view').hidden, false);
    const protocol = byId('protocol-editor').innerHTML;
    assert.match(protocol, /<h4[^>]*>10\.12\.2026 · &lt;Mitglied&gt;<\/h4>/);
    assert.match(protocol, /data-block-id="41">Wichtiges Ereignis<\/textarea>/);
    assert.match(protocol, /2\.<\/span>\s+Arbeitsorganisatorisches[\s\S]*3\.<\/span>\s+Personelle Einzelmaßnahmen[\s\S]*4\.<\/span>\s+Bericht aus den Sprechstunden[\s\S]*5\.<\/span>\s+Weiterer TOP/);

    // MoG-Bereich erscheint im TOP "Bericht aus den Sprechstunden" mit Entmarken-Buttons
    assert.match(protocol, /4\.<\/span>\s+Bericht aus den Sprechstunden[\s\S]*<section class="brtop-mog">/);
    assert.match(protocol, /data-action="mog-entmarken" data-typ="eintrag" data-id="9"/);
    assert.match(protocol, /data-action="mog-entmarken" data-typ="fall" data-id="3"/);
    assert.match(protocol, /Synthetisches MoG-Thema/);
    assert.match(protocol, /Synthetischer MoG-Fall/);
    assert.doesNotMatch(byId('protocol-editor').innerHTML.replace(/4\.<\/span>\s+Bericht aus den Sprechstunden[\s\S]*?<section class="brtop-mog">[\s\S]*?<\/section>/, ''), /brtop-mog/, 'Andere TOPs erhalten keinen MoG-Bereich.');

    // Entmarkieren in der Sitzung: POST mog=false, danach Neuladen und Neurender ohne den Eintrag
    calls.length = 0;
    await byId('protocol-editor').listeners.click({ target: new FakeButton({ action: 'mog-entmarken', typ: 'eintrag', id: '9' }) });
    assert.deepEqual(calls, [
        { path: '/api/meetings/10/monatsgespraech/mog', options: { method: 'POST', body: JSON.stringify({ typ: 'eintrag', id: 9, mog: false }) } },
        { path: '/api/state', options: {} },
        { path: '/api/meetings/10/monatsgespraech', options: {} }
    ], 'Entmarkieren schreibt per POST und lädt Zustand sowie MoG-Liste neu.');
    assert.equal(mogEintraege.length, 0, 'Der Eintrag ist serverseitig entmarkiert.');
    assert.doesNotMatch(byId('protocol-editor').innerHTML, /data-typ="eintrag" data-id="9"/);
    assert.match(byId('protocol-editor').innerHTML, /data-typ="fall" data-id="3"/, 'Der Fall bleibt markiert.');

    calls.length = 0;
    for (const id of [20, 30]) {
        await openMeeting(id);
        await openProtocol();
        assert.equal(byId('protocol-view').hidden, false);
    }
    assert.deepEqual(calls, [
        { path: '/api/meetings/20/monatsgespraech', options: {} },
        { path: '/api/meetings/30/monatsgespraech', options: {} }
    ], 'Freie und noch ungeladene Sitzungen öffnen den Editor ohne Vorbereitung, laden aber die MoG-Liste.');

    await openMeeting(10);
    prepare = async () => { throw new Error('403'); };
    await openProtocol();
    assert.equal(byId('protocol-view').hidden, true);
    assert.equal(byId('meeting-detail-view').hidden, false);
    assert.equal(byId('detail-edit-protocol').disabled, false);
    assert.equal(errors.pop().error.message, '403');

    prepare = async () => ({ ok: true, imported: 0 });
    loadMeetingState = async () => { throw new Error('Zustand nicht geladen'); };
    await openProtocol();
    assert.equal(byId('protocol-view').hidden, true);
    assert.equal(byId('meeting-detail-view').hidden, false);
    assert.equal(errors.pop().error.message, 'Zustand nicht geladen');
    loadMeetingState = async () => currentState();

    let finishPrepare;
    prepare = () => new Promise(resolve => { finishPrepare = resolve; });
    const openPending = openProtocol();
    await openMeeting(20);
    finishPrepare({ ok: true, imported: 1 });
    await openPending;
    assert.equal(byId('protocol-view').hidden, true, 'Eine spätere Antwort öffnet keinen Editor für eine andere Sitzung.');

    await openMeeting(10);
    const openBeforeBack = openProtocol();
    byId('back-to-sessions').listeners.click();
    finishPrepare({ ok: true, imported: 1 });
    await openBeforeBack;
    assert.equal(byId('sessions-view').hidden, false, 'Die Antwort übergeht die Rückkehr zur Sitzungsübersicht nicht.');

    await openMeeting(10);
    calls.length = 0;
    const opening = openProtocol();
    const duplicateOpening = openProtocol();
    assert.equal(calls.length, 1, 'Ein zweiter Klick erzeugt während der Vorbereitung keinen zweiten POST.');
    finishPrepare({ ok: true, imported: 0 });
    await Promise.all([opening, duplicateOpening]);
    assert.deepEqual(calls, [
        { path: '/api/meetings/10/protocol/prepare', options: { method: 'POST' } },
        { path: '/api/state', options: {} },
        { path: '/api/meetings/10/monatsgespraech', options: {} }
    ], 'Ein Doppelklick bereitet denselben Entwurf nur einmal vor.');
    assert.equal(byId('protocol-view').hidden, false);

    await openMeeting(10);
    prepare = async () => ({ ok: true, imported: 0 });
    let finishState;
    loadMeetingState = () => new Promise(resolve => { finishState = resolve; });
    const openWhileLoading = openProtocol();
    await new Promise(resolve => setImmediate(resolve));
    await openMeeting(20);
    await openMeeting(10);
    finishState({ meetings: [{ ...meetings[0], title: 'Veralteter Zustand' }], capabilities: { canManageSession } });
    await openWhileLoading;
    assert.equal(byId('protocol-view').hidden, true, 'Ein älterer Öffnungsvorgang übergeht die erneute Auswahl nicht.');
    loadMeetingState = async () => currentState();

    await openMeeting(20);
    await openProtocol();
    assert.equal(byId('protocol-heading').textContent, 'Protokoll: Freie Sitzung', 'Eine veraltete Antwort ersetzt die aktuelle Sitzungsliste nicht.');

    canManageSession = false;
    await openMeeting(10);
    await byId('back-to-detail').listeners.click();
    calls.length = 0;
    await openProtocol();
    assert.equal(byId('protocol-view').hidden, false);
    assert.deepEqual(calls, [], 'Ohne projizierte Bearbeitungsberechtigung erfolgt kein vorbereitender Schreibaufruf; die MoG-Liste wurde bereits geladen.');
    assert.deepEqual(errors, []);

    console.log('BRTop protocol preparation smoke test passed.');
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
