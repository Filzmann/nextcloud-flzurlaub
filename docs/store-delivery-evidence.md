# Store-Delivery Evidence – Filzmann Urlaubsplanung (URL-STORE-08)

Stand: 30. November 2026

## 1. Zertifikat
- Zertifikats-PR nextcloud/app-certificate-requests #1512 MERGED am 2026-11-30, Checks grün (validate-csr-cn, validate-folders, DCO).
- Zertifikat ~/.nextcloud/certificates/flzurlaub.crt, CN=flzurlaub, gültig bis 2037-03-07, chmod 600. Signing-Key: ~/.nextcloud/certificates/flzurlaub.key. Niemals Keys in Repo/Doku.

## 2. Signiertes Store-Paket
- Paket: /tmp/storesign-flzurlaub/dist/flzurlaub-store-flzurlaub-store-1-signed.tar.gz (Repo-Stand Commit 500960f, Version 0.7.0-rc.2 aus appinfo/info.xml)
- SHA-256: 0e2f845866df78af4c7bafd38f1f04caf4a003d75d1d090440106e5f29b10410
- Signierung: reproduzierbarer Build (scripts/build-app-store-candidate.sh + create-reproducible-tar-gz.sh, SOURCE_DATE_EPOCH=Commit-Zeit), dann in DDEV (nextcloud-dev) `ddev exec -d /var/www/html/html php occ integrity:sign-app --path=... --privateKey=... --certificate=...` (NC 35 hat kein appstore:sign), signature.json zurück ins Paket, repack. Keine Schlüssel im Repo/Workflow.

## 3. GitHub-Release (Download-Quelle für den Store)
- Release-Tag store-1 in Filzmann/nextcloud-flzurlaub: https://github.com/Filzmann/nextcloud-flzurlaub/releases/download/store-1/flzurlaub-store-flzurlaub-store-1-signed.tar.gz
- Download-URL per curl verifiziert: HTTP 200 am 2026-11-30.
- Release-Signatur (base64 sha512, `openssl dgst -sha512 -sign <key> <tar.gz> | openssl base64 -A`): lag in /tmp/sig-flzurlaub.txt, öffentlich einsehbar im Store-API-Feld releases[].signature.

## 4. Store-Registrierung und -Freigabe
- App registriert über https://apps.nextcloud.com/developer/apps/new (App-ID flzurlaub, Zertifikat + ID-Signatur `echo -n "flzurlaub" | openssl dgst -sha512 -sign <key> | openssl base64 -A`).
- Store-Seite: https://apps.nextcloud.com/apps/flzurlaub -> HTTP 200 am 2026-11-30.
- Öffentliche Store-API https://apps.nextcloud.com/api/v1/apps.json listet flzurlaub mit Release version=0.7.0-rc.2, rawPlatformVersionSpec ">=33 <=35", licenses=["agpl"], isNightly=false, signatureDigest=sha512, created=2026-11-30T15:58:58.449421Z.
- Freigabe-Zeitpunkt: 2026-11-30T15:58:58.449421Z (Eintrag in apps.json = freigegeben).

## 5. Nightly vs. Stable
- Aktuelles Release ist isNightly=false -> Stable-Kanal. Nightly-/Dev-Kanal später über separat freigegebene Nightly-Releases (Store-UI-Kennzeichnung bzw. Dev-Versionsschema); noch nicht eingerichtet, bewusst offen.

## 6. Reproduktionsbefehle
- Alle Kommandos aus Abschnitt 2-4 als kopierbare Befehlsblöcke.

## 7. Stabile Version 0.7.0 (2026-11-30)
- Version in appinfo/info.xml auf 0.7.0 erhöht (Nachfolger der rc-Version), CHANGELOG ergänzt, PR gemerged (Commit 8a0d25a).
- Signiertes Stable-Paket: GitHub-Release v0.7.0 in Filzmann/nextcloud-flzurlaub:
  https://github.com/Filzmann/nextcloud-flzurlaub/releases/download/v0.7.0/flzurlaub-store-flzurlaub-stable-1-signed.tar.gz (HTTP 200 verifiziert)
