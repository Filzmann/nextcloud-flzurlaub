# Fach- und Integrationsarchitektur von Filzmann Urlaubsplanung

Diese Datei dokumentiert den geltenden Ist-Vertrag. Zukünftige Ziele stehen
in `ROADMAP.md`; kurze harte Arbeits-, Rechte- und Testregeln stehen in
`AGENTS.md`.

## Urlaubsmodell

Urlaube sind ganztägige inklusive Datumsbereiche je Nextcloud-UID. Zeiträume
derselben Person dürfen sich unabhängig vom Status nicht überschneiden;
angrenzende Zeiträume bleiben erlaubt. `planned` wird als `U?` angezeigt und
blockiert nicht. `approved` wird als `U` angezeigt und blockiert Dienste,
Termine, Standarddienste und Meetingverfügbarkeit im Filzmann Kalender.

Filzmann Urlaubsplanung ist die kanonische schreibende Urlaubsquelle. FlzPlaner besitzt keine
parallele Urlaubspersistenz. Der read-only Cross-App-Vertrag ist
`OCA\FlzOrganization\PublicApi\V1\AbsenceEmployeeDiscoveryEvent` für die bounded
Ermittlung betroffener Konto-UIDs sowie `AbsenceQueryEvent` mit
`AbsenceInterval`. Ganztägige inklusive Urlaubsdaten werden an den lokalen
Datumsgrenzen der im Event angefragten fachlichen Zeitzone ausgewertet;
Urlaubsnotizen verlassen Filzmann Urlaubsplanung nicht. Fachapps greifen nicht direkt auf
Tabellen anderer Apps zu.

## Frontend und gebündelte Browserbibliothek

`main.js` bleibt der schlanke Bootstrap für `VacationApp`; API-Zugriffe und
sichtbare Statusmeldungen verwenden die app-lokal gebündelten
Kategorie-A-Verträge `ApiClient` und `Notice` aus `flz_shared`. Das
reproduzierbare Browserartefakt liegt vollständig unter `js/shared`, besitzt
einen eigenen Paket-Lock und stellt seine Laufzeittypen ausschließlich unter
`window.OCA.FlzUrlaub.Shared` bereit. Es lädt weder Browserassets aus
LocalBase noch Dateien aus einem benachbarten Workspace-Repository.

## Sichtbarkeit und Genehmigung

Jede Person sieht nur ihre eigenen Teams: eigene ASN-Teams (ASN-Mitgliedschaft)
und die Teams der eigenen Bürozuordnung (Büro-Ansicht des eigenen Bereichs, EB
zusätzlich die EB-Ansicht des eigenen Büros; rollenbasierte Fachgruppen wie
Geschäftsführung/Stab, Pflege, Fahrzeugverwaltung und Empfang). Die Büroleitung
(BL und Stv. BL) sieht alle Teams des eigenen Büros inklusive der ASN-Teams,
deren zuständige EB in diesem Büro ist, samt deren Mitgliedern. Native Admins
mit aktiver app-lokaler Vollzugriffsfreigabe sehen weiterhin alle Teams.

Die Sichtbarkeit ist app-lokal konfigurierbar (Admin-Einstellungen,
`VacationVisibilitySettings`, IAppConfig-Schlüssel `visibility_settings`):
Modus `own` (Default) oder `organization` (alle Organigrammansichten) sowie das
BL-Flag `officeLeadAllOfficeTeams`; Admin-API `GET/POST /api/admin/settings`
nur für native Admins, Schreiben CSRF-geschützt und validiert. Die Konfiguration
betrifft ausschließlich Lesepfade (Teamkatalog, Personensicht) und erteilt
niemals Schreib- oder Genehmigungsrechte.

Nutzer*innen planen eigene Urlaube. Direkte Vorgesetzte bearbeiten geplante Urlaube und
genehmigen; die zuständige EB des ASN-Teams gilt für alle Teammitglieder als
direkte Vorgesetzte (ASN-Mitgliedschaft massgeblich, auch bei weiteren
Organigrammrollen; andere EB sowie BL/Stv. BL im selben Team ausgenommen).
BL und Stv. BL genehmigen EB und BO ihres Büros, dabei spielt ASN keine Rolle.
Eine Genehmigung genügt vorerst. Peer-Bearbeitung und Peer-Genehmigung sind
getrennte, standardmäßig deaktivierte Rechte. Bereichsgrenzen bleiben für
BO/EB wirksam. Eigene Genehmigung bleibt außer bei aktivem app-lokalem
Admin-Vollzugriff gesperrt.

