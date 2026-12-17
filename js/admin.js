(function() {
    'use strict';
    const translate = (typeof window !== 'undefined' && typeof window.t === 'function') ? window.t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

    const client = new window.OCA.FlzUrlaub.Shared.api.ApiClient({ appId: 'flzurlaub' });
    const confirmation = document.getElementById('flz-vacation-demo-confirm');
    const button = document.getElementById('flz-vacation-demo-install');
    const notice = document.getElementById('flz-vacation-demo-notice');
    if (!confirmation || !button || !notice) return;
    confirmation.addEventListener('change', () => { button.disabled = !confirmation.checked; });
    button.addEventListener('click', async () => {
        if (!confirmation.checked) return;
        button.disabled = true;
        notice.hidden = false;
        notice.className = 'flz-vacation-admin-notice';
        notice.textContent = translate('flzurlaub', 'Demo-Pack wird geprüft und installiert …');
        try {
            const response = await client.request('/api/admin/demo-pack/install', { method: 'POST', body: '{}' });
            notice.classList.add('is-success');
            notice.textContent = `${response.result.createdVacations} Urlaube angelegt; ${response.result.coveredGroups} Fachgruppen abgedeckt.`;
            confirmation.checked = false;
        } catch (error) {
            notice.classList.add('is-error');
            notice.textContent = error.message || translate('flzurlaub', 'Das Demo-Pack konnte nicht installiert werden.');
            button.disabled = false;
        }
    });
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
