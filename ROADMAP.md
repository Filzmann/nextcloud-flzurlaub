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

- **PROPOSAL, Entscheidung pending Simon:** kein Rebrand — App-ID bleibt
  `flzurlaub`, sichtbarer Name bleibt „Filzmann Urlaubsplanung"; `info.xml`
  `<id>`/`<name>` unverändert. Details in `docs/store-readiness.md`.

### URL-STORE-03 – Paketaufbau für Store-Archiv

- **Erhoben 29.11.2026** (`docs/store-package-evidence.md`): Store-Kandidatenarchiv
  via Parent `scripts/build-app-store-candidate.sh` aus sauberem Clone von Commit
  `aeeccdd` (origin/main), alle 10 Maschinenprüfungen OK, reproduzierbar (2
  bytegleiche Läufe), SHA-256
  `a3daeeacdfac767128f31616d0ad6ca7a91aa796ad66b7da549fdb19989af73a`, 136 Dateien,
  109.445 Bytes; Artefakte in `dist/flzurlaub-store-url-store-03-{a,b}.tar.gz`.

### URL-STORE-04 – Rebrand-Umsetzung nach Entscheidung URL-STORE-02

- **Pending Simons Entscheidung:** bestätigt Simon das No-Rebrand (Vorschlag
  URL-STORE-02), ist URL-STORE-04 gegenstandslos.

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
  `flzurlaub/flzurlaub.csr`, CN=flzurlaub) — **pending Simon** (externer Schritt,
  separate Freigabe, analog flzcalendar PR #1510).
- **Signierung/Upload:** verbleibende separate Freigabeschritte (URL-STORE-08).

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
