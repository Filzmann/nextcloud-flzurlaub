# Store-Readiness und Identitäts-Vorschlag (URL-STORE-01/02)

Stand: 29. November 2026. Erhoben als Grundlage für die Store-Vorbereitung von
**flzurlaub** (nächste Store-App nach flzcalendar); die zeitabhängigen Store-Vorgaben
werden vor jedem Release Candidate erneut gegen die offiziellen Quellen verifiziert.
Primäres Muster: `flzcalendar/docs/store-readiness.md` (CAL-STORE-01/02).

## URL-STORE-01: Offizielle Store-Anforderungen (Quellen erneut geprüft 29.11.2026)

Quellen (alle am 29.11.2026 per HTTP 200 erreichbar und inhaltlich geprüft):

- Publishing/Regeln: <https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/publishing.html>
- Releaseprozess: <https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/release_process.html>
- Code-Signing: <https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/code_signing.html>
- App-Store Developer Guide: <https://github.com/nextcloud/appstore/blob/master/docs/developer.rst>

**Delta seit der flzcalendar-Erhebung vom 29.11.2026: keine Änderung.** Die Kernvorgaben
sind identisch zur Erhebung in `flzcalendar/docs/store-readiness.md` (CAL-STORE-01):

- App-ID: eindeutig, lowercase, alphanumerisch (Start mit Buchstabe); sichtbarer Name
  und Beschreibung in `info.xml` vollständig und korrekt.
- Lizenz muss App-Store-kompatibel sein (AGPL-3.0-or-later; `flzurlaub` nutzt `agpl`).
- Paket als tar.gz aus genau einer App-Wurzel; keine Entwicklungsdateien, Tests,
  Secrets oder privaten Schlüssel; `info.xml` valide und vollständig.
- Code-Signing über Nextcloud-Zertifikat (`occ appstore:register`/`sign`), privater
  Schlüssel geheim, `appinfo/signature.json`, erneute Signierung nach jeder
  Paketänderung — siehe `docs/store-delivery-evidence.md`.
- Unterstützte Nextcloud-Versionen in `info.xml` (`min-version`/`max-version`);
  aktuell `33`–`35`.

## URL-STORE-01: Verfügbarkeits- und Konfliktprüfung (29.11.2026)

- **Zertifikats-Registry** `nextcloud/app-certificate-requests` (lokaler Clone
  `/home/filzmann/app-certificate-requests` auf `origin/master`, Stand
  `0c85f99`): Verzeichnisliste enthält `flzcalendar`, aber **keinen** Eintrag
  `flzurlaub`, `flzurlaub`-Varianten oder `filzmann` — **ID frei**.
- **App Store** `https://apps.nextcloud.com/apps/flzurlaub` (Abruf mit
  Browser-User-Agent): **HTTP 404** — keine Belegung unter dieser ID.
- App-ID `flzurlaub` erfüllt die Store-Regel (lowercase alphanumerisch, Start mit
  Buchstabe) und ist **public-tauglich**.

## URL-STORE-02: Identitäts-Vorschlag — **ENTSCHIEDEN (Simon, 29.11.2026, bindend)**

Analog CAL-STORE-02 entscheidet Simon: Identität und sichtbarer Name bleiben **nicht**
geändert (kein Rebrand):

| Objekt | heute | Ziel (entschieden) |
| --- | --- | --- |
| App-ID | `flzurlaub` | `flzurlaub` (**bleibt** — public-tauglich, im Zertifikats-Registry und App Store frei) |
| Sichtbarer Name | Filzmann Urlaubsplanung | **„Filzmann Urlaubsplanung" (bleibt — entschieden Simon 29.11.2026, kein Rebrand)** |
| PHP-Namespace | `OCA\FlzUrlaub` | bleibt |
| JS-Global | `OCA.FlzUrlaub` / `window.OCA.FlzUrlaub.Shared` | bleibt |
| Routen | `/apps/flzurlaub/...` | bleiben |
| l10n-Domain | `flzurlaub` | bleibt |
| AppConfig-/Config-Keys | `flzurlaub`-Präfix | bleibt |
| occ-Kommandos | `flzurlaub:*` | bleibt |
| Repositorium | `github.com/Filzmann/nextcloud-flzurlaub` | bleibt |
| DDEV-Mount | `custom_apps/flzurlaub` | bleibt |

ENTSCHIEDEN (Simon, 29.11.2026, bindend): kein Rebrand. App-ID und sichtbarer Name
bleiben. URL-STORE-04 (Rebrand-Umsetzung) ist damit **gegenstandslos**.

## Ist-Inventarisierung der Identität (grep-Nachweise, 29.11.2026)

| Objekt | heute | Nachweis |
| --- | --- | --- |
| App-ID | `flzurlaub` | `appinfo/info.xml` `<id>flzurlaub</id>` |
| Sichtbarer Name | `Filzmann Urlaubsplanung` | `appinfo/info.xml` `<name>` |
| PHP-Namespace | `OCA\FlzUrlaub\...` | bleibt |
| JS-Global | `window.OCA.FlzUrlaub.Shared` | bleibt |
| l10n-Domain | `flzurlaub` | bleibt |
| Routen | `/apps/flzurlaub/...` | bleibt |
| DDEV-Mount | `custom_apps/flzurlaub` | bleibt |

**Standalone-Status:** kein LocalBase-Laufzeitbezug im Produktivcode —
Build-Maschinenprüfung „kein LocalBase-Laufzeitbezug im Produktivcode" OK
(siehe `docs/store-package-evidence.md`, URL-STORE-03). Die Nennung „LocalBase"
im Doc-Kommentar von `lib/Migration/Version000005Date202607220002.php` wurde vom
Build-Gate **nicht** flaggt (kein `OCA\LocalBase`-Muster) und bleibt daher
unberührt.

