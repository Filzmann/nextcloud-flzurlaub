import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { runInNewContext } from 'node:vm';

const adminUrl = new URL('../../js/admin.js', import.meta.url);
const source = readFileSync(adminUrl, 'utf8');

const element = () =>
({
    checked: false,
    disabled: false,
    hidden: true,
    textContent: '',
    className: '',
    classes: new Set(),
    classList: null,
    listeners:
    {
    },
    addEventListener(type, listener)
    {
        this.listeners[type] = listener;
    },
});

function makeClassList(el)
{
    return (
    {
        add: (...names) => names.forEach(name => el.classes.add(name)),
        remove: (...names) => names.forEach(name => el.classes.delete(name)),
    });
}

function buildContext({ elements, requests, failWith = null })
{
    for (const el of Object.values(elements)) el.classList = makeClassList(el);
    return (
    {
        document:
        {
            getElementById: id => elements[id] || null,
        },
        window:
        {
            OCA:
            {
                FlzUrlaub:
                {
                    Shared:
                    {
                        api:
                        {
                            ApiClient: class
                            {
                                constructor(config)
                                {
                                    this.config = config;
                                }
                                async request(path, options = {})
                                {
                                    requests.push(
                                    {
                                        path,
                                        options,
                                    });
                                    if (failWith)
                                    {
                                        throw failWith;
                                    }
                                    return (
                                    {
                                        result:
                                        {
                                            createdVacations: 7,
                                            coveredGroups: 3,
                                            deletedVacations: 7,
                                            deletedUsers: 3,
                                        },
                                    });
                                }
                            },
                        },
                    },
                },
            },
        },
        Promise,
        JSON,
        console,
    });
}

async function flush(times = 10)
{
    for (let index = 0; index < times; index++)
    {
        await Promise.resolve();
    }
}

