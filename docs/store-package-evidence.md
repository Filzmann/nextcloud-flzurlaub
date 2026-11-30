# Store-Paket-, Lizenz- und Kategorie-A/B-Evidence (URL-STORE-03/05/06)

Stand: 29. November 2026. Arbeitsbaum uncommittet (Branch-Arbeit `codex/url-store-01-07`
wird nicht committet). Definierter Build-Commit: `aeeccdd06cfd612d12b95e125e98c32b1f66b6d4`
(`origin/main` zum Evidence-Zeitpunkt). Referenzmuster:
`flzcalendar/docs/store-package-evidence.md` (CAL-STORE-03/05/06).

## URL-STORE-03: Paketaufbau — Store-Kandidatenarchiv

Build über das Parent-Skript `scripts/build-app-store-candidate.sh`.

Da der Arbeitsbaum von `flzurlaub` fremde uncommittete Änderungen trägt
(`AGENTS.md`, `CHANGELOG.md`, `README.md`, `docs/architecture.md`,
`lib/Controller/ApiController.php`, untracked `tests/Controller/ApiControllerFailureTest.php`
— nicht Teil dieses Auftrags und unberührt), wurde der Build aus einem sauberen
temporären Clone des definierten Commits ausgeführt (Parent-Skript verlangt sauberen
Baum); das Archiv entspricht exakt dem Commit-Stand `aeeccdd`.

- **Command:** je Label `url-store-03-a` und `url-store-03-b` aus temp-Workspace
  (sauberer Clone bei `aeeccdd`): `DIST_ROOT=<parent>/dist bash
  scripts/build-app-store-candidate.sh --app flzurlaub --label url-store-03-{a,b}
  --commit aeeccdd…` — beide Exit 0, alle 10 Maschinenprüfungen OK (eine
  Archivwurzel mit `appinfo/info.xml`, keine Entwicklungsdateien/Tests/
  Root-Steuerung, LICENSE AGPL, l10n en.json/en.js, info.xml-Pflichtfelder
  vollständig, Lizenz `agpl`, keine Symlinks, kein LocalBase-Laufzeitbezug im
  Produktivcode, PHP-Lint aller Produktivdateien).
- **LocalBase-Hinweis:** die Build-Prüfung flaggt den stale Doc-Kommentar in
  `lib/Migration/Version000005Date202607220002.php` **nicht** (kein
  `OCA\LocalBase`-Muster); keine Umformulierung nötig.
- **Reproduzierbarkeit:** beide Läufe liefern bytegleiche Archive (`cmp` OK,
  identische SHA-256).
- **Artefakt:** `dist/flzurlaub-store-url-store-03-a.tar.gz` (im Parent-Workspace,
  `dist/` ist git-geignored) + `.evidence.json` (+ `.sha256`); Label
  `url-store-03-b` als Reproduzierbarkeitsnachweis.
- **SHA-256:** `a3daeeacdfac767128f31616d0ad6ca7a91aa796ad66b7da549fdb19989af73a`
- **Dateien im Archiv:** 136 Einträge, eine Wurzel `flzurlaub/`.
- **Größe:** 109.445 Bytes (tar.gz); unkomprimiert 415.572 Bytes.
- **SOURCE_DATE_EPOCH:** 1795897950 (Commit-Zeit) über
  `scripts/create-reproducible-tar-gz.sh`.
- **Ausschlüsse (verifiziert per Maschinenprüfung):** keine `tests/`, `.git`,
  `.github`, `node_modules`, `dist`, `build`, `.agents`, `AGENTS.md`, `ROADMAP.md`,
  keine `*.log`, keine Symlinks.
- **Secret-Scan des entpackten Archivs:** `grep -rIl "PRIVATE KEY\|BEGIN
  CERTIFICATE REQUEST"` → 0 Treffer. Keine Zertifikate, CSR oder privaten
  Schlüssel im Paket; Signierung siehe `docs/store-delivery-evidence.md`.

## URL-STORE-05: Lizenz-/Urheberrechtsinventar

- **App-Lizenz:** `LICENSE` = GNU AFFERO GENERAL PUBLIC LICENSE v3 (AGPL-3.0-or-later,
  App-Store-kompatibel); `appinfo/info.xml` `<licence>agpl</licence>` (Build-Check OK).
