# Manuelles Abnahmeformular – Filzmann Urlaubsplanung

Dieses Formular dokumentiert die fachliche, visuelle und sicherheitsbezogene
Abnahme von Filzmann Urlaubsplanung auf einem realitätsnahen Staging-System. Pro Prüffall
wird genau ein Ergebnis markiert und unter „Warum/Beleg/Abweichung“ knapp
festgehalten, was beobachtet wurde.

Keine personenbezogenen Echtdaten, Gesundheits- oder Urlaubsdetails,
Zugangsdaten oder internen Kennungen eintragen. Ausschließlich neutrale
Testkonten, synthetische Urlaubszeiträume und datensparsame Notizen verwenden.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum und Uhrzeit | |
| Prüfer*in | |
| Umgebung und URL | |
| Filzmann-Urlaubsplanung-Version | |
| Nextcloud-Version | |
| Browser und Version | |
| Fenstergröße / Zoom | |
| Neutrale Testkonten, Rollen, Bereiche und Teams | |
| Aktive optionale Apps | |
| Kalenderregion und fachliche Zeitzone | |

Ergebniskennzeichnung: `[ ] erfolgreich` / `[ ] nicht erfolgreich` /
`[ ] nicht geprüft`. Bei „nicht erfolgreich“ oder „nicht geprüft“ ist eine
Begründung verpflichtend.

## Dokumentierter Integrationsnachweis

Die Urlaubsberechtigung wurde mit dem echten öffentlichen
`flz_organization`-Provider geprüft. Der Test war zunächst rot, weil eine
positive Providerentscheidung auch indirekte Führung erlaubte. Nach der
Korrektur ist direkte Führung im selben Bereich erlaubt; indirekte und
bereichsfremde Führung werden verweigert. Die ursprüngliche zeitliche
Reihenfolge der früheren Organisationsintegration ist nicht belegt. Die
getrennten Tests für Selbstgenehmigung und Peerrechte bleiben bestehen.
Providerfehler führen zu einem verweigerten, nicht verfügbaren Zustand und
verwerfen zwischengespeicherte Rechte; ein lokaler Ersatzpfad erteilt keine
Freigabe.


