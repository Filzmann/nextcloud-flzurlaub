# Changelog

## Unreleased

- Right-change durchgereicht zur kanonischen Quelle (2027-01-02): `VacationPermissionChangeHandler` schreibt nicht mehr in einen app-lokalen Override-Store, sondern reicht Peer-Zeilen an den öffentlichen flz_organization-V1-Dienst `AuthorizationChangeService` durch (`EDIT_PEER`/`EDIT_ASN_PEER` → Scope `vacation.edit`, `APPROVE_PEER`/`APPROVE_ASN_PEER` → Scope `vacation.approve`). `VacationPermissionOverrideService` entfällt; Provider und Runtime lesen nur noch die kanonische Organigramm-/Autorisierungsprojektion. VIEW_SCOPE-, Team-, Subordinate- und Admin-/Demo-/DPO-Zeilen bleiben read-only. Ohne verfügbaren V1-Vertrag wird kontrolliert abgelehnt (DomainException). 1 neuer l10n-Schlüssel. Test: `tests/PermissionChangeHandlerTest.php` — PHP-/JS-Suite grün.

- Berechtigungsmatrix right-change (2026-12-31): Neuer `VacationPermissionChangeHandler` (V1, `DetailedPermissionChangeHandler`) macht die gruppenbasierten Urlaubszeilen (Sichtbarkeit, Peer-Edit/-Approve, Genehmigungen) schreibbar. Native Ablage: `VacationPermissionOverrideService` (AppConfig `permission_group_overrides`); `VacationAccessService` wertet Overrides im Runtime-Pfad aus (Selbstgenehmigung bleibt verboten), `VacationPermissionProvider` projiziert sie alternativ in die Zeilenbedingungen. Eigene/Admin-/Demo-/DPO-Zeilen und die Team-Zeile bleiben read-only. 4 neue l10n-Schlüssel. Test: `tests/PermissionChangeHandlerTest.php` — PHP-/JS-Suite grün.

- Berechtigungen greifen serverseitig (2026-12-29, Simon): neue Capability-Schicht `VacationCapability` (kanonische Schlüssel) + `VacationCapabilityService` — lesen (`canView`/`canReadEmployee`), schreiben (`canWrite`), löschen (`canDelete`, eigener Endpunkt-Check) und genehmigen (`canApprove`) sind getrennte Prüfungen; `ApiController` nutzt sie an allen Lese-/Schreibpfaden, Provider und Runtime teilen dieselben Konstanten. Die fachliche Autorisierung bleibt org-basiert (flz_organization V1, Scopes `vacation.edit`/`vacation.approve`); genehmigte Urlaube benötigen für write/delete weiterhin das Genehmigungsrecht. `week()` liefert zusätzlich `canDelete` je Urlaub. Tests: VacationCapabilityServiceTest, SecuritySmokeTest, PermissionProviderTest; PHP-/JS-Suiten grün.

- - Graduelle Berechtigungen (2026-12-29, Simon): `vacation.manage-own` aufgeteilt in `.write` (planen/ändern) und `.delete` (löschen); `vacation.approve-subordinate` pro Hierarchiekante in `.execute` (genehmigen) und `.write` (bearbeiten). Test: PermissionProviderTest angepasst, PHP-Suite grün.

