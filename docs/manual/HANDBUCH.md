# Filzmann Urlaubsplanung

Urlaubsplanung für alle Filzmann-Fachgruppen.

## Für Anwenderinnen und Anwender

Sie öffnen die App über das App-Menü oben in Nextcloud. Urlaubsverwaltung für alle Filzmann-Fachgruppen: ganztägige Urlaubszeiträume planen, genehmigen und in der Jahresmatrix mit Ferien und Feiertagen übersichtlich darstellen; genehmigte Urlaube werden anderen lokalen Apps read-only bereitgestellt. Offene App von Filzmann Software – mehr unter https://simonbeyer.de/filzmann/

**Souveräne On-Prem-Urlaubsverwaltung:** Filzmann Urlaubsplanung läuft
DSGVO-konform auf Ihrem eigenen Nextcloud-Server. Urlaubsdaten verlassen die
eigene Instanz nicht, ein AVV mit US-Cloud-Anbietern ist nicht nötig —
 die souveräne Alternative zu Cloud-Urlaubstools.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

Die Hauptansicht zeigt die Jahresmatrix eines Teams: eine Zeile pro Person,
eine Spalte pro Tag, dazu Bänder für Schulferien und gesetzliche Feiertage.
Genehmigter Urlaub ist als grüne `U`-Zeile sichtbar, geplanter Urlaub als
gelbe `U?`-Markierung.

Die wichtigsten Bedienschritte im Überblick:

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

Oben wählen Sie `Team` und `Jahr` aus. Darunter tragen Sie eigenen Urlaub mit
`Von`, `Bis`, optionaler `Notiz` und dem Button `Eintragen` ein.

**Datenexport (Art. 20 DSGVO / EU Data Act):** Über `GET /api/export/json`
oder `GET /api/export/csv` laden Sie alle Ihre eigenen Urlaube als
maschinenlesbare Datei herunter (JSON bzw. CSV mit den Spalten `id`,
`employee_uid`, `start_date`, `end_date`, `status`, `note`). Der Export
enthält ausschließlich Ihre eigenen Einträge; die Prüfung erfolgt serverseitig
an der angemeldeten Sitzung.

## Für Administratorinnen und Administratoren

Die App wird in der App-Verwaltung von Nextcloud aktiviert und im eigenen
Admin-Bereich der App eingerichtet und konfiguriert. Dort stellen Sie unter
anderem im Panel `Teamsichtbarkeit` ein, welche Teams die einzelnen Personen
sehen dürfen; Schreib- und Genehmigungsrechte ändern sich dadurch nicht.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