## A. Einstieg, Ansichten und Jahresmatrix

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| A1 | Standalone-Einstieg | Filzmann Urlaubsplanung ohne aktive OrgSuite öffnen. | Ein eigener Nextcloud-Einstieg ist vorhanden und die Urlaubsplanung wird ohne Filzmann Kalender geladen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | Suite-Einstieg | Mit aktiver OrgSuite über den FLZ-Einstieg öffnen und zwischen aktivierten FLZ-Apps wechseln. | Es gibt keinen doppelten Haupteinstieg; Filzmann Urlaubsplanung ist im gemeinsamen Menü korrekt markiert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | Jahr und Ansicht | Zwischen zwei Jahren, einem Assistenzteam und mehreren Organisationsansichten wechseln. | Überschrift, Personen, Tage und Urlaube gehören stets zur gewählten Ansicht und zum gewählten Jahr. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | Bereichsübergreifende Leitung | Eine neutrale Leitung mit zwei Bürobereichen in beiden Ansichten prüfen. | Die Person erscheint in jeder passenden Ansicht, ohne die Büros zusammenzufassen oder innerhalb einer Ansicht doppelt aufzutreten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Ergänzte Ansichten und Reihenfolge | Pflege, Fahrzeugverwaltung und Empfang öffnen. | Stv. PDL steht vor Büroorganisation Pflege und PFK; Fahrzeugverwaltung und Empfang besitzen getrennte globale Ansichten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | Tastatur, Fokus und Scrollen | Team-/Jahresauswahl, Antrag, Matrixaktionen und große Jahresmatrix nur mit Tastatur bedienen. | Alle Funktionen sind erreichbar, Fokus ist sichtbar, und die Matrix bleibt horizontal sowie vertikal innerhalb der App scrollbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## B. Eigene Urlaubszeiträume

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| B1 | Geplanter eigener Urlaub | Als normales Testkonto einen mehrtägigen Zeitraum mit neutraler Notiz anlegen und neu laden. | Der inklusive Datumsbereich bleibt als eigener geplanter Urlaub erhalten und erscheint als `U?`. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B2 | Angrenzende Zeiträume | Einen zweiten Zeitraum direkt am Tag vor oder nach B1 anlegen. | Angrenzende Zeiträume sind zulässig und bleiben getrennte Datensätze. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B3 | Überlappung | Einen teilweise und einen vollständig überlappenden Zeitraum für dieselbe Person versuchen. | Beide Versuche werden verständlich abgewiesen; der bestehende Urlaub bleibt unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B4 | Änderung ohne Selbstkollision | Einen bestehenden eigenen Zeitraum verschieben, ohne einen anderen Zeitraum zu berühren. | Die Änderung gelingt; der bearbeitete Datensatz kollidiert nicht fälschlich mit sich selbst. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B5 | Löschung | Einen entbehrlichen eigenen geplanten Testurlaub löschen. | Nur dieser Zeitraum verschwindet; andere Urlaube bleiben erhalten. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B6 | Fremde Person aus Requestdaten | Als normales Konto versuchen, über direkten API-Aufruf einen Urlaub für eine andere UID anzulegen oder zu ändern. | Der Server verweigert die Aktion; die Zielperson wird nicht aus unberechtigten Requestdaten übernommen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## C. Genehmigung, Sichtbarkeit und Hierarchie

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| C1 | Vorgesetztenhierarchie | Mit neutralen Leitungs- und unterstellten Konten einen geplanten Urlaub genehmigen; die Gegenrichtung versuchen. | Die Leitung darf im vorgesehenen Scope genehmigen; Untergebene dürfen übergeordnete Personen nicht genehmigen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C2 | Bereichsgrenze | Als BL oder StvBL Urlaube von BO/EB im eigenen und in einem fremden Bereich genehmigen. | Nur der passende Bürobereich ist erlaubt; PFK wird durch diese Bürohierarchie nicht freigegeben. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C3 | Peer-Freigabe | Administrative Peer-Freigabe für eine geeignete Fachgruppe aus- und einschalten und direkte Kolleg*innen vergleichen. | Ohne Freigabe wird verweigert; mit Freigabe gilt sie nur in der definierten Fachgruppe und bei BO/EB im gemeinsamen Bereich. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C4 | Keine Selbstgenehmigung | Den eigenen geplanten Urlaub als normales beziehungsweise leitendes Konto genehmigen; anschließend als Nextcloud-Admin mit aktiver app-lokaler Freigabe prüfen. | Selbstgenehmigung bleibt außer für aktuell freigegebene Nextcloud-Admins gesperrt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C5 | Lesescope | Ansichten mit eigener Mitgliedschaft, gemeinsamen Assistenzteams, unterstellten und fachlich fremden Personen über UI und direkten Request aufrufen. | Nur der erlaubte Personen- und Ansichtsausschnitt wird geliefert; fremde Ansichten bleiben serverseitig gesperrt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C6 | Urlaubsnotiz | Eine neutrale Notiz als berechtigte und als unberechtigte Person prüfen sowie einen Consumer öffnen. | Die Notiz bleibt ausschließlich im erlaubten Filzmann-Urlaubsplanung-Kontext und wird nicht an Consumer-Apps übertragen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## D. Ferien, Feiertage und zugängliche Darstellung

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| D1 | Ferienbänder | Ein Jahr mit mehreren Schulferienzeiträumen anzeigen. | Jeder zusammenhängende Zeitraum besitzt ein flaches, fixiertes Namensband; Tagesspalten werden nicht verbreitert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D2 | Lange Bezeichnung | Einen langen Feriennamen in schmalem Fenster prüfen. | Der sichtbare Text wird nötigenfalls gekürzt; Tooltip und zugängliche Beschriftung enthalten den vollständigen Namen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D3 | Wochenenden und Feiertage | Samstag, Sonntag und einen gesetzlichen Feiertag vergleichen. | Samstag und Sonntag sind unterschiedlich markiert; ein Feiertag kennzeichnet die vollständige Spalte wie ein Sonntag und bleibt textlich benannt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D4 | Heiligabend und Silvester | Beide Jahresendtage in der Matrix prüfen. | Sie sind unabhängig von gesetzlichen Feiertagen als eigene Jahresendtage optisch und textlich unterscheidbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D5 | Urlaub bleibt erkennbar | Geplanten und genehmigten Urlaub auf Wochenend-, Ferien- und Feiertagsspalten anzeigen. | Urlaubsstatus bleibt erkennbar und wird nicht ausschließlich über Farbe vermittelt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D6 | Veralteter Kalenderstand | Mit vorhandenem Cache einen Providerausfall in einer isolierten Testumgebung simulieren. | Der letzte gültige Stand bleibt sichtbar und wird als veraltet erklärt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D7 | Noch kein Kalenderstand | Einen nicht gecachten Jahresstand bei simuliertem Providerausfall öffnen. | Die Nichtverfügbarkeit wird verständlich gemeldet und nicht als gültiger leerer Kalender dargestellt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## E. Filzmann-Kalender-Integration und Standalone-Betrieb

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| E1 | Geplanter Urlaub im Kalender | Mit aktiver Integration einen geplanten Urlaub in Filzmann Kalender anzeigen und dort am selben Tag einen Eintrag anlegen. | `U?` erscheint read-only und blockiert die Kalenderaktion nicht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E2 | Genehmigter Urlaub im Kalender | Einen konfliktfreien Testurlaub genehmigen und Dienste, Termine, Standarddienste sowie Meetingverfügbarkeit prüfen. | `U` erscheint read-only und blockiert die vereinbarten Kalenderwege. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E3 | Konflikt bei Genehmigung | Einen geplanten Urlaub über einen bestehenden synthetischen Dienst oder Termin genehmigen. | Die Genehmigung wird mit read-only Konfliktliste abgelehnt; es wird weder Urlaub noch Kalendereintrag automatisch gelöscht. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E4 | Standalone ohne Kalender | Filzmann Kalender deaktivieren und Anlegen, Ändern, Genehmigen sowie Löschen mit konfliktfreiem Testfall wiederholen. | Urlaubsplanung bleibt nutzbar; die fehlende automatische Konfliktprüfung wird sichtbar erklärt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E5 | Fehlerisolation | Einen optionalen Konfliktprovider gezielt fehlschlagen lassen. | Der Fehler erweitert keine Rechte und erzeugt keine stillschweigende Genehmigung oder Datenlöschung. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| E6 | Demo-Pack-Schutz | Demo-Pack ohne Bestätigung versuchen und anschließend nur in einer vorgesehenen Testumgebung bestätigen. | Ohne Bestätigung bleibt die Aktion gesperrt; ausschließlich synthetische lokale Konten und Urlaube werden verwendet. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## F. DPO-gesteuerte Adminfreigabe

