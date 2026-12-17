# Roadmap – Filzmann Urlaubsplanung

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Aktueller Fokus

- Jahresmatrix, eigene Anträge, Genehmigungshierarchie und Bereichsgrenzen auf einem realitätsnahen Staging fachlich abnehmen.
- Die Konfliktprüfung gegen Filzmann Kalender und den gültigen Standalone-Betrieb ohne Kalender absichern.
- Sichtbarkeit und Datenschutz von Urlaubsnotizen und Organisationsansichten produktiv prüfen.
- Die additiv migrierten Pflege-, Fahrzeugverwaltungs- und Empfangsansichten samt positiven und negativen Hierarchierechten fachlich abnehmen.
- Die DPO-gesteuerte Adminfreigabe mit getrennten Konten für DPO, nativen
  Admin ohne DPO-Rolle und gewöhnliche Nutzung in DDEV oder Staging prüfen;
  Ablauf, Widerruf, Rollenverlust, CSRF und Tastaturbedienung einschließen.

## Store-Vorbereitung (URL-STORE)

### URL-STORE-01 – Store-Vorgaben und Verfügbarkeit erhoben

- Erhoben 29.11.2026: offizielle Nextcloud-Store-Vorgaben erneut verifiziert (kein
  Delta zur flzcalendar-Erhebung vom 29.11.2026); App-ID `flzurlaub` im
  Zertifikats-Registry `nextcloud/app-certificate-requests` und auf
  apps.nextcloud.com frei. Details in `docs/store-readiness.md`.

### URL-STORE-02 – Identitäts-Vorschlag / Zielidentität

- **ENTSCHIEDEN (Simon, 29.11.2026, bindend):** kein Rebrand — App-ID bleibt
  `flzurlaub`, sichtbarer Name bleibt **„Filzmann Urlaubsplanung"**;
  `info.xml` `<id>`/`<name>` unverändert. Details in `docs/store-readiness.md`.

### URL-STORE-03 – Paketaufbau für Store-Archiv

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): Store-Kandidatenarchiv
  via Parent `scripts/build-app-store-candidate.sh` aus sauberem Clone von Commit
  `aeeccdd` (origin/main), alle 10 Maschinenprüfungen OK, reproduzierbar (2
  bytegleiche Läufe), SHA-256
  `a3daeeacdfac767128f31616d0ad6ca7a91aa796ad66b7da549fdb19989af73a`, 136 Dateien,
  109.445 Bytes; Artefakte in `dist/flzurlaub-store-url-store-03-{a,b}.tar.gz`.

### URL-STORE-04 – Rebrand-Umsetzung nach Entscheidung URL-STORE-02

- **ENTSCHIEDEN (Simon, 29.11.2026):** Bestätigt No-Rebrand (URL-STORE-02),
  daher **gegenstandslos**.

### URL-STORE-05 – Lizenz-/Urheberrechtsinventar prüfen

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): LICENSE = AGPL v3,
  `info.xml` `<licence>agpl</licence>`; gebündeltes `flz_shared` (PHP
  `filzmann/shared-runtime` 0.2.0 + Browser `@filzmann/shared-browser` 0.1.0,
  je AGPL, sha256-gepinnt) mit Lizenzdateien; einziger Composer-Vendor-Inhalt ist
  die Composer-Plattform (MIT); kein LocalBase-Runtime-Bezug, kein Secret im Paket.

### URL-STORE-06 – Kategorie-A/B-Abhängigkeiten store-konform bündeln/dokumentieren

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): Kategorie-A
  (`flz_shared`) app-lokal gebündelt mit reproduzierbarem, namespace-isoliertem
  Composer-Autoloader (`OCA\FlzUrlaub\Vendor\Filzmann\Shared`) und Browser-Global
  `window.OCA.FlzUrlaub.Shared`; Kategorie-B-Apps (`flz_organization`,
  `flz_data_protection`) nur über öffentliche V1-Verträge, nicht im Paket;
  store-konform nach ADR 0001.

### URL-STORE-07 – Store-Beschreibung (DE/EN)