## URL-STORE-07: Beschreibungstext (DE/EN) — umgesetzt 29.11.2026

- `appinfo/info.xml` `<description>` mit `lang="de"` und `lang="en"` nach
  flzcalendar/flzroom-Muster; `<name>` und `<id>` unverändert.
- DE: Urlaubsverwaltung (Urlaubszeiträume planen/genehmigen, Jahresmatrix mit
  Ferien/Feiertagen, read-only Bereitstellung an lokale Apps) plus dezenter
  Cross-Product-Hinweis auf <https://simonbeyer.de/filzmann/>.
- EN: analoge englische Fassung.
- `tests/Ui/L10nCatalogContractTest.php` benötigt keine Anpassung: das
  Rohtext-Gate matcht nur `<description>` ohne Attribute; `lang`-versehene
  Beschreibungen sind bereits lokalisiert. `php tests/run.php` und
  `node tests/run-js.mjs` grün (29.11.2026).

## Store-Kandidat rc-gate-2026-12-03 (03.12.2026)

`scripts/build-app-store-candidate.sh --app flzurlaub --label rc-gate-2026-12-03`
aus sauberem Commit 1a13a27: alle Maschinenprüfungen OK (Archivwurzel
`flzurlaub/`, keine Entwicklungsdateien, AGPL-Lizenz, l10n-Kataloge, kein
LocalBase-Bezug, Handbuch-Vertrag vollständig, PHP-Lint, Handbuch-PDF mit
eingebetteten Screenshots im Paket). Artefakt + Evidence:
`dist/flzurlaub-store-rc-gate-2026-12-03.tar.gz(.evidence.json)`.
DDEV-Runtime auf NC 35.0.3 grün: `tests/access-matrix-ddev-smoke.sh` exit 0
(inkl. Modus-Wechsel own → organization → own).

## Stand 2026-12-08 (Signierung nc35-rc20261208-02)

- Store-Kandidat frisch gebaut aus HEAD `a03ebb9` (Arbeitsbaum clean; Gate exit 0, alle Maschinenprüfungen OK): `dist/flzurlaub-store-nc35-rc20261208-02.tar.gz`, SHA-256 `0cd529421d2a9ab319ab377160704fced27f42d2f23f9b996530b16954ce8e5a`, Evidence `dist/flzurlaub-store-nc35-rc20261208-02.evidence.json`.
- Signierung in DDEV (NC 35.0.3.2) mit `occ integrity:sign-app` (key + `flzurlaub.crt` aus PR #1512, SHA-256 `e5b4ca487528456b9d20e38ee3f63cea0705a120f030ff3fe00461b55e67271b`, identisch mit upstream master; key↔cert-Pubkey-Match verifiziert): signiertes Archiv `dist/flzurlaub-store-nc35-rc20261208-02-signed.tar.gz`, SHA-256 `d9ffc3c7acf91954ed6782aaf67e6bd82680bb0ce586fda7cc1ea1a6d3ca0552`, 166 Dateien, signiert 2026-12-08T13:59:13Z (reproduzierbar, SOURCE_DATE_EPOCH=1796663491 = Commit-Epoche), Evidence `dist/flzurlaub-store-nc35-rc20261208-02-signed.tar.gz.evidence.json`.
- Verifikation: alle 125 Hashes aus `appinfo/signature.json` sha512-match (mismatches=0); Negativtest (Tamper an `appinfo/info.xml`) erkannt (mismatches=1), nach Restore wieder 0. Log: `/home/filzmann/br-compat-gate/work/buildsign-20261208-02.log`.
- Verbleibend (eigener Freigabeschritt, Simon): Store-Upload, GitHub-Release. URL-STORE-08 bleibt bis dahin offen.

## Stand 2026-12-08 (Store-Upload-Versuch nc35-rc20261208-02)

- Release-POST `POST /api/v1/apps/releases` für 0.8.2 mit Kandidat `-02`: **HTTP 200, kein 201** — die Version 0.8.2 ist bereits seit 2026-12-04 im Store; der Store überschreibt bestehende Versionen nicht.
- Store-Seite listet weiterhin 0.8.2 (geprüft 2026-12-08). Kandidat `-02` (SHA-256 `d9ffc3c7…`) liegt signiert bereit.
- Offene Entscheidung (Simon): bestehende Version stehen lassen oder Versions-Bump (z. B. 0.8.3) + Rebuild + Re-Sign + neuer POST. URL-STORE-08 bleibt bis zur Entscheidung offen.

## Stand 2026-12-08 (Store-Release 0.8.3 — LIVE nach Versions-Bump)

- Store-POST für 0.8.2 mit Kandidat `-02` war HTTP 200 (Version existierte seit 04.12., kein Overwrite) → Entscheidung Simon: Bump.
- Version 0.8.3 in info.xml + CHANGELOG (Commit `298f322`); Kandidat `dist/flzurlaub-store-nc35-rc20261208-03.tar.gz` aus `298f322` gebaut (Gate exit 0), in DDEV signiert: `dist/flzurlaub-store-nc35-rc20261208-03-signed.tar.gz`, SHA-256 `caace1363d9dd5970b37fe9bfb253c5c49c782346a85b06d1c5a809bfd05374c`, sha512-Hashes verifiziert + Tamper-Negativtest bestanden, Release-Signatur gegen crt Verified OK.
- GitHub-Release v0.8.3 angelegt (Asset HTTP 200). Store-Release-POST: **HTTP 201** am 2026-12-08.
- Store-Seite `https://apps.nextcloud.com/apps/flzurlaub` listet **0.8.3** (geprüft 2026-12-08). URL-STORE-08 damit erledigt.