Diese Runtime-Abnahme verwendet ausschließlich neutrale Testkonten. Sie bleibt
offen, bis eine ausdrücklich freigegebene DDEV- oder Staging-Umgebung verfügbar
ist.

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| F1 | DPO ohne native Adminrolle | Mit einem Mitglied von `Datenschutzbeauftragte` ohne Adminrolle Filzmann Urlaubsplanung öffnen, Historie laden und einem aktiven nativen Testadmin für eine Stunde Zugriff erteilen. | Steuerung und Historie sind erreichbar; die Freigabe wird genau einmal protokolliert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F2 | Nativer Admin ohne DPO-Rolle | Als nativer Testadmin ohne DPO-Rolle Filzmann Urlaubsplanung ohne aktive Freigabe öffnen und die Freigabe-API direkt lesen sowie schreibend aufrufen. | Sichere Hinweismeldung ohne Direktlink; Historie und Mutation werden verweigert und bleiben unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F3 | Gewöhnliches Konto und ungültige Ziele | Als gewöhnliches Konto direkte API-Aufrufe versuchen; als DPO ein Nichtadmin-Ziel und eine Dauer über 24 Stunden senden. | Keine Steuerung oder Historie wird offengelegt; alle Aufrufe werden ohne Mutation verweigert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F4 | CSRF, Ablauf, Widerruf und Rollenverlust | Schreibenden Request ohne CSRF senden, eine aktive Freigabe widerrufen, Ablauf abwarten beziehungsweise kontrolliert simulieren und Ziel-Adminstatus sowie DPO-Rolle jeweils entziehen. | Fehlendes CSRF mutiert nicht; Widerruf, Ablauf und Verlust des Ziel-Adminstatus beenden den fachlichen Zugriff; ohne DPO-Rolle sind Steuerung und Historie nicht mehr erreichbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| F5 | Tastaturbedienung und Fokus | Steuerung, Dauer, Bestätigung, Absenden, Historie und Widerruf nur per Tastatur bedienen; Fehlermeldung auslösen. | Alle Funktionen sind erreichbar, Fokus sichtbar, Status verständlich und Fehler werden als Alert ausgegeben. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |


## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): freigegebene Tags: store-1, v0.7.0; Entwicklungsreferenzstand `921e3c7` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `27cddbf`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200; Menüpunkt „Urlaub“ aktiv, App-Root sichtbar, Bezeichnung korrekt. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | Abschnitt A: Einstieg, Ansichten und Jahresmatrix | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | Abschnitt B: Eigene Urlaubszeiträume | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | Abschnitt C: Genehmigung, Sichtbarkeit und Hierarchie | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | Abschnitt D: Ferien, Feiertage und zugängliche Darstellung | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R5 | Abschnitt E: Filzmann-Kalender-Integration und Standalone-Betrieb | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R6 | Abschnitt F: DPO-gesteuerte Adminfreigabe | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Anzahl erfolgreich | |
| Anzahl nicht erfolgreich | |
| Anzahl nicht geprüft | |
| Kritische Abweichungen / Ticketreferenzen | |
| Erneute Prüfung erforderlich bis | |
| Gesamtentscheidung | [ ] abgenommen [ ] mit Auflagen abgenommen [ ] nicht abgenommen |
| Begründung der Gesamtentscheidung | |
| Name / Datum | |

## Staging-Pass 2026-12-08 (DDEV nextcloud-dev, NC 35.0.3.2, nach `occ upgrade`)

- http-smoke OK (admin); access-matrix-ddev-smoke OK (inkl. access-http OK je Smoke-User pdl/eb); migration-schema-ddev-smoke OK. Version 0.8.3 nach Upgrade in DDEV aktiv.

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get flzurlaub enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/flzurlaub/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- `tests/http-smoke.sh` (flz-demo-eb-west und brwcheck): OK. `tests/access-http-smoke.sh` (flz-demo-eb-west): OK. `tests/migration-schema-ddev-smoke.sh`: OK (aus früherem Lauf; needsDbUpgrade false).


Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh flzurlaub
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