// Positiv: change schaltet den Installationsbutton frei und wieder zu.
{
    const confirmation = element();
    const button = element();
    button.disabled = true;
    const notice = element();
    const requests = [];
    const context = buildContext(
    {
        elements:
        {
            'flz-vacation-demo-confirm': confirmation,
            'flz-vacation-demo-install': button,
            'flz-vacation-demo-notice': notice,
        },
        requests,
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    confirmation.checked = true;
    confirmation.listeners.change();
    if (button.disabled !== false) throw new Error('Bestätigtes Häkchen aktiviert den Installationsbutton nicht.');
    confirmation.checked = false;
    confirmation.listeners.change();
    if (button.disabled !== true) throw new Error('Entferntes Häkchen sperrt den Installationsbutton nicht wieder.');
    if (requests.length !== 0) throw new Error('Das Umschalten allein darf keine API-Anfrage auslösen.');
}

// Negativ: Klick ohne bestätigtes Häkchen löst keine Anfrage aus.
{
    const confirmation = element();
    const button = element();
    const notice = element();
    const requests = [];
    const context = buildContext(
    {
        elements:
        {
            'flz-vacation-demo-confirm': confirmation,
            'flz-vacation-demo-install': button,
            'flz-vacation-demo-notice': notice,
        },
        requests,
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    await button.listeners.click();
    if (requests.length !== 0) throw new Error('Klick ohne Bestätigung darf keine Installation anstoßen.');
    if (notice.hidden !== true) throw new Error('Klick ohne Bestätigung darf keine Hinweismeldung zeigen.');
}

// Positiv: bestätigter Klick ruft den geschützten Endpunkt auf und meldet Erfolg.
{
    const confirmation = element();
    confirmation.checked = true;
    const button = element();
    const notice = element();
    const requests = [];
    const context = buildContext(
    {
        elements:
        {
            'flz-vacation-demo-confirm': confirmation,
            'flz-vacation-demo-install': button,
            'flz-vacation-demo-notice': notice,
        },
        requests,
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    const click = button.listeners.click();
    if (button.disabled !== true || notice.hidden !== false || notice.textContent !== 'Demo-Pack wird geprüft und installiert …')
    {
        throw new Error('Während der Installation müssen Button gesperrt und Fortschrittshinweis sichtbar sein.');
    }
    await click;
    await flush();
    if (JSON.stringify(requests) !== JSON.stringify(
    [
        {
            path: '/api/admin/demo-pack/install',
            options:
            {
                method: 'POST',
                body: '{"confirmed":true}',
            },
        },
    ]))
    {
        throw new Error('Demo-Pack-Installation verwendet nicht den erwarteten API-Vertrag.');
    }
    if (!notice.classes.has('is-success')) throw new Error('Erfolgreiche Installation muss is-success setzen.');
    if (notice.textContent !== '7 Urlaube angelegt; 3 Fachgruppen abgedeckt.') throw new Error('Erfolgsmeldung unterschlägt die gemeldeten Anzahlen.');
    if (confirmation.checked !== false) throw new Error('Nach Erfolg muss das Bestätigungs-Häkchen zurückgesetzt werden.');
}

// Negativ: API-Fehler wird verständlich gemeldet und der Button wieder freigegeben.
{
    const confirmation = element();
    confirmation.checked = true;
    const button = element();
    const notice = element();
    const requests = [];
    const context = buildContext({
        elements: { 'flz-vacation-demo-confirm': confirmation, 'flz-vacation-demo-install': button, 'flz-vacation-demo-notice': notice },
        requests,
        failWith: new Error('Demo-Pack ist nicht verfügbar.'),
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    await button.listeners.click();
    await flush();
    if (requests.length !== 1) throw new Error('Fehlerfall muss genau eine API-Anfrage auslösen.');
    if (!notice.classes.has('is-error')) throw new Error('Fehlerfall muss is-error setzen.');
    if (notice.textContent !== 'Demo-Pack ist nicht verfügbar.') throw new Error('Fehlermeldung der API muss übernommen werden.');
    if (button.disabled !== false) throw new Error('Nach Fehler muss der Button wieder bedienbar sein.');
    if (confirmation.checked !== true) throw new Error('Nach Fehler darf das Häkchen nicht zurückgesetzt werden.');
}

// Positiv: Cleanup-Button folgt eigener Bestätigung, ruft den Cleanup-Endpunkt mit confirmed:true auf und aktualisiert den Status.
{
    const confirmation = element();
    const button = element();
    const notice = element();
    const cleanupConfirmation = element();
    const cleanupButton = element();
    cleanupButton.disabled = true;
    const status = element();
    const requests = [];
    const context = buildContext(
    {
        elements:
        {
            'flz-vacation-demo-confirm': confirmation,
            'flz-vacation-demo-install': button,
            'flz-vacation-demo-notice': notice,
            'flz-vacation-demo-cleanup-confirm': cleanupConfirmation,
            'flz-vacation-demo-cleanup': cleanupButton,
            'flz-vacation-demo-status': status,
        },
        requests,
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    cleanupConfirmation.checked = true;
    cleanupConfirmation.listeners.change();
    if (cleanupButton.disabled !== false) throw new Error('Bestätigtes Cleanup-Häkchen aktiviert den Cleanup-Button nicht.');
    const click = cleanupButton.listeners.click();
    if (cleanupButton.disabled !== true || notice.hidden !== false) throw new Error('Während des Cleanups müssen Button gesperrt und Hinweis sichtbar sein.');
    await click;
    await flush();
    if (JSON.stringify(requests) !== JSON.stringify(
    [
        {
            path: '/api/admin/demo-pack/cleanup',
            options:
            {
                method: 'POST',
                body: '{"confirmed":true}',
            },
        },
    ]))
    {
        throw new Error('Demo-Pack-Cleanup verwendet nicht den erwarteten API-Vertrag.');
    }
    if (!notice.classes.has('is-success')) throw new Error('Erfolgreiches Cleanup muss is-success setzen.');
    if (status.textContent !== 'Demo-Pack ist nicht aktiv.') throw new Error('Nach Cleanup muss der Status "nicht aktiv" melden.');
    if (cleanupConfirmation.checked !== false) throw new Error('Nach Erfolg muss das Cleanup-Häkchen zurückgesetzt werden.');
}

// Negativ: Cleanup-Klick ohne bestätigtes Häkchen löst keine Anfrage aus.
{
    const confirmation = element();
    const button = element();
    const notice = element();
    const cleanupConfirmation = element();
    const cleanupButton = element();
    const status = element();
    const requests = [];
    const context = buildContext(
    {
        elements:
        {
            'flz-vacation-demo-confirm': confirmation,
            'flz-vacation-demo-install': button,
            'flz-vacation-demo-notice': notice,
            'flz-vacation-demo-cleanup-confirm': cleanupConfirmation,
            'flz-vacation-demo-cleanup': cleanupButton,
            'flz-vacation-demo-status': status,
        },
        requests,
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    await cleanupButton.listeners.click();
    if (requests.length !== 0) throw new Error('Cleanup-Klick ohne Bestätigung darf keine Anfrage auslösen.');
    if (status.textContent !== '') throw new Error('Cleanup ohne Bestätigung darf den Status nicht verändern.');
}

// Negativ: ohne die erwarteten Elemente beendet sich das Skript ohne Fehler.
{
    const context = buildContext(
    {
        elements:
        {
        },
        requests: [],
    });
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
}

// Positiv: Sichtbarkeits-Panel lädt die Einstellungen und speichert sie per POST.
{
    const mode = element();
    mode.value = 'own';
    const officeLeadAll = element();
    const save = element();
    const notice = element();
    const requests = [];
    const context = buildContext(
    {
        elements:
        {
            'flz-vacation-demo-confirm': element(),
            'flz-vacation-demo-install': element(),
            'flz-vacation-demo-notice': element(),
            'flz-vacation-admin-team-mode': mode,
            'flz-vacation-admin-office-lead-all': officeLeadAll,
            'flz-vacation-admin-visibility-save': save,
            'flz-vacation-admin-visibility-notice': notice,
        },
        requests,
    });
    // ApiClient der gemeinsamen Hülle antwortet auf GET /api/admin/settings mit den gespeicherten Werten.
    context.window.OCA.FlzUrlaub.Shared.api.ApiClient = class
    {
        async request(path, options = {})
        {
            requests.push({ path, options });
            if (path === '/api/admin/settings' && (!options.method || options.method === 'GET'))
            {
                return { settings: { teamMode: 'organization', officeLeadAllOfficeTeams: false } };
            }
            return { settings: { teamMode: mode.value, officeLeadAllOfficeTeams: officeLeadAll.checked } };
        }
    };
    runInNewContext(source, context, { filename: fileURLToPath(adminUrl) });
    await flush();
    if (mode.value !== 'organization') throw new Error('Geladener Modus wird nicht in die Auswahl übernommen.');
    if (officeLeadAll.checked !== false) throw new Error('Geladenes BL-Flag wird nicht in die Checkbox übernommen.');
    mode.value = 'own';
    officeLeadAll.checked = true;
    await save.listeners.click();
    await flush();
    const post = requests.find(r => r.path === '/api/admin/settings' && r.options.method === 'POST');
    if (!post) throw new Error('Speichern löst keinen POST auf /api/admin/settings aus.');
    if (post.options.body !== JSON.stringify({ teamMode: 'own', officeLeadAllOfficeTeams: true })) throw new Error('POST-Body enthält nicht die UI-Werte: ' + post.options.body);
    if (!notice.classes.has('is-success')) throw new Error('Erfolgreiches Speichern muss is-success melden.');
    if (notice.textContent !== 'Sichtbarkeit gespeichert.') throw new Error('Erfolgsmeldung fehlt: ' + notice.textContent);
    if (save.disabled !== false) throw new Error('Speichern-Button muss nach Abschluss wieder bedienbar sein.');
}

console.log('Filzmann Urlaubsplanung admin smoke: OK');
