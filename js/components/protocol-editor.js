(function() {
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const {
        esc,
        fmtDate,
        agendaKindLabel,
        agendaNumber,
        buttonPresetHtml,
        showError
    } = window.BRTop.ui;

    const MOG_TOP_TYPES = ['consultation_report', 'sprechstunden'];

    function isMogTop(top) {
        return MOG_TOP_TYPES.includes(top && top.type ? top.type : '');
    }

    function mogButtonHtml(typ, id) {
        return `<button type="button" class="brtop-mog-entmarken" data-action="mog-entmarken" data-typ="${esc(typ)}" data-id="${esc(String(id))}" title="${esc(translate('brtop', translate('brtop', 'MoG-Markierung entfernen')))}">${esc(translate('brtop', translate('brtop', 'MoG')))}</button>`;
    }

    function mogSectionHtml(mog) {
        if (!mog) {
            return `<section class="brtop-mog"><h4>${esc(translate('brtop', translate('brtop', 'Monatsgespräch (MoG)')))}</h4><p class="brtop-meta">${esc(translate('brtop', translate('brtop', 'Die MoG-Liste wird geladen …')))}</p></section>`;
        }
        if (mog.load_error === true) {
            return `<section class="brtop-mog"><h4>${esc(translate('brtop', translate('brtop', 'Monatsgespräch (MoG)')))}</h4><p class="brtop-meta">${esc(translate('brtop', translate('brtop', 'Die MoG-Liste konnte nicht geladen werden.')))}</p></section>`;
        }
        if (mog.provider_available === false) {
            return `<section class="brtop-mog"><h4>${esc(translate('brtop', translate('brtop', 'Monatsgespräch (MoG)')))}</h4><p class="brtop-meta">${esc(translate('brtop', translate('brtop', 'Sprechstundenbuch nicht verfügbar — die MoG-Liste ist leer.')))}</p></section>`;
        }
        const liste = mog.monatsgespraech || { eintraege: [], faelle: [] };
        const eintraege = Array.isArray(liste.eintraege) ? liste.eintraege : [];
        const faelle = Array.isArray(liste.faelle) ? liste.faelle : [];
        const eintragLi = eintraege.map(e => `<li><strong>${esc(fmtDate(e.date || ''))}</strong> ${esc(e.kurzinhalt || '')} ${mogButtonHtml('eintrag', e.id)}</li>`).join('');
        const fallLi = faelle.map(f => `<li><strong>${esc(fmtDate(f.date || ''))}</strong> ${esc(f.thema || '')}${f.kontakt_name ? ` (${esc(f.kontakt_name)})` : ''} ${mogButtonHtml('fall', f.id)}</li>`).join('');

        return `<section class="brtop-mog">
            <h4>${esc(translate('brtop', translate('brtop', 'Monatsgespräch (MoG)')))}</h4>
            <p class="brtop-meta">${esc(translate('brtop', translate('brtop', 'Für das Monatsgespräch zwischen BR und Geschäftsführung markierte Einträge und Einzelfälle aus dem Sprechstundenbuch.')))}</p>
            <h5>${esc(translate('brtop', translate('brtop', 'Markierte Einträge')))}</h5>
            ${eintragLi ? `<ul class="brtop-mog-liste">${eintragLi}</ul>` : `<p class="brtop-meta">${esc(translate('brtop', translate('brtop', 'Keine markierten Einträge.')))}</p>`}
            <h5>${esc(translate('brtop', translate('brtop', 'Markierte Einzelfälle')))}</h5>
            ${fallLi ? `<ul class="brtop-mog-liste">${fallLi}</ul>` : `<p class="brtop-meta">${esc(translate('brtop', translate('brtop', 'Keine markierten Einzelfälle.')))}</p>`}
        </section>`;
    }

    function protocolBlockHtml(top, block) {
        const content = block && typeof block.content === 'string' ? block.content : '';
        const blockType = block && typeof block.block_type === 'string' ? block.block_type : 'text';

        if (blockType === 'consultation_heading') {
            return `
            <h4 class="brtop-consultation-heading">${esc(content)}</h4>
        `;
        }

        return `
            <div class="brtop-protocol-block-row">
                <textarea
                    class="brtop-protocol-block"
                    rows="4"
                    data-action="protocol-block-content"
                    data-top-id="${esc(top.id)}"
                    data-block-id="${esc(block.id)}">${esc(content)}</textarea>
                <small class="brtop-block-status">${translate('brtop', translate('brtop', 'Gespeichert'))}</small>
            </div>
        `;
    }

    function protocolEditorHtml(tops, mog) {
        if (tops.length === 0) {
            return '<p>' + translate('brtop', translate('brtop', 'Für diese Sitzung gibt es noch keine TOPs.')) + '</p>';
        }

        return tops.map(top => {
            const blocks = top.protocol_blocks || [];
            const blockList = blocks.length > 0
                ? blocks.map(block => protocolBlockHtml(top, block)).join('')
                : '<p class="brtop-meta">' + translate('brtop', translate('brtop', 'Noch kein Protokollinhalt.')) + '</p>';
            const kind = typeof top.kindLabel === 'function'
                ? top.kindLabel()
                : agendaKindLabel(top.agenda_item_kind, top.requires_resolution, top.resolution_count);
            const mogSection = isMogTop(top) ? mogSectionHtml(mog) : '';

            return `
                <div class="brtop-protocol-top">
                    <h3>
                        <span class="brtop-agenda-number">${esc(agendaNumber(top))}</span>
                        ${esc(top.subject)}
                    </h3>
                    <p class="brtop-meta">${esc(kind)}</p>
                    <div class="brtop-block-list">${blockList}</div>
                    ${mogSection}
                    ${buttonPresetHtml('addProtocolBlock', { 'data-top-id': top.id })}
                </div>
            `;
        }).join('');
    }

    function createController({ byId, repository, getMeetingId, loadState, render }) {
        let lastAddedProtocolBlockId = null;
        const pendingSaves = new WeakMap();

        async function entmarkeMog(button) {
            const typ = button.getAttribute('data-typ');
            const id = Number(button.getAttribute('data-id'));
            if (!['eintrag', 'fall'].includes(typ) || !Number.isInteger(id) || id <= 0) {
                return;
            }
            button.disabled = true;
            try {
                await repository.setMogMarkierung(getMeetingId(), typ, id, false);
                await loadState();
                render();
            } catch (e) {
                button.disabled = false;
                showError(e, translate('brtop', translate('brtop', 'MoG-Markierung konnte nicht entfernt werden.')));
            }
        }

        function afterRender() {
            const editor = byId('protocol-editor');

            editor.querySelectorAll('textarea[data-action="protocol-block-content"]').forEach(textarea => {
                textarea.dataset.lastSaved = textarea.value;
                textarea.dataset.dirty = '0';
            });

            if (lastAddedProtocolBlockId) {
                const textarea = Array.from(editor.querySelectorAll('textarea[data-action="protocol-block-content"]'))
                    .find(element => element.dataset.blockId === lastAddedProtocolBlockId);
                lastAddedProtocolBlockId = null;
                if (textarea) {
                    textarea.focus();
                }
            }
        }

        function needsSave(textarea) {
            return textarea.dataset.dirty === '1' || textarea.dataset.lastSaved !== textarea.value;
        }

        function saveBlock(textarea) {
            if (pendingSaves.has(textarea)) {
                return pendingSaves.get(textarea);
            }

            const meetingId = getMeetingId();
            const saving = writeBlockChanges(textarea, meetingId).finally(() => pendingSaves.delete(textarea));
            pendingSaves.set(textarea, saving);
            return saving;
        }

        async function writeBlockChanges(textarea, meetingId) {
            const topId = textarea.dataset.topId;
            const blockId = textarea.dataset.blockId;
            const status = textarea.closest('.brtop-protocol-block-row').querySelector('.brtop-block-status');

            while (needsSave(textarea)) {
                const content = textarea.value;
                status.textContent = 'Speichert...';
                try {
                    await repository.saveProtocolBlock(meetingId, topId, blockId, content);
                } catch (error) {
                    status.textContent = translate('brtop', translate('brtop', 'Fehler beim Speichern'));
                    throw error;
                }

                textarea.dataset.lastSaved = content;
                textarea.dataset.dirty = textarea.value === content ? '0' : '1';
                if (textarea.dataset.dirty === '0') {
                    status.textContent = translate('brtop', translate('brtop', 'Gespeichert'));
                }
            }
        }

        async function saveDirty() {
            const blocks = Array.from(byId('protocol-editor').querySelectorAll('textarea[data-action="protocol-block-content"]'));

            let textarea = blocks.find(block => pendingSaves.has(block) || needsSave(block));
            while (textarea) {
                await saveBlock(textarea);
                textarea = blocks.find(block => pendingSaves.has(block) || needsSave(block));
            }
        }

        async function addBlock(topId) {
            const result = await repository.addProtocolBlock(getMeetingId(), topId);

            if (result.block && result.block.id) {
                lastAddedProtocolBlockId = String(result.block.id);
            }

            await loadState();
            render();
        }

        function init() {
            byId('protocol-editor').addEventListener('click', async (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }
                const mogButton = event.target.closest('button[data-action="mog-entmarken"]');
                if (mogButton) {
                    await entmarkeMog(mogButton);
                    return;
                }
                const button = event.target.closest('button[data-action="add-protocol-block"]');
                if (!button) {
                    return;
                }

                try {
                    await saveDirty();
                    await addBlock(button.getAttribute('data-top-id'));
                } catch (e) {
                    showError(e, translate('brtop', translate('brtop', 'Protokollblock konnte nicht hinzugefuegt werden.')));
                }
            });

            byId('protocol-editor').addEventListener('input', (event) => {
                const textarea = event.target;
                if (!(textarea instanceof HTMLTextAreaElement) || textarea.dataset.action !== 'protocol-block-content') {
                    return;
                }

                textarea.dataset.dirty = '1';
                const status = textarea.closest('.brtop-protocol-block-row').querySelector('.brtop-block-status');
                status.textContent = translate('brtop', translate('brtop', 'Ungespeichert'));
            });

            byId('protocol-editor').addEventListener('blur', (event) => {
                const textarea = event.target;
                if (!(textarea instanceof HTMLTextAreaElement) || textarea.dataset.action !== 'protocol-block-content') {
                    return;
                }

                saveBlock(textarea).catch((e) => {
                    showError(e, translate('brtop', translate('brtop', 'Protokollblock konnte nicht gespeichert werden.')));
                });
            }, true);
        }

        return {
            init,
            afterRender,
            saveDirty
        };
    }

    window.BRTop = window.BRTop || {};
    window.BRTop.protocolEditor = {
        protocolEditorHtml,
        createController
    };
})();
