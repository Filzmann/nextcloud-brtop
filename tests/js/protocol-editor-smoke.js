const assert = require('assert');
const {
    FakeButton,
    FakeElement,
} = require('../../../test-harness/js/helpers/fake-dom.js');

const uiState = {
    errors: []
};

class FakeTextArea extends FakeElement {
    constructor(dataset, value, row) {
        super();
        this.dataset = dataset;
        this.value = value;
        this.row = row;
        this.focused = false;
    }

    closest(selector) {
        if (selector === '.brtop-protocol-block-row') {
            return this.row;
        }

        return null;
    }

    focus() {
        this.focused = true;
    }
}

class FakeStatus {
    constructor(textContent = '') {
        this.textContent = textContent;
    }
}

class FakeRow {
    constructor(status) {
        this.status = status;
    }

    querySelector(selector) {
        if (selector === '.brtop-block-status') {
            return this.status;
        }

        return null;
    }
}

class FakeEditor extends FakeElement {
    constructor(textareas = []) {
        super();
        this.textareas = textareas;
    }

    querySelectorAll(selector) {
        if (selector === 'textarea[data-action="protocol-block-content"]') {
            return this.textareas;
        }

        return [];
    }
}

global.window = {
    BRTop: {
        ui: {
            esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (char) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char]));
            },
            agendaKindLabel() {
                return 'Beratung';
            },
            agendaNumber(top) {
                return String(top.position || top.id) + '.';
            },
            buttonPresetHtml(preset, attrs) {
                return `<button data-action="add-protocol-block" data-top-id="${attrs['data-top-id']}">${preset}</button>`;
            },
            showError(error, fallback) {
                uiState.errors.push({ message: error.message, fallback });
            }
        }
    }
};
global.Element = FakeElement;
global.HTMLTextAreaElement = FakeTextArea;

require('../../js/components/protocol-editor.js');

const html = window.BRTop.protocolEditor.protocolEditorHtml([
    { id: 7, position: 1, subject: '<TOP>', protocol_blocks: [{ id: 3, content: '<Text>' }] }
]);
assert(html.includes('&lt;TOP&gt;'));
assert(html.includes('&lt;Text&gt;'));

const consultationReport = window.BRTop.protocolEditor.protocolEditorHtml([
    { id: 7, position: 4, subject: 'Bericht aus den Sprechstunden', protocol_blocks: [
        { id: 21, block_type: 'consultation_heading', content: '07.12.2026 · <Mitglied A>' },
        { id: 22, block_type: 'text', content: 'Entwurf & Rückfrage' },
        { id: 23, block_type: 'consultation_heading', content: '10.12.2026 · Mitglied B' },
        { id: 24, block_type: 'text', content: 'Keine wichtigen Ereignisse' }
    ] }
]);
assert.match(consultationReport, /<h4[^>]*>07\.12\.2026 · &lt;Mitglied A&gt;<\/h4>/);
assert.match(consultationReport, /<h4[^>]*>10\.12\.2026 · Mitglied B<\/h4>/);
assert.match(consultationReport, /data-block-id="22">Entwurf &amp; Rückfrage<\/textarea>/);
assert.match(consultationReport, /data-block-id="24">Keine wichtigen Ereignisse<\/textarea>/);
assert(!consultationReport.includes('data-block-id="21"'));
assert(!consultationReport.includes('data-block-id="23"'));

const status = new FakeStatus('Gespeichert');
const row = new FakeRow(status);
const textarea = new FakeTextArea(
    { action: 'protocol-block-content', topId: '7', blockId: '3' },
    'Alt',
    row
);
const editor = new FakeEditor([textarea]);
let saveCalls = [];
let loadCalls = 0;
let renderCalls = 0;
const repository = {
    async saveProtocolBlock(meetingId, topId, blockId, content) {
        saveCalls.push({ meetingId, topId, blockId, content });
    },
    async addProtocolBlock(meetingId, topId) {
        return { block: { id: 99 }, meetingId, topId };
    }
};
const controller = window.BRTop.protocolEditor.createController({
    byId: () => editor,
    repository,
    getMeetingId: () => 5,
    loadState: async () => {
        loadCalls += 1;
    },
    render: () => {
        renderCalls += 1;
    }
});

