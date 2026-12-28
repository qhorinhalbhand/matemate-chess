# Datenverwaltung in 1.1.0

## Datenumfang 1.1.0

Die lokale Sicherung umfasst auch Spielberechtigungen, Perioden, Gegnerstammdaten, Farbwerte, Aufstellungen und ältere Terminentscheidungen. Die Kartei und Mannschaftsplanung gehören nicht in öffentliche Spielerexporte. Der Spielertransfer ersetzt keine Rücksicherung und eine Komponentensicherung ersetzt keine Joomla-Konten oder Systemdateien.

## Saisonplanung

Die vorhandene Vollsicherung erfasst die saisonbezogenen Einträge, Spielerzuordnungen, Spieltage und Kalenderprojektionen einschließlich der zurückgestellten Ligadaten. Bei der Wiederherstellung zusätzlich Spielzeiten, Kalender-UIDs, Verfügbarkeiten, Kontoverknüpfungen und individuelle Rechteausnahmen vergleichen. Private Anreiseinformationen gehören nicht in öffentliche Abonnements. Die neuen Felder verwenden bestehende JSON-Datenstrukturen. Die Mitgliederdaten bleiben getrennt.

## Vollsicherung

Die [Mitgliederakten samt Änderungsprotokoll](mitgliederdaten117.md) und die zusätzlichen Kalenderfelder gehören zur Vollsicherung. Auch bei ausgeschalteter Kartei die Sicherung vertraulich und zugriffsgeschützt außerhalb des Webverzeichnisses aufbewahren. Wiederherstellung auf getrenntem System prüfen, insbesondere Nummern, Zeiträume, Berechtigungen und inzwischen gelöschte Angaben. Spielertransfer und Sportexporte enthalten keine privaten Akten. Für ausgewählte Mitgliederdaten den gesonderten bestätigten CSV-Export mit P15 und den jeweiligen Leserechten verwenden. Die CSV ersetzt keine Sicherung.

## Sicherungsinventar

Die Installation erweitert die TEXT-Spalte opening_plan der Turniertabelle auf LONGTEXT, wenn sie noch den alten Typ hat. Vorhandene Texte, manuelle RC5-Pläne und Chess960-JSON bleiben bestehen. Die Komponentensicherung erfasst den ganzen Turnierplan einschließlich eingefrorener Varianten, Herkunft, Zuordnungen, Zuggrenzen, FEN und Freigaben. Der historische Austausch beschränkt die Auslosungsdaten auf bereits freigegebene Zuordnungen und deren verwendete Stellungen. Bei alten Textplänen bleibt die gespielte Vorgabe in opening_text. Der mitgelieferte ECO-Bestand wird als Teil des Installationspakets wiederhergestellt.

Keine neuen Kalendertabellen. Die vorhandenen JSON-Daten speichern Farben, Kurztitel, lokale Abschnitte über Mitternacht und Serieninformationen. Die Einstellungssicherung umfasst date_format und calendar_timezone. Nach Wiederherstellung Kategorien, IDs und ICS-UIDs prüfen. Bestehende Regeln zur Versions- und Schlüsselbindung von Sicherungen gelten weiter. Für ein Downgrade Dateien und Datenbank gemeinsam aus der Sicherung vor dem Update wiederherstellen.

Vor dem ersten Update von 1.0.7 extern alle Joomla-Dateien einschließlich Konfiguration, Medien und Datenbank sichern und die Rücksicherung auf einer isolierten Installation prüfen. 1.0.7 besitzt noch keine eingebauten Sicherungspunkte. Die lokalen Kopien liegen in derselben Datenbank wie die Originale. Bei Datenbankverlust helfen nur getrennt aufbewahrte Kopien.

## Lokale Rücksicherung

