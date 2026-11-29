# Release-Candidate-Gate Evidence – Filzmann Urlaubsplanung (URL-STORE-08)

Stand: 29. November 2026 | definierter Commit
`4112a63b6a72eb6c6e53000989642cb09c926767` (Merge PR #15, identisch mit
`origin/main` zum Gate-Zeitpunkt). Muster: `flzcalendar/docs/rc-gate-evidence.md`
und `flzroom/docs/rc-gate-evidence.md`.

## RC-Gate-Daten (erhoben durch Coordinator am 29.11.2026)

### DDEV-Laufzeitumgebung

- **Nextcloud**: 35.0.3.2, `installed: true`, `maintenance: false`,
  `needsDbUpgrade: false` (Nachweis: `ddev exec php occ status` in `nextcloud-dev`).

### Aktivierte Apps (Relevanz für Store-Kandidat)

Ausgabe `occ app:list`, Section **Enabled**:

```
flzurlaub 0.7.0-rc.2
flzcalendar
flzrooms
orgsuite
…
```

### Ressourcen over HTTPS (statischer Webserver)

| URL | HTTP-Status | Content-Type | Anmerkung |
| --- | --- | --- | --- |
| `https://nextcloud-dev.ddev.site/custom_apps/flzurlaub/css/style.css` | 200 | `text/css` | — |
| `https://nextcloud-dev.ddev.site/custom_apps/flzurlaub/js/main.js` | 200 | `text/javascript` | — |
| `https://nextcloud-dev.ddev.site/apps/flzurlaub/` | 401 | — | Unauthentifiziert — korrekt, App erfordert Login |

### App-Metadaten (`appinfo/info.xml`)

- **Version**: 0.7.0-rc.2
- **Nextcloud-Unterstützung**: `min-version="33"`, `max-version="35"` —
  Nextcloud 35.0.3.2 liegt im unterstützten Bereich.
- **PHP-Mindestversion**: 8.3
- **Signaturstatus**: noch kein `appinfo/signature.json` im Paket (Signierung ist
  separater URL-STORE-08-Freigabeschritt).

### Store-Kandidat-Archiv

Build über das Parent-Skript `scripts/build-app-store-candidate.sh`:

- **Command:** `bash scripts/build-app-store-candidate.sh --app flzurlaub`
  `--label url-rc-gate-a --commit 4112a63b6a72eb6c6e53000989642cb09c926767` und
  zweiter Lauf `--label url-rc-gate-b` — beide Exit 0, alle 10 Maschinenprüfungen OK.
- **Reproduzierbarkeit:** beide Läufe liefern byteidentische Archive (`cmp` OK).
- **SHA-256:** `10f5efac2c410121215c4a38f6abb19e62974fb97532fdc3fc99817c37139961`
- **Artefakte:** `dist/flzurlaub-store-url-rc-gate-a.tar.gz` +
  `dist/flzurlaub-store-url-rc-gate-a.evidence.json` (+ `.sha256`) sowie label
  `url-rc-gate-b` als Reproduzierbarkeitsnachweis (git-geignored im Parent).
- **Build-Basis**: Commit `4112a63b6a72eb6c6e53000989642cb09c926767` (`info.xml`
  description in PR #15 geändert; älteres URL-STORE-03-Paket mit SHA-256
  `a3daeeacdfac767128f31616d0ad6ca7a91aa796ad66b7da549fdb19989af73a` aus
  Commit `aeeccdd` wird dadurch überschrieben).
- **Build-Hinweis**: Da der Arbeitsbaum von `flzurlaub` fremde uncommittete Änderungen
  trägt (`AGENTS.md`, `CHANGELOG.md`, `README.md`, `docs/architecture.md`,
  `lib/Controller/ApiController.php`, untracked `tests/Controller/ApiControllerFailureTest.php`
  — nicht Teil dieses Auftrags und unberührt), wurde der Build aus einem sauberen
  temporären Clone des definierten Commits ausgeführt (Parent-Skript verlangt sauberen
  Baum); das Archiv entspricht exakt dem Commit-Stand `4112a63`.

### Zertifikatsantrag

- **PR**: `nextcloud/app-certificate-requests` — **noch nicht gestellt**
- **Datei**: `flzurlaub/flzurlaub.csr` (geplant)
- **Common Name (CN)**: `flzurlaub`
- **Status**: **Pending Simon** — externer Schritt durch Simon, separate Freigabe
- **Signierung/Upload**: verbleibende separate Freigabeschritte (URL-STORE-08).

## Lokale Nachweise zum Gate-Zeitpunkt

- `php tests/run.php` Exit 0: **Filzmann Urlaubsplanung PHP tests passed**
- `node tests/run-js.mjs` Exit 0: alle JavaScript-Smokes OK
- `git log --oneline -1`: Commit `4112a63` (Merge PR #15, URL-STORE-01..07)
- **Fremde uncommitted Changes** im Worktree (siehe oben) — nicht Teil dieses
  Evidence, unberührt belassen.

## Abweichungen und Hinweise

- Die hier aufgelisteten Paket- und Installationsnachweise überschreiben das
  ältere URL-STORE-03-Paket (SHA-256
  `a3daeeacdfac767128f31616d0ad6ca7a91aa796ad66b7da549fdb19989af73a`),
  das aus Commit `aeeccdd` gebaut wurde. Der neue Build aus Commit `4112a63`
  enthält die aktuelle `info.xml`-Description (PR #15).
- Die Signierung mit dem Nextcloud-Zertifikat und der Upload in den Store bleiben
  explizit **ausstehende, manuelle Freigabeschritte** außerhalb dieses
  Evidence-Dokuments.
- Der Zertifikatsantrag-PR gegen `nextcloud/app-certificate-requests` wird
  separat durch Simon gestellt und durchläuft dort einen eigenen Freigabeprozess.
