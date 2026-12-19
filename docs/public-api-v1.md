# Public API V1 (Provider-Rolle)

Provider app ID: `flzurlaub`  
Contract version: `1.0`

`flzurlaub` besitzt keinen eigenen öffentlichen Namespace; die app ist
**Provider** (Listener) an fremden, versionierten Event-Verträgen und stellt
keine eigenen öffentlichen Services für andere Apps bereit. Direkte Fremdtabellen-,
Controller-, Asset- oder private AppConfig-Zugriffe anderer Apps auf
`flzurlaub` sind verboten.

## Event-Verträge (Anbieter über flz_organization V1)

Vor der Registrierung prüft `flzurlaub` per `class_exists(...)`, ob die
Event-Klasse des Anbieters installiert ist, und registriert seinen Listener
nur dann (`Application::registerEventListener`):

- `OCA\FlzOrganization\PublicApi\V1\AbsenceEmployeeDiscoveryEvent` —
  liefert nur Konten mit geplanten oder genehmigten Urlauben im angefragten
  halboffenen Zeitraum.
- `OCA\FlzOrganization\PublicApi\V1\AbsenceQueryEvent` — liefert
  `AbsenceInterval`-Objekte; Urlaubsnotizen bleiben ausgeschlossen.

Ohne installierte Anbieter-App bleiben die Listener unregistriert; das Fehlen
eines Consumers ist ein gültiger Standalone-Zustand. Die Verträge inklusive
Handshake und fail-closed-Semantik sind in
`flz_organization/docs/public-api-v1.md` dokumentiert.

## Privacy- und Berechtigungs-Provider (Registrierung per Event)

`flzurlaub` registriert lazy über die öffentlichen V1-Events:

- `OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent`
  (`VacationPrivacyProviderListener`) — subjectgebundener PersonalDataProvider.
- `OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent`
  — Processing-Metadata aus `resources/privacy-processing.json`, validiert
  gegen `docs/contracts/privacy-processing-metadata.schema.json`.
- `OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent` —
  reiner Retention-Dry-Run.
- `OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent`
  (`VacationPermissionProviderListener`) — Detailrechte der App.

Die Provider-Verträge sind in `docs/privacy-provider-guide.md` (Parent) und
`flz_permission_matrix/docs/permission-provider-v1.md` dokumentiert. Ein
fehlender oder inkompatibler Consumer (Datenschutz-Center bzw.
Berechtigungsmatrix) bleibt sichtbar `missing`/`UNSUPPORTED`; flzurlaub
bleibt funktionsfähig.

## Kompatibilität

V1-Änderungen sind additiv. Fehlende oder inkompatible Provider auf
Consumer-Seite sind kontrolliert `unavailable`, nie fatal und nie durch
Heuristik oder Fallback kaschiert.