controller.init();

(async () => {
    controller.afterRender();
    assert.strictEqual(textarea.dataset.lastSaved, 'Alt');
    assert.strictEqual(textarea.dataset.dirty, '0');

    textarea.value = 'Neu';
    textarea.dataset.dirty = '1';
    await controller.saveDirty();
    assert.deepStrictEqual(saveCalls.pop(), {
        meetingId: 5,
        topId: '7',
        blockId: '3',
        content: 'Neu'
    });
    assert.strictEqual(textarea.dataset.lastSaved, 'Neu');
    assert.strictEqual(textarea.dataset.dirty, '0');
    assert.strictEqual(status.textContent, 'Gespeichert');

    const pending = [];
    repository.saveProtocolBlock = (meetingId, topId, blockId, content) => new Promise((resolve, reject) => {
        pending.push({ content, resolve, reject });
    });
    const changeText = value => {
        textarea.value = value;
        editor.listeners.input({ target: textarea });
    };
    const blurTextarea = () => editor.listeners.blur({ target: textarea });
    const settle = () => new Promise(resolve => setImmediate(resolve));

    changeText('Erste Änderung');
    blurTextarea();
    await settle();
    assert.deepStrictEqual(pending.map(save => save.content), ['Erste Änderung']);
    changeText('Zweite Änderung');
    pending[0].resolve();
    await settle();
    assert.strictEqual(textarea.dataset.lastSaved, 'Erste Änderung', 'Nur der bestätigte Text ist gespeichert.');
    assert.strictEqual(textarea.dataset.dirty, '1');
    assert.notStrictEqual(status.textContent, 'Gespeichert');

    let exportReady = false;
    const exportSave = controller.saveDirty().then(() => { exportReady = true; });
    await settle();
    assert.deepStrictEqual(pending.map(save => save.content), ['Erste Änderung', 'Zweite Änderung'], 'Blur und Export teilen den laufenden Schreibvorgang.');
    assert.strictEqual(exportReady, false);
    pending[1].resolve();
    await exportSave;
    assert.strictEqual(textarea.dataset.lastSaved, 'Zweite Änderung');
    assert.strictEqual(textarea.dataset.dirty, '0');
    assert.strictEqual(status.textContent, 'Gespeichert');

    changeText('Wiederholbarer Text');
    const failedSave = controller.saveDirty();
    const rejected = assert.rejects(failedSave, /Schreiben fehlgeschlagen/);
    await settle();
    pending[2].reject(new Error('Schreiben fehlgeschlagen'));
    await rejected;
    assert.strictEqual(textarea.dataset.lastSaved, 'Zweite Änderung');
    assert.strictEqual(textarea.dataset.dirty, '1');
    assert.strictEqual(status.textContent, 'Fehler beim Speichern');

    const retry = controller.saveDirty();
    await settle();
    assert.strictEqual(pending[3].content, 'Wiederholbarer Text');
    pending[3].resolve();
    await retry;
    assert.strictEqual(textarea.dataset.lastSaved, 'Wiederholbarer Text');
    assert.strictEqual(textarea.dataset.dirty, '0');

    await editor.listeners.click({
        target: new FakeButton({
            action: 'add-protocol-block',
            topId: '7'
        })
    });
    assert.strictEqual(loadCalls, 1);
    assert.strictEqual(renderCalls, 1);

    editor.textareas.push(new FakeTextArea(
        { action: 'protocol-block-content', topId: '7', blockId: '99' },
        'Neu',
        new FakeRow(new FakeStatus('Gespeichert'))
    ));
    controller.afterRender();
    assert.strictEqual(editor.textareas[1].focused, true);

    repository.addProtocolBlock = async () => {
        throw new Error('Kaputt');
    };
    await editor.listeners.click({
        target: new FakeButton({
            action: 'add-protocol-block',
            topId: '7'
        })
    });
    assert.deepStrictEqual(uiState.errors.pop(), {
        message: 'Kaputt',
        fallback: 'Protokollblock konnte nicht hinzugefuegt werden.'
    });

    console.log('BRTop protocol editor smoke test passed.');
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
