(function() {
    'use strict';
    const translate = (typeof window !== 'undefined' && typeof window.t === 'function') ? window.t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

    const client = new window.OCA.FlzUrlaub.Shared.api.ApiClient({ appId: 'flzurlaub' });
    const confirmation = document.getElementById('flz-vacation-demo-confirm');
    const button = document.getElementById('flz-vacation-demo-install');
    const notice = document.getElementById('flz-vacation-demo-notice');
    if (!confirmation || !button || !notice) return;
    const cleanupConfirmation = document.getElementById('flz-vacation-demo-cleanup-confirm');
    const cleanupButton = document.getElementById('flz-vacation-demo-cleanup');
    const status = document.getElementById('flz-vacation-demo-status');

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
            notice.className = 'flz-vacation-admin-notice';
            notice.textContent = pendingText;
            try {
                const response = await client.request(path, { method: 'POST', body: '{"confirmed":true}' });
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
        translate('flzurlaub', 'Demo-Pack wird geprüft und installiert …'),
        (response) => `${response.result.createdVacations} Urlaube angelegt; ${response.result.coveredGroups} Fachgruppen abgedeckt.`,
        translate('flzurlaub', 'Das Demo-Pack konnte nicht installiert werden.'),
        () => setStatus(translate('flzurlaub', 'Demo-Pack ist aktiv.'))
    );
    wireAction(
        cleanupConfirmation,
        cleanupButton,
        '/api/admin/demo-pack/cleanup',
        translate('flzurlaub', 'Demo-Pack wird entfernt …'),
        (response) => `${response.result.deletedVacations} ${translate('flzurlaub', 'Demo-Urlaube und')} ${response.result.deletedUsers} ${translate('flzurlaub', 'Demokonten entfernt.')}`,
        translate('flzurlaub', 'Das Demo-Pack konnte nicht entfernt werden.'),
        () => setStatus(translate('flzurlaub', 'Demo-Pack ist nicht aktiv.'))
    );
}());

// Sichtbarkeits-Konfiguration: laden, anzeigen, speichern (nur Anzeige, keine Rechte).
(function() {
    'use strict';
    const translate = (typeof window !== 'undefined' && typeof window.t === 'function') ? window.t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

    const client = new window.OCA.FlzUrlaub.Shared.api.ApiClient({ appId: 'flzurlaub' });
    const mode = document.getElementById('flz-vacation-admin-team-mode');
    const officeLeadAll = document.getElementById('flz-vacation-admin-office-lead-all');
    const save = document.getElementById('flz-vacation-admin-visibility-save');
    const notice = document.getElementById('flz-vacation-admin-visibility-notice');
    if (!mode || !officeLeadAll || !save || !notice) return;

    const show = (text, ok) => {
        notice.hidden = false;
        notice.className = 'flz-vacation-admin-notice';
        notice.classList.remove('is-success', 'is-error');
        notice.classList.add(ok ? 'is-success' : 'is-error');
        notice.textContent = text;
    };

    client.request('/api/admin/settings').then(payload => {
        const settings = payload && payload.settings ? payload.settings : null;
        if (!settings) return;
        if (settings.teamMode === 'organization') mode.value = 'organization';
        else mode.value = 'own';
        officeLeadAll.checked = settings.officeLeadAllOfficeTeams === true;
    }).catch(() => {});

    save.addEventListener('click', async () => {
        save.disabled = true;
        try {
            await client.request('/api/admin/settings', {
                method: 'POST',
                body: JSON.stringify({ teamMode: mode.value, officeLeadAllOfficeTeams: officeLeadAll.checked }),
            });
            show(translate('flzurlaub', 'Sichtbarkeit gespeichert.'), true);
        } catch (error) {
            show(error.message || translate('flzurlaub', 'Die Einstellungen konnten nicht gespeichert werden.'), false);
        } finally {
            save.disabled = false;
        }
    });
}());