1. Im Backend unter Datenverwaltung eine Datenbanksicherung erstellen, öffnen, prüfen und vertraulich herunterladen. Unverschlüsselte Archive enthalten Geburtstage und interne Texte. Zugriff und Aufbewahrung entsprechend beschränken.
2. Zur Wiederherstellung Versionsgleichheit, Joomla-Secret, Tabellenpräfix und verfügbaren Speicher prüfen. Eine heruntergeladene lokale Sicherung kann bei freiem Platz hochgeladen werden. Die Vorschau zeigt Anzahlen je Tabelle. Vor der Bestätigung unveröffentlichte Inhalte und seit der Sicherung erteilte oder entzogene Freigaben berücksichtigen. Alte sportliche Daten einschließlich Veröffentlichungszuständen und Profilfreigaben ersetzen die aktuellen Daten.
3. Innerhalb von zehn Minuten auf demselben Konto bestätigen. Paket und aktueller Bestand müssen zur Vorschau passen. Die Anwendung erstellt einen geprüften Sicherungspunkt, sperrt konkurrierende Komponentenschreibvorgänge und ersetzt die Tabellen in einer InnoDB-Transaktion ohne DDL. Eigentümer bleiben für dieselbe UUID lokal, sonst wird 0 gesetzt. Joomla-Konten, Gruppen und ACL bleiben lokal. Wechselt eine durch Objektlisten zugewiesene ID ihre UUID oder entfällt die Zuordnung, wird die Rücksicherung abgewiesen. Zuordnungen zunächst administrativ prüfen. Bei Abbruch zuerst den Bestand und das Protokoll prüfen, anschließend gegebenenfalls die letzte lokale Kopie verwenden.
4. Zugriff mit getrennten Konten, Mitgliedersicht, öffentliche Tabellen, Geburtstags- und Namensschutz sowie laufende Turniere kontrollieren. Nur die Komponentenadministration kann zusätzlich die freigegebenen Komponenteneinstellungen samt Vereins- und Beamerlogo übernehmen. Die Bilder werden anhand des Inhalts unter einem neuen Dateinamen in images abgelegt. Das Dateisystem muss harte Links unterstützen. Bei einem Abbruch bleiben bisherige Verweise gültig. Nicht referenzierte Bildkopien können zurückbleiben. Bei einem erneuten Versuch werden sie geprüft und wiederverwendet.

Die Automatik ist anfangs ausgeschaltet. M08 erlaubt die Auswahl der Auslöser vor künftigen Updates, Notfalllöschungen und Vereinsimporten sowie nach bestätigter Runde oder Turnierabschluss. Fehler nach abgeschlossenem Spielvorgang lösen eine Warnung aus. Ein erforderlicher Sicherungspunkt vor einer Übernahme muss gelingen. M09 begrenzt die Anzahl auf zwei bis zehn ab der nächsten Sicherung. Es gibt keine Joomla-Zeitplanungsaufgabe. Temporäre ZIPs brauchen freien Platz im PHP-Temp-Verzeichnis. Paket und unkomprimierte Daten dürfen jeweils höchstens 12 MiB groß sein. PHP-Upload, Arbeitsspeicher, Datenbankpaketgröße und Ausführungszeit können engere Grenzen setzen.

## Offenes Format 1

Genau zwei Dateien im ZIP, beide JSON in UTF-8. `manifest.json` enthält in fester Reihenfolge `format`, `component`, `kind`, `bytes`, `sha256`, `local`. Größe und SHA-256 beziehen sich auf die exakten Bytes von `rows.json`. Nur bei `snapshot` enthält `local` einen lokalen HMAC für die exakte Komponentenversion und den Datenbestand. Ein Quell- und Zielsystem mit identischem Secret und Tabellenpräfix teilen denselben Vertrauensbereich. Kopien der Joomla-Konfiguration entsprechend schützen. Bei `players`, `tournaments` und `series` ist `local` null. Eine Prüfsumme allein bestätigt die Herkunft eines Transfers nicht. Nur bekannte Quellen verwenden.

`rows.json` ist ein Objekt aus Tabellensuffixen und Zeilenlisten. Die verbindliche Reihenfolge liefert `Archive::TABLES` bzw. `HistoryTransfer::TABLES`. Die Tests `tests/archive-inventory.php` und `tests/archive.php` vergleichen die Installationsdatei mit dem Inventar und prüfen den ZIP-Rahmen. `tests/archive-restore.php` provoziert in einem SQLite-Testadapter einen Schreibabbruch. Die separate MySQL-Probe ist in `tests/integration/joomla-venues.php` eingebunden.