- SHA-256: 8ac475f30bbffb4b1196f9d60dce49318336da98b4cea3e8261548b852f53560
- Release-Signatur (base64 sha512): /tmp/sig-flzurlaub-stable.txt
- Signierung korrekt über das entpackte App-Verzeichnis (unpräfixierte Hash-Keys); `occ integrity:check-app flzurlaub --path=<entpackt>` Exit 0.
- Store-Formular: neues Release 0.7.0, NC 33–35, URL + Signatur wie oben. Stable (kein „-" im Versionsstring) → auf Stable-Channel-Instanzen sichtbar.

## 8. Patch-Release 0.7.1 (2026-12-01) — Provider-Missing-Guards
- Version in appinfo/info.xml auf 0.7.1 erhöht, CHANGELOG ergänzt, PR #28 gemerged.
- Guards: fehlende/alte optionale Provider-Apps (`flz_organization`, `flz_data_protection`, `flz_permission_matrix`) erzeugen kein HTTP 500 mehr, sondern fail-closed Standalone-Verhalten (PR #26). DDEV-Nachweis: ohne Provider-Apps Seite + /api/teams HTTP 200.
- Signiertes Patch-Paket: GitHub-Release v0.7.1 in Filzmann/nextcloud-flzurlaub:
  https://github.com/Filzmann/nextcloud-flzurlaub/releases/download/v0.7.1/flzurlaub-store-flzurlaub-stable-2-signed.tar.gz (HTTP 200 verifiziert)
- SHA-256: 636603d829b2db1384f628ee7bd043992538da47c82685c4ed7ddb333f8f2392
- Release-Signatur (base64 sha512, gegen flzurlaub.crt verifiziert): /tmp/storesign2/dist/flzurlaub-store-flzurlaub-stable-2-signed.tar.gz.sig
- Store-Upload via API (JSON): HTTP 200 am 2026-12-01; Store-Seite apps/flzurlaub listet 0.7.0 + 0.7.1. apps.json-CDN puffert (max-age 14400s).
- Production-Regel: ADR 0005 im Parent (keine breaking changes ab Store-Release).

## 9. Minor-Release 0.8.0 (2026-12-03)
- Version 0.8.0 in `appinfo/info.xml` (MINOR wegen additiver Funktion, ADR 0005), CHANGELOG ergänzt; Commit 9a51563 auf Branch `docs/evidence-0.7.1` (gepusht).
- Inhalt: Teamsichtbarkeit pro Person gefiltert + app-lokal konfigurierbar (Admin-API `GET/POST /api/admin/settings`, IAppConfig `visibility_settings`, Admin-Panel), EB-Genehmigung über ASN-Teammitgliedschaft gefixt, Holiday-V1-Consumer-Fix, Handbuch-Screenshots; DDEV-Access-Matrix inkl. Modus-Wechsel grün.
- Store-Kandidat: `dist/flzurlaub-store-0.8.0.tar.gz` (Gate grün); signiert `dist/flzurlaub-store-v0.8.0-signed.tar.gz`, SHA-256 `616b318a0ea5e8a9749a05d1457544a073275480ffa77e2828742ae16e2c0040`; signature.json 117 Hashes; `occ integrity:check-app` Exit 0 + manuell sha512 117/117.
- GitHub-Release v0.8.0 (Commit 9a51563): https://github.com/Filzmann/nextcloud-flzurlaub/releases/download/v0.8.0/flzurlaub-store-v0.8.0-signed.tar.gz (HTTP 200 verifiziert).
- Store-Upload: POST /api/v1/apps/releases (JSON) → HTTP 201 am 2026-12-03; Store-Seite apps/flzurlaub listet 0.8.0.

## 10. Patch-Release 0.8.2 (2026-12-04) — Standalone-Drehung
- Version 0.8.2 in `appinfo/info.xml`, CHANGELOG ergaenzt; Commit f152c0e auf Branch `feat/store-auftritt` (gepusht).
- Inhalt: Ohne `flz_organization` (Provider-Status MISSING/DISABLED) sehen alle eingeloggten Konten alle Urlaubszeitraeume (Team "Alle") und verwalten eigene Antraege; Genehmigung bleibt ohne Hierarchie gesperrt (403); fehlerhafter Provider bleibt fail-closed. Einschraenkung ueber Nextcloud-App-Gruppen. Red-Green nachgewiesen; Clean-Instanz verifiziert (30 Personen, eigener Antrag 200, fremder 403, Genehmigung 403). Store-Text de/en nennt das Standalone-Verhalten.
- Store-Kandidat: `dist/flzurlaub-store-0.8.2.tar.gz` (Gate gruen, Commit f152c0e), SHA-256 `7216a14330fef75bfe028213218f3ec528bfecdea740b979c5569dd8e5417e28`; Evidence `dist/flzurlaub-store-0.8.2.evidence.json`.
- Signierung auf Clean-Instanz (nc-compat-reserved, NC 35.0.3.2): `occ integrity:sign-app` (Zertifikat CN=flzurlaub); signiertes Paket `dist/flzurlaub-store-v0.8.2-signed.tar.gz`, SHA-256 `1e542f01423f618afd0e801e21b9efb875a19e60cfee2712fc45c2b0c8c7dd97`; signature.json 118 Hashes, manuell sha512 118/118 verifiziert, `occ integrity:check-app` Exit 0. Private Key lag nur in /tmp der Instanz und wurde entfernt.
- Release-Signatur (base64 sha512, gegen flzurlaub.crt verifiziert: "Verified OK"): /tmp/sig-flzurlaub-v0.8.2.txt
- GitHub-Release v0.8.2 (Commit f152c0e): https://github.com/Filzmann/nextcloud-flzurlaub/releases/download/v0.8.2/flzurlaub-store-v0.8.2-signed.tar.gz (HTTP 200 verifiziert).
- Store-Upload: POST /api/v1/apps/releases (JSON download+signature, Account-API-Token) -> HTTP 201 am 2026-12-04; Store-Seite apps/flzurlaub listet 0.8.2.