- **Erhoben 29.11.2026:** `appinfo/info.xml` `<description>` mit `lang="de"`/`lang="en"`
  (Urlaubsverwaltung, dezenter Hinweis auf https://simonbeyer.de/filzmann/);
  `<name>`/`<id>` unverändert; `php tests/run.php` und `node tests/run-js.mjs`
  grün. Rest von 07 (Review-Prozess/App-Store-Account) bleibt offen.

### URL-STORE-08 – Code-Signing und Veröffentlichung (eigener Freigabeschritt)

- **29.11.2026:** RC-Gate-Evidence dokumentiert in
  `docs/rc-gate-evidence.md` (DDEV NC 35.0.3.2, flzurlaub 0.7.0-rc.2 aktiv,
  Assets über HTTPS OK, Store-Kandidat byte-identisch aus Commit `4112a63`, SHA-256
  `10f5efac2c410121215c4a38f6abb19e62974fb97532fdc3fc99817c37139961`,
  überschreibt URL-STORE-03-Paket von `aeeccdd`).
- **Zertifikatsantrag-PR** gegen `nextcloud/app-certificate-requests` (Datei
  `flzurlaub/flzurlaub.csr`, CN=flzurlaub) — **PR #1512 gemerged 30.11.2026 14:02Z**
  (Stand 07.12.2026 geprüft): signiertes Zertifikat liegt im Registry (upstream master
  `flzurlaub/flzurlaub.crt`) und lokal in `~/.nextcloud/certificates/flzurlaub.crt`.
- **Signierung/Upload:** verbleibende separate Freigabeschritte (URL-STORE-08).
- **Aktualisiert 08.12.2026:** Kandidat `nc35-rc20261208-02` aus HEAD `a03ebb9` gebaut (Gate exit 0) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — signiertes Archiv `dist/flzurlaub-store-nc35-rc20261208-02-signed.tar.gz` SHA-256 `d9ffc3c7…0552` (166 Dateien; crt-SHA-256 `e5b4ca48…71b` gegen upstream verifiziert). Verbleibend: Store-Upload (eigener Freigabeschritt). **08.12.2026:** Store-POST für 0.8.2 war HTTP 200 (Version existiert seit 04.12., kein Overwrite) → Entscheidung Simon: Bump. Version 0.8.3 (`298f322`), Kandidat `nc35-rc20261208-03` signiert (SHA-256 `caace136…374c`), GitHub-Release v0.8.3 angelegt; Store-POST folgt mit neuem Account-Token. Details: `docs/store-readiness.md`.

## Geplante Erweiterungen

- Weitere Funktionen werden erst aufgenommen, wenn ein konkreter fachlicher Bedarf und der betroffene Rechtevertrag benannt sind.
- Optionale Integrationen bleiben read-only oder verwenden einen ausdrücklich freigegebenen kleinen LocalBase-Vertrag; fehlende Provider bleiben ein gültiger Zustand.

## Bewusst zurückgestellt – niedrigste Priorität

### FLZU-L10N – Oberfläche und Datumsdarstellung lokalisieren

Status seit 17. September 2026: Die Umsetzung beginnt erst nach allen höher
priorisierten Roadmap-Aufgaben und einer erneuten ausdrücklichen Freigabe des
Root-Vorhabens `ZM-06`. Neue Funktionen und Codeänderungen berücksichtigen
die spätere Lokalisierbarkeit an den jeweils berührten Stellen, lösen aber
keine flächige Umstellung oder Übersetzungsimplementierung aus.

Bei der späteren Umsetzung werden sichtbare Texte sowie Monats- und
Wochentagsnamen app-lokal auf Nextcloud-l10n umgestellt; ISO-Zeiträume,
Status-, Rollen-, Bereichs- und Providerwerte bleiben sprachneutral.
Provider-Namen werden nur gemäß ihrer belastbaren Locale-Quelle dargestellt.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/flzurlaub.md, review-2026-12-06.md)

### MKT-URL-01 – Export/Portabilität der Urlaubsdaten konzipieren und umsetzen

- Aufgabe: Export/Portabilität der Urlaubsdaten (maschinenlesbar, z. B. CSV/JSON) konzipieren und umsetzen — additive Änderung nach ADR 0005 mit Tests.
- Begründung: Lücke aus der Marktanalyse — `docs/market-analysis/produkte/flzurlaub.md` belegt „kein Export/Import“; Art. 20 DSGVO / EU Data Act (Switching-Pflichten ab 12.09.2027) machen Portabilität zum Wechselargument (`docs/market-analysis/roadmap-empfehlungen.md`, H1 „Export-Lücken schließen“).
- Status: umgesetzt 2026-12-06 — `GET /api/export/{json|csv}` exportiert alle eigenen Urlaube maschinenlesbar (additiv nach ADR 0005; serverseitig auf die eigene UID beschränkt). TDD: `tests/Controller/ApiControllerExportTest.php` (Red: undefined method, Green nach Implementierung); `php tests/run.php` + `node tests/run-js.mjs` grün, L10n-Rohtext-Gate via Katalogeintrag erfüllt. Vermerkt in `resources/privacy-processing.json` (exports_and_reports) und `docs/manual/HANDBUCH.md`. Offen: UI-Download-Button im Einstellungs-Tab, Admin-Gesamtexport.

### MKT-URL-02 – Vermarktungs-/Handbuchunterlagen (RR-01) für die Production-App

- Aufgabe: Vermarktungs-/Handbuchunterlagen (RR-01) für die Production-App (Store seit 30.11.2026) mit Positionierung „souveräne On-Prem-Urlaubsverwaltung“ (DSGVO, kein AVV mit US-Cloud) erstellen.
- Begründung: `docs/market-analysis/roadmap-empfehlungen.md` P0 — Store-Präsenz aktiv vermarkten mit Positionierung „souveräne On-Prem-Alternative“ (DSGVO-Kaufdruck, NC-Store-Lücke in der Domäne); siehe auch `docs/market-analysis/review-2026-12-06.md`.
- Status: Handbuch-Verankerung „Souveräne On-Prem-Urlaubsverwaltung“ in `docs/manual/HANDBUCH.md` ergänzt 2026-12-06. Verbleibend: weitere Vermarktungs-/Vertriebsunterlagen außerhalb des App-Repos. Gate: Freigabe Simon.

### MKT-URL-03 – Retention-V2 (löschend) nach DP-09 ausrollen

- Aufgabe: Retention-V2 (löschend) nach DP-09 ausrollen, sobald flz_data_protection V2 freigegeben ist (aktuell REVIEW-only).
- Begründung: `docs/market-analysis/roadmap-empfehlungen.md` — Retention derzeit nur Dry-Run/REVIEW; produktives Löschregime ist erst nach Freigabe von flz_data_protection V2 fachlich zulässig.
- Status: zurückgestellt (bis Freigabe flz_data_protection V2); Gate: Freigabe Simon.