- **Gebündelte Kategorie-A-Komponente `flz_shared`** (app-lokal gebündelt, analog
  flzcalendar):
  - PHP: `vendor/flz-shared/` mit `LICENSE` (AGPL), `flz-shared.lock.json`
    (Paket `filzmann/shared-runtime` v0.2.0, sha256
    `ff892d12d9196d5a7b41b2b303f25cd3e458e8aa2092cb7db6a942a5fa3a187d`,
    `php_namespace` `OCA\FlzUrlaub\Vendor\Filzmann\Shared`), app-lokalem
    Composer-Autoloader `vendor/flz-shared/php/vendor/autoload.php`.
  - Browser: `js/shared/` mit `LICENSE` (AGPL), `flz-shared.lock.json`
    (Paket `@filzmann/shared-browser` v0.1.0, sha256
    `1c40294520dbfc9fd82c6696075ee14a65b0c9798fad05797ba00bebbe34a4d7`),
    Browser-Global `window.OCA.FlzUrlaub.Shared`.
- **Composer-Vendor-Pakete:** ausschließlich die Composer-Plattform selbst
  (`vendor/flz-shared/php/vendor/composer/`, MIT-Lizenz in
  `vendor/flz-shared/php/vendor/composer/LICENSE`). Keine weiteren
  Drittanbieter-Composer-Pakete; `vendor/flz-shared/php/composer.json` deklariert
  nur `php >= 8.3` und die namespace-isolierte PSR-4-Wurzel
  `OCA\FlzUrlaub\Vendor\Filzmann\Shared\` (autoloader-suffix
  `FlzUrlaubFlzSharedf85e3a1064379e19`).
- **LocalBase-Runtime-Abhängigkeit:** keine (Build-Maschinenprüfung OK; Produktivcode
  ohne `OCA\LocalBase`/`window.LocalBase`).
- **Secrets:** keine; Secret-Scan des Pakets 0 Treffer (siehe URL-STORE-03).
- **Urheberrecht:** gesamter App-Code und gebündeltes `flz_shared` liegen im eigenen
  Repository unter AGPL; keine fremden Codeanteile ohne Lizenzhinweis im Paket.

## URL-STORE-06: Kategorie-A/B-Konformität nach ADR 0001

- **Kategorie A (gebündelt, app-lokal):** `flz_shared` ist als gebaute, versionierte
  und sha256-gepinnte Produktionsabhängigkeit im Archiv enthalten (siehe
  URL-STORE-05). Genau ein reproduzierbar erzeugter, app-lokaler,
  namespace-isolierter Composer-Autoloader
  (`vendor/flz-shared/php/vendor/autoload.php`, Suffix
  `FlzUrlaubFlzSharedf85e3a1064379e19`); Browser-Bundle unter
  `window.OCA.FlzUrlaub.Shared` — kein `window.LocalBase`, kein Zugriff auf
  Nachbar-Repositories zur Laufzeit.
- **Kategorie B (externe Laufzeit-Apps):** `flzurlaub` konsumiert
  `flz_organization` und `flz_data_protection` ausschließlich über deren öffentliche,
  aktivierungs- und versionsgeprüfte V1-Verträge (fail-closed bei Fehlen); diese
  Apps sind **nicht** im Archiv enthalten und keine stillschweigende Voraussetzung
  des Pakets — das Store-Paket ist allein lauffähig (Standalone-Betrieb ohne
  Filzmann Kalender ist kein Fehler, siehe AGENTS.md).
- **Keine externe App-Abhängigkeit im Sinne des Store-Vertrags:** ADR 0001
  Store- und Releasevertrag Punkte 1–3 erfüllt: eine App-Wurzel, Kategorie-A
  im Archiv, keine zweite App-Wurzel, kein LocalBase, keine privaten
  Workspace-Pfade im Produktivcode (Build-Gate OK).

## Lokale Checks zum Evidence-Zeitpunkt (29.11.2026)

- `php tests/run.php` Exit 0 („Filzmann Urlaubsplanung PHP tests passed")
- `node tests/run-js.mjs` Exit 0 (alle JS-Smokes OK)
- Parent: `env -u CI -u GITHUB_ACTIONS bash scripts/check-fast` Exit 0
  („Schnelle Workspace-Prüfung: OK")