Genehmigungen mit überschneidenden Diensten oder Terminen werden mit einer
read-only Konfliktliste abgelehnt; es erfolgt keine automatische Löschung.
Auch lesende Team-, Jahres- und Wochenendpunkte liefern nur den durch
`VacationVisibilityPolicy` erlaubten Ausschnitt. Urlaubsnotizen verbleiben in
Filzmann Urlaubsplanung und werden nicht an Consumer übertragen.

## Zeitlich begrenzter fachlicher Admin-Vollzugriff

Native Nextcloud-Administration bleibt von fachlicher Urlaubsberechtigung
getrennt. Vollzugriff entsteht nur für ein aktuell natives Administrationskonto
mit aktiver app-lokaler Freigabe und endet spätestens nach 24 Stunden. Nur
Mitglieder der kanonischen Nextcloud-Gruppe `Datenschutzbeauftragte` dürfen
Freigaben erteilen, widerrufen und deren Historie lesen; ein nativer Admin ohne
diese Rolle und gewöhnliche Konten werden ohne Zustandsänderung abgewiesen.

Die Steuerung liegt im authentifizierten Filzmann-Urlaubsplanung-Hauptbereich und bleibt
außerhalb der technischen Nextcloud-Administration. Schreibende Requests
verwenden den Nextcloud-CSRF-Schutz. Ein natives Administrationskonto ohne
aktive Freigabe sieht eine sichere Hinweismeldung; der Direktlink zur
Freigabesteuerung erscheint nur bei gleichzeitiger DPO-Rolle. Audit- und
Art.-15-Projektionen geben ausschließlich die subjectgebundene Beteiligung und
Zeitpunkte aus und neutralisieren Kennungen anderer beteiligter Personen.

## Processing-Metadaten

Der zusätzliche `ProcessingMetadataProvider` veröffentlicht den app-eigenen
Katalog `resources/privacy-processing.json` lazy über den öffentlichen
Standalone-V1-Vertrag des Datenschutz-Centers. Er trennt Urlaubsverwaltung
einschließlich freiwilliger Notizen von der Historie temporärer
Adminfreigaben. Der Katalog enthält keine personenbezogenen Laufzeitdaten.
Fachlicher Data Owner ist ausschließlich die jeweils zuständige Führungskraft;
IKT bleibt auf den technischen Betrieb begrenzt, Datenschutzbeauftragte
entscheiden über Policies und begründete Holds.

Die administrativ konfigurierbare Retention-Vorschau registriert sich lazy
über den öffentlichen V1-Vertrag des Datenschutz-Centers. Die app-eigene
globale Abfrage liefert Treffer seitenweise mit opaker Fortsetzung und nur
technische Urlaubsreferenz, Endzeitpunkt, Maßnahme und Begründung; UID und
Notiz verlassen diesen Pfad nicht. Sie liefert ausschließlich
`REVIEW`-Kandidaten und führt noch keine Löschung oder Anonymisierung aus. Die
beschlossene Policy löscht freiwillige Notizen sechs Monate nach Urlaubsende
und den verbleibenden Urlaubsdatensatz drei volle Kalenderjahre nach Ende des
Urlaubsjahres. Abgeleitete Intervalle führen keine eigene Historie.
Adminfreigabehistorien werden sechs Monate nach ihrem tatsächlichen Ende
vollständig gelöscht und durch Restore nie reaktiviert. Fehlende,
deaktivierte oder inkompatible Provider lösen keinen LocalBase-, SQL- oder
Reflection-Fallback aus.

Die Policy ist kein Implementierungs- oder Rechtsnachweis. Die V1-Ausführung
bleibt bis zu grünen app-lokalen Lösch-, Restore-, Hold-, Backupgrenz- und
Fehlertests REVIEW-only; Rechtsgrundlagen und betriebliche Backupfristen
bleiben fachlich beziehungsweise rechtlich zu klären.

## Organisation und Ansichten

Gruppen, Rollen, Bereiche, Assistenzteam-Präfix, Hierarchie und
Organisationssichten stammen aus dem aktivierten, kompatiblen und gültigen
öffentlichen V1-Vertrag von `flz_organization`. Filzmann Urlaubsplanung hält
nur eine app-lokale read-only Projektion der validierten Definition und führt
weder eine zweite Konfiguration noch einen LocalBase-Fallback. Separate
Assistenzteamgruppen mit einem Urlaubssuffix sind keine unterstützte
Datenquelle.