- Urlaubstagswert statt 8h-Konvention (Entscheidung Simon 2026-12-22): `PlannedLoadQueryListener` meldet Urlaub im planned-load-V1-Vertrag jetzt als reine Tageszahl (`days`, Stunden 0) statt 800 Hundertstel pro Tag; die Umrechnung in Stunden (Default Absicherung ÷ 30, optional pro DPA-AS überschreibbar in flz_dpa) erfolgt im Consumer flz_kapazitaet. Test-Stub `PlannedLoadInterval` um `days` ergänzt; Test erwartet Tage 3/3/1 bei 0 Stunden. Privacy-Katalog entsprechend angepasst.
- Geplante Belastung an flz_kapazitaet gemeldet (DPA-Kapazitäts-Abzug, Entscheidung Simon 2026-12-22): Neuer read-only `PlannedLoadQueryListener` beantwortet den öffentlichen flz_kapazitaet-V1-Vertrag `PlannedLoadQueryEvent` mit einer `PlannedLoadInterval` (Quelle „flzurlaub“, als reine Tageszahl (days; Umrechnung über den Urlaubstagswert — Default Absicherung ÷ 30, optional pro DPA-AS überschreibbar — im Consumer flz_kapazitaet), geplant und genehmigt, auf den Abfragezeitraum gekürzt) je Urlaub; Registrierung per class_exists-Guard (Standalone: ohne flz_kapazitaet unbeantwortet). Privacy-Katalog ergänzt (Empfänger unter `vacation_management`). Test: `tests/Listener/PlannedLoadQueryListenerTest.php` inkl. Provider-fehlt-Fall; PHP-/JS-Suiten grün.
- Demo-Content gemäß DC-01 vervollständigt: `VacationDemoPackService` implementiert den flz_shared-Vertrag V1 (`DemoContentPackInterface`: packId/install/cleanup/isActive/setActive), `cleanup()` entfernt nur app-eigene Demo-Urlaube und ruft `DemoAccountProvisioningService::cleanup('flzurlaub-demo')` auf (idempotent, Fremddaten unberührt). Neu: Cleanup-Aktion in `DemoAdminController` (Admin-Check + CSRF + ausdrückliche Bestätigung `confirmed === true`, auch für Install), Route `POST /api/admin/demo-pack/cleanup`, occ-Command `flzurlaub:demo:cleanup`, Listener auf `DemoContentStateChangedEvent` (bildet nur `setActive()` ab) sowie Statusanzeige und Install/Cleanup-Buttons in der Admin-Oberfläche. Vendor-Bundle auf flz_shared inkl. DemoContent/Event-Vertrag neu gerollt.
- Store-Release 0.8.3 live (2026-12-08): Bump nötig, weil der Store 0.8.2 (seit 04.12.) nicht überschreibt (POST war HTTP 200). Kandidat `nc35-rc20261208-03` aus `298f322` signiert (SHA-256 `caace136…374c`), GitHub-Release v0.8.3 + Store-POST HTTP 201; Store-Seite listet 0.8.3. URL-STORE-08 erledigt.
- SuiteMenuCapability-Fallback: Filzmann Urlaubsplanung registriert seinen eigenen Nextcloud-Hauptnavigationseintrag, wenn OrgSuite aktiv ist, aber deren SuiteMenuCapability menu_enabled === false meldet. Dies ergänzt den bestehenden Vertrag (eigener Eintrag bei inaktiver OrgSuite) um den neuen consumer-seitigen Fall rückwärtskompatibel und defensiv (Capability fehlt → kein eigener Eintrag).
- Unerwartete API-Fehler liefern HTTP 500 mit datensparsamer Diagnose statt
  eines irreführenden Eingabe- oder Nichtgefundenstatus; erwartete Fachfehler
  behalten ihre bisherigen Statuscodes.
- Installations- und Kalenderverträge auf den heutigen öffentlichen
  `flz_organization`-V1-Provider ohne LocalBase-Laufzeitabhängigkeit berichtigt.

- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php` und `docs/l10n-inventory.md`.

- Organisations-Testfixtures stammen aus dem gepinnten `flz_organization`-
  Provider statt aus wechselnden LocalBase-Standardwerten; dadurch prüfen
  lokaler Lauf und CI denselben Organisationsvertrag.
- Selbstgenehmigung bleibt auch bei aktivierten Kolleg*innenrechten gesperrt;
  Fehler des Organisations- oder Peerproviders verweigern den Zugriff
  geschlossen und verwerfen zwischengespeicherte Rechte.
- Die Urlaubsberechtigung prüft trotz positiver V1-Autorisierung zusätzlich
  direkte Führung und Bereich: direkte bereichsgleiche Führung ist erlaubt,
  indirekte und bereichsfremde Führung wird verweigert. Ein Test mit dem echten
  `flz_organization`-Provider war wegen indirekter Führung zunächst rot und ist
  nach der Korrektur grün. Der ursprüngliche zeitliche Ablauf der früheren
  Organisationsintegration ist nicht belegt und wird nicht als vollständiger
  Red–Green-Nachweis behauptet.
- Ausführbare JavaScript-Charakterisierungstests sichern Demo-Pack-Bestätigung,
  Erfolgs- und Fehlerzustände sowie den App-Bootstrap einschließlich
  Fehlernachrichten ab; beide Einstiege besitzen einen messbaren Laufzeitnachweis.
- Der isolierte Category-A-Browser-Smoke verwendet absolute Quellpfade, damit
  ausgeführte Bundle-Dateien der JavaScript-Coverage zugeordnet werden.
- Zustandslose Kategorie-A-Bausteine (`ModelApiTrait`, `ApiClient` und
  `Notice`) als app-lokal gebündelte, versionsgesperrte und namespace-isolierte
  Abhängigkeit eingebunden; das eigenständige Browserartefakt besitzt einen
  eigenen Lock und erzeugt ausschließlich `window.OCA.FlzUrlaub.Shared`. Die
  verbleibenden LocalBase-Nutzungen gehören weiterhin zu den getrennt zu
  migrierenden Kategorie-B-Verträgen.
- Organigrammansichten für alle Organigramm-Mitglieder geöffnet, EB-Ansichten
  je Büro und getrennte Peer-Bearbeitungs-/Genehmigungsrechte auf den
  fail-closed öffentlichen V1-Vertrag von `flz_organization` ohne
  LocalBase-Fallback umgestellt sowie das
  ausschließlich synthetische Demo-Pack als technische Adminausnahme ohne
  fachlichen Vollzugriff abgesichert.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, UI-/API- und Asset-Smokes nachgewiesen und den
  unterstützten Bereich auf die lückenlosen Hauptversionen 33 bis 35
  erweitert. Nextcloud 36 bleibt ungeprüft.
- Retention-Dry-Run vom LocalBase-Pilot auf den öffentlichen
  V1-Providervertrag des Datenschutz-Centers migriert; globale Vorschauen sind
  paginiert, datenminimiert und weiterhin strikt `REVIEW`-only.
- Die zeitlich begrenzte fachliche Adminfreigabe auf Mitglieder der
  Nextcloud-Gruppe `Datenschutzbeauftragte` begrenzt, die Steuerung aus dem
  technischen Adminbereich in den rollenabhängigen Hauptbereich verschoben
  und Allow-, Deny-, Manipulations-, UI-, Audit- und Providerprojektionen
  automatisiert abgesichert.
- Einen app-eigenen Processing-Metadata-Katalog für Urlaubsverwaltung und
  temporäre Adminfreigaben über den V1-Vertrag des Datenschutz-Centers
  veröffentlicht; die bestehende Retention-Vorschau bleibt `REVIEW`-only.
- Nextcloud 33.0.7 bis 34.0.2 durch Fresh Install und Upgrade 33→34 mit
  App-Suiten, DI-/Registrierungs-, API-, Rechte-, HTTPS-, Asset- und UI-Smokes unterstützt.
- Dokumentations- und Steuerungsstruktur vereinheitlicht.

## 0.8.3 (2026-12-08)

- Store-Release 0.8.3: Versions-Bump, weil der Store bestehende Versionen nicht überschreibt (Kandidat nc35-rc20261208-02 wurde als 0.8.2 mit HTTP 200 abgelehnt). Inhalt: alle seit 0.8.2 unreleased Änderungen (siehe bisheriger Unreleased-Abschnitt). Kandidat nc35-rc20261208-03, signiert, Store-Upload HTTP 201.


- Store 2026-12-08: Kandidat `nc35-rc20261208-02` aus HEAD `a03ebb9` gebaut (Gate exit 0, SHA-256 `0cd52942…e5a`) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — `dist/flzurlaub-store-nc35-rc20261208-02-signed.tar.gz` (SHA-256 `d9ffc3c7…0552`, 166 Dateien; Zertifikat PR #1512, crt-SHA-256 `e5b4ca48…71b` gegen upstream master verifiziert). Verbleibend: Store-Upload (Simon). Details in `docs/store-readiness.md`.
- Store: Zertifikats-PR nextcloud/app-certificate-requests#1512 am 30.11.2026 gemerged; `flzurlaub.crt` liegt im Registry (upstream master) und lokal in `~/.nextcloud/certificates/flzurlaub.crt` (geprüft 07.12.2026) — nächster Store-Release signierbar.
- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in name/summary/description; website/bugs-URL ergaenzt; l10n-Kataloge synchronisiert.
- `VacationPermissionProvider` konsolidiert die Projektionen: eine Regel „Eigenes Team“
  (`team:own`, Bedingung `any(teams)`) statt pro Team, eine Regel „Peer-Gruppe“
  (`peer:configured`, `any(configured groups minus asnPeer)`) statt pro Peer-Gruppe und
  eine Regel pro Rollen-Sichtbarkeit (`any(roleGroupIds)`). Die Berechtigungsmatrix zeigt
  dadurch 32 statt 61 Zeilen; das fachliche Berechtigungsverhalten ist unverändert
  (TDD: Provider-Test red→green, Suiten grün).
- Migration auf das zentrale Kategorie-A-Modul `SuiteNavigation` aus `flz_shared` 0.5.0 (orgsuite-SuiteMenuCapability-Consumer-Regel Simon 2026-12-01): Vendor-Bundle `vendor/flz-shared` neu gebaut (Lock-Version 0.5.0, inkl. `SuiteNavigation/StandaloneNavigationListener` und `SuiteMenuReader` mit korrekter NC-Schnittstelle `OCP\INavigationManager`, `TYPE_APPS === 'link'`). `lib/Listener/StandaloneNavigationListener.php` ist jetzt eine dünne Subklasse des Vendor-Listeners (app-lokal nur App-ID `flzurlaub`, Suite `flz` und der exakte Navigationseintrag: id/app `flzurlaub`, Order 82, Name „Urlaub“, Route `flzurlaub.page.index`); die DI-Registrierung in `Application.php` übergibt die Parameter inkl. `OCP\Capabilities\ICapabilitiesManager` für den Vendor-`SuiteMenuReader`. Ein app-lokaler `SuiteMenuGateway` existierte nicht. Tests auf die Vendor-Klassen umgebogen (`tests/StandaloneNavigationListenerTest.php` mit allen Szenarien inkl. `menu_apps.flz`-Fallback, Strukturtest `tests/Ui/StandaloneNavigationListenerCapabilityTest.php`); `php tests/run.php` und `node tests/run-js.mjs` grün.

## 0.8.2 (2026-12-04)

- Standalone-Verhalten ohne `flz_organization` gedreht (beauftragt Simon, 04.12.2026): Alle Nutzer*innen sehen alle Urlaubszeiträume (Team "Alle") und verwalten ihre eigenen Anträge; fremde Anträge und Genehmigungen bleiben serverseitig verweigert (403). Die Einschränkung erfolgt über Nextcloud-App-Gruppen. Ein vorhandener, aber fehlerhafter Org-Provider bleibt fail-closed.
- Store-Beschreibung de/en beschreibt das Standalone-Verhalten; mit `flz_organization` gelten zusätzlich rollen-/bereichsbasierte Sichtbarkeit und Genehmigungswege.


## 0.8.1 (2026-12-04)

- Store-Auftritt überarbeitet (beauftragt Simon, 04.12.2026): neues Filzmann-App-Icon (`img/app.svg`, Markenfarbe #245b78 mit Koffer-Motiv), Markdown-Beschreibungen de/en in `appinfo/info.xml` mit Feature-Liste und dezentem Verweis auf https://simonbeyer.de/filzmann/ sowie ein Store-Screenshot (`<screenshot>`-URL auf simonbeyer.de, lokale Kopie in `img/screenshots/`).

## 0.8.0 (2026-12-03)

- Handbuch: echte Screenshots aus der DDEV-Demo-Umgebung statt Platzhaltern
  (`docs/manual/screenshots/hauptansicht.png`, `bedienung.png`, `admin.png`;
  Jahresmatrix Assistenzteam C 2026 mit genehmigtem Urlaub, Bedienkopf mit
  eigenem Urlaubsformular, Admin-Panel Teamsichtbarkeit) und
  Beschreibungen im Manifest `screenshots.tsv` aktualisiert.
- Teamsichtbarkeit app-lokal konfigurierbar: Admin-Einstellungen (Teamansicht
  `own`/`organization`, BL-Flag), Admin-API `GET/POST /api/admin/settings`
  (nur native Admins, POST CSRF-geschützt und validiert), Persistenz als
  IAppConfig-JSON (`visibility_settings`). Die Konfiguration greift nur in den
  Lesepfaden (Teamkatalog, Personensicht) — Schreib- und Genehmigungsrechte
  bleiben unverändert (Trennung Berechtigung/Rolle).
- Teamkatalog pro Person gefiltert (Default-Modus `own`): Jede Person sieht nur ihre eigenen Teams —
  eigene ASN-Teams (ASN-Mitgliedschaft) sowie die Teams der eigenen
  Bürozuordnung (Büro-Ansicht des eigenen Bereichs, EB zusätzlich die EB-Ansicht
  des eigenen Büros; rollenbasierte Fachgruppen-Ansichten bleiben rollenbasiert).
  Die Büroleitung (BL und Stv. BL) sieht alle Teams des eigenen Büros inklusive
  der ASN-Teams, deren zuständige EB in diesem Büro ist, samt deren Mitgliedern.
  Native Admins mit aktiver app-lokaler Vollzugriffsfreigabe sehen weiterhin
  alle Teams. Fremdzugriff auf nicht sichtbare Teams liefert serverseitig 404.
- Genehmigung durch die zuständige EB gefixt: Die ASN-Teammitgliedschaft ist
  die massgebliche AS-Zuordnung — die EB genehmigt und bearbeitet alle
  Teammitglieder ihres ASN-Teams, auch wenn diese weitere Organigrammrollen
  tragen (z. B. `admin` in Team C). Andere EB sowie BL/Stv. BL im selben Team
  bleiben ausgeschlossen. BL und Stv. BL genehmigen EB und BO ihres Büros
  (ASN-unabhängig); BO-Peers bleiben auf die explizite Backend-Freigabe
  beschränkt.
- Fix Holiday-V1-Consumer: `OrganizationHolidayCalendarService::resolveProvider()`
  hatte keinen `use`-Import für `HolidayCalendarProvider`; der Rückgabetyp löste
  sich dadurch zu einer nicht existierenden Klasse im eigenen Namespace auf, der
  TypeError wurde still zu `null` (UI: „Ferien- und Feiertagsdienst nicht
  erreichbar“). Regressionstest
  `tests/OrganizationHolidayCalendarServiceTest.php` gegen die echte
  Provider-Kette mit gefülltem Cache.

## 0.7.1 (2026-12-01)

- Provider-Missing-Guards: Fehlende oder zu alte optionale Provider-Apps
  (`flz_organization`, `flz_data_protection`, `flz_permission_matrix`) fuehren
  nicht mehr zu HTTP 500 ("Class not found"), sondern zu fail-closed
  Standalone-Verhalten. Store-Installation allein ist damit fehlerfrei nutzbar.

## 0.7.0 (2026-11-30)

- Stabile Version für den offiziellen Nextcloud App Store (Nachfolger von 0.7.0-rc.2).
- Store-Paket signiert (Zertifikat nextcloud/app-certificate-requests, appinfo/signature.json mit unpräfixierten Hash-Pfaden), reproduzierbarer Build.

## 0.7.0-rc.1

- Subjectgebundene persönliche Datenauskunft für eigene Urlaubszeiträume einschließlich eigener Notizen ergänzt.
- Konfigurierbare, ausschließlich lesende Retention-Vorschau mit `REVIEW`-Kandidaten eingeführt; sie löscht und verändert keine Daten.

## 0.6.0-rc.2

- Ferien- und Feiertagsdaten auf den gemeinsamen, ausfallsicheren LocalBase-Kalendervertrag umgestellt und den früheren app-eigenen Refreshjob entfernt.
- Sichtbarkeits-, Hierarchie- und Peer-Rechte mit lokalen sowie realen selbstbereinigenden DDEV-Matrizen abgesichert.
- Fresh- und Upgrade-Schema mit synthetischen Bestandsdaten reproduzierbar geprüft und das manuelle Abnahmeformular auf den aktuellen Produktvertrag erweitert.

## 0.5.0-rc.4

- Berliner Schulferien und gesetzliche Feiertage dynamisch aus der OpenHolidays API geladen, validiert und als ausfallsicherer Jahrescache in Nextcloud gespeichert.
- Flache, benannte Ferien- und Feiertagsbänder sowie feste Personenachse und gleich breite Tagesspalten ergänzt.
- Samstage, dunklere Sonntage, Feiertagsspalten sowie eigenständige Markierungen für Heiligabend und Silvester zugänglich und farblich unterschieden.
- Täglichen Hintergrundjob für die Aktualisierung des aktuellen und der zwei folgenden Jahre auch bei Updates bestehender Installationen idempotent registriert.

## 0.5.0-rc.1

- Eigenständige Navigation ohne OrgSuite ergänzt.
- Abwesenheitsfähigkeit über den optionalen LocalBase-Integrationsvertrag veröffentlicht.
- Sichtbarer Standalone-Hinweis ergänzt, wenn die automatische Kalenderkonfliktprüfung fehlt.

## 0.4.14-rc.1

- Öffentliche Projekt-, Quellcode- und Fehlerkanäle ergänzt.
- Neutrale Assistenzteams Team A, Team B und Team C in Sichtbarkeitsverträgen.

## 0.4.13-rc.1

- Erster reproduzierbarer Staging-Releasekandidat für Nextcloud 34 und PHP ab 8.3.
- Gemeinsame Team- und Organisationssichten mit serverseitiger Rechteprüfung.
- Überschneidungs- und Dienst-/Terminkonflikte bei Genehmigungen.
- Authentifizierte CSRF-, Konflikt- und HTTP-Rechtematrix.