| Bestand | Beziehungen und Grenzen |
| --- | --- |
| players, catalog_links, external_history | Spieler-ID, Katalogquelle und externe ID. Katalogdateien und Suchindizes catalog, catalog_status und catalog_clubs bleiben lokal erneuerbar. |
| tournaments, tournament_players, rounds | Turnier, Spieler und Runde. JSON und Text für Startreihenfolgen, KO-Plan und Regeln, Ranglistenprotokolle, Adresskopie, Eröffnungsplan, Preisvergabe, Spieltage, Offizielle, Setzwerte, Punktkorrekturen, Paarungsprotokoll und Auslosungsstand bleiben in ihrem ursprünglichen ID-Raum. |
| teams, matches, byes, individual_byes, single_games | Spieler, Teams, Turnier, Runde, Gewinner. Team-Signaturen, Brettstände, Revisionen, Prognosen und KO-Metadaten gehören zum selben Bestand. |
| series, series_events, series_archive | Zuordnung von Serien zu Turnieren und Archivstatus. |
| ratings, rating_starts, rating_history, model_history, predictions | Spieler, Reservierung, Turnier und Partie. Zustände vor und nach Wertung, Parameter, Prognosedetails und Zeitstempel bleiben erhalten. |
| venues, openings, ranking_templates, migrations | Verzeichnis mit internen Notizen, Eröffnungen, Vorlagen und Migrationsmarken. |
| history_imports | Separate schreibgeschützte Dokumente mit lokaler Dokument-ID und ursprünglichen IDs innerhalb des Dokuments. |
| archives, archive_log, archive_policy, maintenance_log | Lokale Kopien, Automatik und Protokolle bleiben außerhalb der Rücksicherung. Keine rekursiven Sicherungen. |
| Joomla | Das Feld settings enthält die Konfiguration für Altersklassen, Branding und Wertungsmodelle sowie beide lokalen Logos. Andere Medien, ACL, Gruppen, Konten und Zugangsdaten sind ausgeschlossen. |

## Eingeschränkte Übertragung

Spieler über Suche und Kontrollkästchen auswählen oder Gesamtbestand wählen. Importvorschau prüfen und dieselbe Datei erneut auswählen. Neue Spieler erhalten lokale IDs, sind inaktiv und öffentlich verborgen. UUID, DSB und FIDE dürfen nicht widersprechen. Bei Konflikten den Vorgang abbrechen und die Zuordnung an der Quelle oder lokal klären. Keine automatische Zusammenführung oder Überschreibung. Der eingeschränkte Export enthält Stammdaten und externe Ratings, keine internen Ratingverläufe.

Turnier oder Serie anhand des Namens auswählen. Die historische Übernahme legt ein schreibgeschütztes Dokument mit eigenem ID-Raum an, das unter Datenverwaltung tabellenweise als JSON lesbar ist. Keine Freigabe im Frontend, keine Übernahme in laufende Wettkämpfe, keine neue Partie, Prognose oder Ratingbuchung. Wiederholung desselben Dokuments erzeugt keine zweite Kopie. Geänderte Fassungen derselben Dokument-UUID werden abgewiesen. Vollständige fachliche Prüfung sämtlicher eingebetteter Referenzen, Zuordnung in bearbeitbare lokale Objekte, Konflikteditor, feldweise Vorschau, wertungswirksamer Import und administrative Neuzuordnung der Rechte stehen noch aus.

## RC2-Inventar

Die lokale Sicherung umfasst auch Kategorien, Kalendereinträge mit Abschnitten und Links, Eröffnungen sowie Wertungs- und Turniervorlagen. Übernahme lokaler Rechte erfordert eine getrennte Bestätigung und passende Identitäten. Modulparameter setzen passende vorhandene Joomla-Instanzen voraus. Joomla-Menüs, Benutzer, Gruppen, Sprachpakete und Dateisystem extern sichern. Spielertransfers und historische Turnier- und Serienarchive übernehmen keine globale Kalenderverwaltung, Rollen oder Modulplatzierungen. Sie dürfen keine fremden Konten, Veröffentlichungseinstellungen oder Zugriffsrechte einrichten.

Unter Automatisierung Auslöser, Aufbewahrung und Intervall wählen. Für zeitgesteuerte Kopien den Server stündlich im Joomla-Hauptverzeichnis `php administrator/components/com_matemate/src/Shared/scheduled.php` ausführen lassen. Das Speichern richtet keinen Serverdienst ein. RC1-Kopien bleiben versionsgebunden.

## RC3 · Lokale Mannschaftsdaten