Büro Nordost, West und Süd bleiben eigenständige BO-Ansichten. Die Pflegeansicht
enthält stellvertretende PDL, Büroorganisation Pflege und PFK in dieser
Reihenfolge. Fahrzeugverwaltung und Empfang besitzen eigene globale Ansichten.
EB-Ansichten je Büro werden aus der validierten Organisationsdefinition
abgeleitet. Hierarchieentscheidungen und getrennte Peerfreigaben stammen aus
`OCA\FlzOrganization\PublicApi\V1\OrganizationAuthorizationService`.
Fehlende, deaktivierte, inkompatible, ungültige oder nicht verfügbare Provider
liefern fail-closed keine Organisationssicht und keine fachliche Freigabe.

## Ferien und Feiertage

Die Jahresmatrix zeigt Schulferien und gesetzliche Feiertage der
organisationsweit konfigurierten Region als getrennte read-only
Hintergrundebenen. Zusammenhängende Zeiträume erhalten flache benannte Bänder,
ohne Tagesspalten zu verbreitern. Vollständige Namen bleiben per Tooltip und
zugänglicher Beschriftung verfügbar. Wochenenden, Feiertage, Heiligabend und
Silvester werden zusätzlich textlich unterschieden.

`flz_organization` lädt die validierten Jahresstände anhand des gemeinsamen
Kalenderkontexts aus der OpenHolidays API. `DE`, `DE-BE` und
`Europe/Berlin` bleiben Bestandsdefaults. Der regionsgebundene gemeinsame
Cache wird täglich für das aktuelle und die zwei folgenden Jahre sowie
bedarfsgesteuert aktualisiert. Bei Ausfällen bleibt der letzte gültige Stand
mit erkennbarem Veraltet-Status verfügbar. Ferien und Feiertage verändern
weder Konflikte, Verfügbarkeit, Genehmigungen noch Rechte.

## Suite-Navigation

`lib/Listener/StandaloneNavigationListener.php` ist eine dünne Subklasse des
Kategorie-A-Moduls `SuiteNavigation` aus dem app-lokalen Vendor-Bundle
`flz_shared` 0.5.0 (`OCA\FlzUrlaub\Vendor\Filzmann\Shared\SuiteNavigation`).
Ohne aktive OrgSuite registriert die App ihren eigenen Hauptnavigationseintrag
(id/app `flzurlaub`, Order 82, Name „Urlaub“, Route `flzurlaub.page.index`);
bei aktiver OrgSuite entscheidet der öffentliche `SuiteMenuCapability`-Vertrag
(verbindliche Fallback-Regel Simon 2026-12-01: eigener Eintrag auch bei
`menu_enabled === false` oder wenn die eigene App-ID in `menu_apps.flz`
fehlt). Gelesen wird die Capability ausschließlich über den Vendor-`SuiteMenuReader`
von der öffentlichen OCP-Capabilities-API (`OCP\Capabilities\ICapabilitiesManager`);
private Nextcloud-APIs (`\OC\CapabilitiesManager`, `Server::get`) werden nicht
verwendet. Die korrekte NC-Schnittstelle ist `OCP\INavigationManager`
(`TYPE_APPS === 'link'`). Navigation erteilt keine Rechte.

## Standalone, Demo und Administration

Ohne Filzmann Kalender bleibt Urlaubsplanung gültig; nur die automatische
Dienst-/Terminkonfliktprüfung entfällt. Die eigenständige Laufzeit-App
`flz_organization` ist die einzige Quelle für organisationsweite Gruppen,
Hierarchie und Genehmigungsfreigaben. Filzmann Urlaubsplanung konsumiert
diesen Vertrag read-only und besitzt derzeit keine persönlichen
Dauereinstellungen und deshalb keinen leeren Einstellungstab.

Das Demo-Pack läuft nur nach ausdrücklicher Bestätigung, verwendet gemeinsame
synthetische Suite-Demokonten und übernimmt niemals fremde oder
LDAP-verwaltete Konten. Read-only LDAP-Gruppen brechen den Preflight ab.
WordPress-Bestandsdaten werden nicht importiert. Ein aktuell bestätigter
nativer Nextcloud-Admin darf ausschließlich dieses synthetische Pack ohne
fachliche Vollzugriffsfreigabe installieren. Die Ausnahme erteilt keine
Urlaubslese-, Schreib-, Genehmigungs- oder Freigaberechte.
