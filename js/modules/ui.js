(function() {
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    const { Notice, byId, esc } = window.OCA.BrTop.Shared.ui;
    const noticeBox = new Notice('brtop-notice', {
        baseClass: 'brtop-notice',
        typeClassPrefix: 'brtop-notice-'
    });

    const fmtDate = (date) => {
        const value = String(date || '');
        const parts = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        if (!parts) {
            return value;
        }

        return `${parts[3]}.${parts[2]}.${parts[1]}`;
    };

    const fmtTime = (time) => String(time || '').slice(0, 5);

    const fmtMeeting = (meeting) => {
        const date = fmtDate(meeting.meeting_date);
        const time = fmtTime(meeting.meeting_time);
        return [date, time, meeting.title].filter(Boolean).join(' · ');
    };

    const agendaKindLabel = (kind, requiresResolution, resolutionCount = 0) => {
        if (kind === 'section') {
            return translate('brtop', translate('brtop', 'Gliederung'));
        }
        if (kind === 'report') {
            return translate('brtop', translate('brtop', 'Bericht'));
        }
        if (kind === 'resolution' || Number(requiresResolution) === 1) {
            const count = Math.max(1, Number(resolutionCount || 0));
            return count > 1 ? `${count} Beschlüsse` : translate('brtop', translate('brtop', 'Beschluss'));
        }
        return translate('brtop', translate('brtop', 'Beratung'));
    };

    const agendaNumber = (top) => {
        if (top && typeof top.agendaNumberLabel === 'function') {
            return top.agendaNumberLabel();
        }

        const number = String(top.agenda_number || top.position || '').trim();
        return number === '' ? '' : number + '.';
    };

    const filePathParts = (filePath) => {
        const normalized = String(filePath || '').trim().replace(/\/+/g, '/');
        if (normalized === '' || normalized === '/') {
            return { dir: '/', file: '' };
        }

        const path = normalized.startsWith('/') ? normalized : '/' + normalized;
        const lastSlash = path.lastIndexOf('/');

        return {
            dir: lastSlash <= 0 ? '/' : path.slice(0, lastSlash),
            file: path.slice(lastSlash + 1)
        };
    };

    const fileLinkHref = (filePath) => {
        const { dir, file } = filePathParts(filePath);
        const query = `dir=${encodeURIComponent(dir)}${file ? `&scrollto=${encodeURIComponent(file)}` : ''}`;

        if (window.OC && typeof window.OC.generateUrl === 'function') {
            return window.OC.generateUrl('/apps/files/') + '?' + query;
        }

        return '/apps/files/?' + query;
    };

    const buttonIcons = Object.freeze({
        plus: '+',
        back: '&larr;',
        edit: '&#9998;',
        save: '&#10003;',
        delete: '&times;',
        up: '&uarr;',
        down: '&darr;',
        outdent: '&larr;',
        indent: '&rarr;',
        mail: '&#9993;',
        protocol: '&#9998;'
    });

    const buttonPresets = Object.freeze({
        editMeeting: { action: 'edit-meeting', icon: 'edit', label: translate('brtop', translate('brtop', 'Bearbeiten')) },
        deleteMeeting: { action: 'delete-meeting', icon: 'delete', label: translate('brtop', translate('brtop', 'Löschen')), className: 'flz-icon-btn--danger brtop-icon-button-danger' },
        editTop: { action: 'edit-top', icon: 'edit', label: translate('brtop', translate('brtop', 'Bearbeiten')) },
        saveTopTitle: { action: 'save-top-title', icon: 'save', label: translate('brtop', translate('brtop', 'Speichern')), className: 'brtop-icon-button-primary' },
        moveTopUp: { action: 'move-top', icon: 'up', label: translate('brtop', translate('brtop', 'Hoch')) },
        moveTopDown: { action: 'move-top', icon: 'down', label: translate('brtop', translate('brtop', 'Runter')) },
        outdentTop: { action: 'depth-top', icon: 'outdent', label: translate('brtop', translate('brtop', 'Ebene raus')) },
        indentTop: { action: 'depth-top', icon: 'indent', label: translate('brtop', translate('brtop', 'Ebene rein')) },
        deleteTop: { action: 'delete-top', icon: 'delete', label: translate('brtop', translate('brtop', 'Löschen')), className: 'flz-icon-btn--danger brtop-icon-button-danger' },
        addProtocolBlock: { action: 'add-protocol-block', icon: 'plus', label: translate('brtop', translate('brtop', 'Block hinzufügen')), className: 'brtop-icon-button-primary' }
    });

    const attrsHtml = (attrs) => Object.entries(attrs)
        .filter(([, value]) => value !== null && value !== undefined && value !== false)
        .map(([key, value]) => value === true ? esc(key) : `${esc(key)}="${esc(value)}"`)
        .join(' ');

    // Kanonische Aktions-Icons (shared.components.icons): Kernklasse "icon icon-<name>".
    const canonicalIconNames = Object.freeze({
        plus: 'add',
        edit: 'rename',
        save: 'checkmark',
        delete: 'delete',
        close: 'close',
        info: 'info'
    });

    const iconHtml = (icon) => {
        const iconClass = String(icon || 'item').replace(/[^a-z0-9_-]/gi, '-').toLowerCase();
        const canonical = canonicalIconNames[iconClass] || '';
        const iconValue = canonical ? '' : (buttonIcons[icon] || icon);
        const coreClass = canonical ? ` icon icon-${canonical}` : '';

        return `<span class="brtop-icon brtop-icon-${esc(iconClass)}${coreClass}" aria-hidden="true">${iconValue}</span>`;
    };

    const iconButtonHtml = (action, icon, label, attrs = {}, extraClass = '') => {
        const attrText = attrsHtml(attrs);

        return `
            <button class="flz-icon-btn brtop-icon-button ${esc(extraClass)}" type="button" data-action="${esc(action)}" title="${esc(label)}" aria-label="${esc(label)}"${attrText ? ' ' + attrText : ''}>
                ${iconHtml(icon)}
                <span class="brtop-button-label">${esc(label)}</span>
            </button>
        `;
    };

    const buttonPresetHtml = (preset, attrs = {}, extraClass = '') => {
        const button = buttonPresets[preset];
        if (!button) {
            throw new Error(`Unbekanntes BRTop-Button-Preset: ${preset}`);
        }

        return iconButtonHtml(
            button.action,
            button.icon,
            button.label,
            attrs,
            [button.className || '', extraClass].filter(Boolean).join(' ')
        );
    };

    const documentResultText = (result) => {
        const created = (result.created || []).join('\n');
        const warnings = (result.warnings || []).join('\n');
        return [
            result.folder ? `Ordner: ${result.folder}` : '',
            created ? `Erzeugt:\n${created}` : '',
            result.message || '',
            warnings ? `Hinweise:\n${warnings}` : ''
        ].filter(Boolean).join('\n\n');
    };

    const showNotice = (message, type = 'info') => {
        noticeBox.show(message, type);
    };

    const showError = (error, fallback = translate('brtop', translate('brtop', 'Fehler'))) => {
        noticeBox.error(error, fallback);
    };

    const showDocumentResult = (result, fallback) => {
        const text = documentResultText(result) || fallback;

        if (result && Array.isArray(result.warnings) && result.warnings.length > 0) {
            noticeBox.warning(text);
            return;
        }

        noticeBox.success(text);
    };

    window.BRTop = window.BRTop || {};
    window.BRTop.ui = {
        byId,
        esc,
        fmtDate,
        fmtTime,
        fmtMeeting,
        agendaKindLabel,
        agendaNumber,
        fileLinkHref,
        iconButtonHtml,
        buttonPresetHtml,
        documentResultText,
        showDocumentResult,
        showError,
        showNotice
    };
})();