Das Update ergänzt die InnoDB-Tabelle club_records mit stabiler UUID, Typ, Revision und versionierten Inhalten. Die Zuordnungen zu Spielern, Mannschaften, Saison und Kalender verwenden lokale Schlüssel. Das signierte lokale Vollarchiv sichert diese Datensätze zusammen mit den anderen Fachtabellen. Bei der Wiederherstellung Rechte nur bewusst auswählen. Referenzen aus bestehenden Aufträgen dürfen nicht auf fremde Identitäten umgebogen werden. Frühere Sicherungen behalten ihren Versionsstand. Keine Rückkehr auf RC2 durch Einlesen eines alten Archivs in RC3. Joomla-Dateien und vollständige Datenbank extern sichern und immer als zusammengehöriges Paar wiederherstellen.

Spielerexporte und historische Turnier- bzw. Serienarchive enthalten keine privaten Aufstellungen, Anfragen, Kontaktfreigaben, Rollen oder Einsatzkontingente. Sie dienen dem Austausch von Spielerstammdaten bzw. isolierten historischen Ergebnissen. Eine Übernahme von Mannschaftsaufträgen anhand lokaler Nummern wäre unsicher. Für diese Daten ausschließlich die lokale Gesamtsicherung verwenden.

[RC4 · Datenmodell und Übertragung](praxis-114.md) · [Vereinsabnahme](abnahme-114.md)

## RC5 · Sicherungs- und Transferinventar

Keine Schemaänderung. Bei Chess960 speichert das bestehende JSON-Feld `tournaments.opening_plan` zusätzlich publication, unique und exclude518. Fehlende Freigabepolitik bleibt manuell. D13 und D14 erweitern die Rechteauswertung. Gaststatus und Verknüpfungen verwenden die bestehenden Spieler- und Katalogtabellen.

| Daten | Lokales Archiv und Rücksicherung | Portabler Austausch |
|---|---|---|
| players, catalog_links, external_history | Spieler mit lokaler Identität und Historie, Kontobindungen separat prüfen | Spielertransfer nach Feldfreigaben. Historienauszüge übernehmen nur benötigte Personen und Referenzen. |
| tournaments, tournament_players, rounds, teams, matches, byes, individual_byes, single_games | Einschließlich Startwerten, Auslosungen, Freigaben, Rücktritten und Ergebnissen | Turnier und Serie als unveränderliche Historie. Interne Entscheidungsgründe und unveröffentlichte Stellungen bleiben lokal. PDF und TRF sind Ausgaben, keine Rücksicherungen. |
| series, series_events, series_archive | Zuordnungen und abgeschlossene Wertungen | Serienhistorie mit zugehörigen Turnieren |
| rating_starts, rating_history, model_history, predictions, ratings | Ausgangswerte, Verläufe, Prognosen und aktueller Zustand | Historische Werte im Ereigniskontext. Keine Buchung im laufenden Rating durch Historienimport. |
| venues, openings, ranking_templates, event_templates, club_records, calendar, categories | Einschließlich Mannschaften, Kader, Spieltage, Verfügbarkeiten und Freigaben | Lokale Organisationsdaten. ICS beschränkt sich auf zulässige Termine. Keine Übernahme der lokalen Rechte durch ICS oder Historien. |
| migrations, history_imports, settings | Lokaler Installationsstand, importierte Dokumente und unterstützte Konfiguration. Rechte nur mit bewusster Auswahl und Prüfung. | Keine Verteilung lokaler Administrationsrechte. |
| catalog, catalog_status, catalog_clubs | Ausgeschlossen. Erneut aus Originalquellen laden. | Kein Katalogexport. Dauerhafte Spielerkennungen sind gesondert gesichert. |
| maintenance_log, archives, archive_log, archive_policy | Lokale Betriebsdaten außerhalb der fachlichen Rücksicherung. Keine rekursiven Archive. | Kein Export als Vereinsdaten. |

Die Signatur bindet Sicherungen an Joomla-Geheimnis und Tabellenpräfix. Nur ein geeignetes Ziel verwenden. Für eine vorhandene UUID bleibt der lokale Ersteller maßgebend. Auf leerem Ziel ist created_by ohne passende lokale Zuordnung 0. Das vermeidet die Übertragung fremder Zugriffsrechte. Für einen Serverwechsel oder Versionsrücksprung alle Joomla-Dateien und die zugehörige vollständige Datenbank gemeinsam sichern und wiederherstellen.
