# Filzmann Urlaubsplanung

Die Urlaubsplanung verwaltet Urlaubsanträge für Assistenzteams und organisatorische
FLZ-Fachgruppen: geplant (Hinweis) und genehmigt (blockierende Abwesenheit). Andere
Apps empfangen diese Information über öffentliche V1-Verträge.

## Für Anwenderinnen und Anwender

### Urlaubsmatrix (Hauptansicht)

Die Jahresmatrix zeigt alle Teammitglieder mit ihren Urlaubszeiträumen: geplante
Urlaube als `U?` (Hinweis), genehmigte als `U` (blockierend). Schulferien und
gesetzliche Feiertage der organisationsweiten Region erscheinen als getrennte
read-only Ebenen darüber. Samstage/Sonntage sind grau unterlegt, Feiertage ganze
Spalten.

![Hauptansicht (Urlaubsmatrix) mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Eigenen Urlaub eintragen (Bedienung)

Im eigenen Formular tragen Sie Zeitraum und Notiz ein und reichen den Antrag ein
(geplant). Genehmigte und geplante Urlaube erscheinen in der Matrix und als eigene
Chips. Notizen verlassen die Urlaubsplanung nicht — an andere Apps werden nur die
betroffenen Konto-UIDs im Zeitraum gemeldet (V1-Discovery von flz_organization).

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Genehmigung und Berechtigungen

EB-Rollen genehmigen oder lehnen Anträge ab; die Statusübergänge sind serverseitig
geprüft. Die App ist Provider der Absenz-Events für `flz_organization`.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flzurlaub:demo:seed` / `occ flzurlaub:demo:cleanup`; zentral (de-)aktivierbar
über `flz_organization`.

### Querverträge zu anderen Apps

- **flzcalendar** und **flzplaner** konsumieren die Absenz-Informationen: genehmigter
  Urlaub blockiert Kalender- und Diensteinsätze, geplanter nur als Hinweis. Deshalb
  ist es ratsam, beim Kalender auch den Urlaubsplaner zu haben — und umgekehrt.
- **flz_organization** liefert Feiertage/Ferien und die Zeitzone (V1) und empfängt
  die Absenz-Meldungen; **flz_data_protection** bündelt Auskunft/Retention.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `ProductFamilyCapability` (Version 1.0), Produktfamilie `flz`.
- Provider-Rolle der flz_organization-Absence-Events (`AbsenceQueryEvent` etc., V1);
  begrenzte V1-Discovery: nur betroffene Konto-UIDs im Zeitraum, keine Notizen.
- Demo-Content-Vertrag DC-01: `flzurlaub:demo:seed` / `:demo:cleanup`.
- Handshake/fail-closed/additiv siehe `docs/contracts/public-v1-registry.md` (Parent).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
