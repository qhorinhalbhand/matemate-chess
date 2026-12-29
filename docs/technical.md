# MateMate Chess · Technik und Datenhaltung

## 1.1.0 Stable

Die idempotente Migration 1.1.0.sql fasst Vereins- und Mitgliedstabellen zusammen. Der Installer ergänzt permit_status bei Spielern. Altdaten bleiben lesbar. Einträge, Ranggruppen und Spieltermine bleiben in club_records, Besetzung und Verfügbarkeit getrennt. Die Ausgabe der autorisierten Brettliste erfolgt nur im HTML. Die Vollsicherung enthält private Daten. [Datenmatrix](datenverwaltung-110.md).

## Änderungen in 1.0.6-rc.1

Die Neuinstallation und die wiederholbare Spaltenergänzung in script.php verwenden dieselben Felder. Neue Runden erhalten phase, edit_no und draw_scores. Der bisherige Status open/completed bleibt für Ergebnisvollständigkeit und Paarungslogik erhalten. Ohne Phase werden offene Altdaten vor Rücknahme geschützt. Bei alten Punkteständen bleibt die Anzeige neutral. Die Turnierkonfiguration nutzt rating_policy, die Anmeldung zusätzlich seed_rating, seed_source, seed_manual, seed_internal und seed_audit. Das Spielerfeld automatic_960 kennzeichnet neue automatische Startwerte.

RoundOperations sperrt das Turnier vor Änderungen in der Transaktion. Eine Prüfsumme über Runden und Begegnungen schützt die Verwaltungsformulare vor zwischenzeitlich geänderten Daten. Für Punktbuchungen wird die ursprüngliche Buchungsliste verglichen. Bei einer Rücknahme der ersten Auslosung gibt ModernRatings::cancel die Reservierungen dieses Turniers frei. Beim Wechsel der Tandembesetzung wird die alte Prognose im internen Ergebnisprotokoll gesichert und aus der Anzeige entfernt. Es gibt keine nachträglich erfundene Prognose für die korrigierte Besetzung.

Die geschützte Präsentation fragt etwa alle drei Sekunden Änderungen ab. Eine zusammengefasste Datenbankabfrage vergleicht den Turnierstand. Ohne Änderung entfällt der erneute Tabellenaufbau. Sowohl die HTML- als auch die JSON-Anfrage erfordern eine autorisierte Joomla-Sitzung. Siehe [Betrieb und Grenzen](screen106.md).

[Plattformprüfung ab 1.0.3](platform.md) · Die eingehende release.json liefert die Mindeststände. script.php prüft sie vor dem Laden des Anwendungscodes und vor der Installation. Die vorhandenen Joomla-Updatekanäle lesen php_minimum je Release.

## Schema und Zugriff in 1.0.1

Installations-SQL und ergänzende Migration über 1.0.1.sql und script.php. Der Installer prüft vorhandene Spalten und Katalogindizes. tournaments erhält officials und registration_minutes, catalog erhält club_id und fide_id, catalog_clubs speichert weitere Zuordnungen. rating_history und model_history erhalten deleted_title. Beim endgültigen Löschen wird der Turnierverweis dort NULL. maintenance_log enthält Zeitpunkt, Benutzer-ID, Aktion und Ziel-IDs. Keine automatische Rückrechnung oder Wiederherstellung. Historische Linkbereinigung nach 2.0.0 in [#77](https://github.com/qhorinhalbhand/matemate-chess/issues/77). deciding_board bleibt für historische Daten und kompatible Schreibpfade bestehen und hat keinen Einfluss auf das Modell.

Die Notfallaktion verlangt den Backend-POST mit Joomla-Token, globale Administration oder Backend-Anmeldung mit Benutzerverwaltung und Komponentenverwaltung samt Löschrecht. Der Dienst prüft die Identität erneut. Vorschau und Bestätigung sind über einen Hash von Ziel, Turnieren und Serienbeziehungen verbunden. Die Transaktion sperrt die Daten und prüft die Zuordnung vor der Löschung erneut.

matches.forecast enthält pro neuer Begegnung einen JSON-Schnappschuss. matches.result_log protokolliert Meldungen und Korrekturen. [Details zur Datenbasis](planung-openskill.md).

## Architektur und Änderungen

Die technische Identität beginnt mit RC1 neu. com_matemate/matemate.xml registriert Namespace, Updatequelle, Installations-SQL, Medien und Sprachdateien. Service Provider registrieren die Joomla-Komponente und MVC. Die beiden DisplayController trennen Administrator- und Site-Aufgaben. TournamentRules ordnet Aktionen Rechten zu, TournamentActions verarbeitet Felder, MateMateService koordiniert Transaktionen. AdminRenderer und SiteRenderer bauen Ansichten. Gemeinsame Fachklassen liegen in com_matemate/admin/src/Shared. BergerSchedule, PairingEngine und SingleEngine kapseln die Paarungslogik, SeriesService die Serien. [OpenSkill und Glicko-2](wertungsmodelle.md) sind unabhängig testbar. Die historische K-Faktor-Berechnung und nachträgliche Beta-Initialisierung entfallen.

Umsetzungsfolge für RC1 war zunächst der Vergleich des letzten Beta-Baums mit main und die Sicherung des Stands. Danach folgten Tests für die neuen Anforderungen, technische Umstellung und Schema, Veranstaltungs- und Katalogfunktionen, Update-Schutz, Installations- und Freigabeprüfung. Die Dokumentation älterer Versionen bleibt historisch.

## Datenbank

Maßgeblich ist [install.mysql.utf8.sql](../com_matemate/admin/sql/install.mysql.utf8.sql). Alle 21 InnoDB-Tabellen erhalten das Joomla-Präfix und matemate_. IDs verbinden Stammdaten mit Turnierständen. Constraints und Indizes stehen an den jeweiligen Tabellen. Nicht jede fachliche Referenz ist ein Fremdschlüssel. Keine manuellen Löschungen im laufenden Betrieb.

| Tabellen | Zweck |
| --- | --- |
| openings | Editierbare Eröffnungsnamen und Zugfolgen. Die gezogene Vorgabe bleibt unabhängig vom Katalog in der Runde erhalten. |
| players | Stammdaten, Altersklassenwahl, externe Werte und Anzeigeinformationen |
| tournaments, tournament_players | Format, Publikation, Termine, Preise, Teilnehmerstatus und Anmeldewerte |
| rounds, teams, matches, byes, individual_byes, single_games | Paarungen, Teams, Einzelpartien, Ergebnisse und Pausen |
| ratings, rating_starts | Modellzustände und Ausgangswerte für die Turnierberechnung |
| model_history, rating_history, predictions | Vorher/Nachher, Änderungen und Prognosen. Interne Informationen nicht öffentlich ausgeben |
| series, series_events, series_archive | Serien, Zuordnungen und Archivstatus |
| catalog, catalog_status, catalog_links | Externe Datensätze, Importzustand und Zuordnung über Verbandskennungen |

Spieltage werden als ISO-Datum → Anzahl und optional als ISO-Datum → Liste lokaler Uhrzeiten in round_days und round_times abgelegt. Das Eingabeformat bleibt TT-MM-JJJJ. Ergebnis- und Wertungsänderungen über die Services ausführen. Veraltete Modellstände verhindern den Abschluss. Bei Konflikten weder Snapshots überschreiben noch den Abschluss per SQL erzwingen. Vorher sichern und Ursache anhand der beiden Turnierverläufe klären. Überschneidende gewertete Turniere derselben Disziplin mit gleichen Personen bis dahin vermeiden.

## RC3 – Update von RC2

Das PHP-Installationsskript prüft unter den vorhandenen Sperren vor dem Kopieren, ob alte Einzel-K.-o.-Turniere bestehen. Dann bricht es auch bei expliziter Updatefreigabe ab. Die Prüfung umfasst archivierte Datensätze und aufbewahrte ältere Tabellen bei Neuinstallation. Die Migration 1.0.0-rc.3.sql markiert die Version. Die Spalten ergänzt script.php über getTableColumns und ALTER TABLE, damit ein erneuter Versuch keine Spalten doppelt anlegt. Neuinstallationen verwenden das vollständige Schema.

| Tabelle | Neue nullable Spalten | Zweck |
| --- | --- | --- |
| tournaments | ko_rules, ranking_config jeweils MEDIUMTEXT | Duellregeln, Phasen oder Trostverknüpfung sowie Tabellenkonfiguration und Änderungen |
| single_games | ko_meta TEXT, ko_winner INT UNSIGNED | Stufenparameter und Sieger auf der entscheidenden Partie |
| series | ranking_order VARCHAR(80) | Reihenfolge der Serienkriterien |

Das bestehende ko_plan enthält die eingefrorenen Setznummern und gegebenenfalls Qualifikationsergebnis, Phasenversatz und Platzierungsgruppen. Spieltage bleiben in round_days und round_times. Zusätzliche Angaben liegen unter _meta und _open. Leere Tabellenkonfigurationen bestehender Veranstaltungen verwenden die RC2-Logik. Die Migration berechnet weder Ergebnisse noch Wertungen neu. Für einen Rückweg immer den gemeinsamen Datenbank- und Dateistand wiederherstellen.

[Abnahme](tests-rc3.md) · [Duellmodell](duels-rc3.md) · [Tabellen](rankings-rc3.md) · [Kalender](schedule-rc3.md)

## RC2 – Update von RC1

Die Neuinstallation enthält alle Spalten und Tabellen. Bei einem Upgrade erzeugt das [versionierte SQL-Skript](../com_matemate/admin/sql/updates/mysql/1.0.0-rc.2.sql) die Eröffnungsliste. Die [Joomla-Installationsroutine](../com_matemate/script.php) prüft in update() je Tabelle die Spalten über getTableColumns und ergänzt nur fehlende Spalten. Damit ist der Ablauf auch bei erneuter Ausführung der DDL-Schritte auf MySQL möglich. Die Upgradeprüfung selbst verlangt weiterhin eine höhere Version. Es gibt keine Rückmigration.

- players.public_visibility übernimmt für Bestandsdaten full. first und hidden werden bei der öffentlichen Ausgabe auch auf alte Turnierteilnahmen angewandt. Gespeicherte Namen bleiben für die berechtigte Verwaltung erhalten. Nach dem Update bestehende Seiten- und Proxy-Caches leeren.
- tournaments.expected_entries speichert die Prognose. Der Bedarf wird unabhängig von round_days und round_times berechnet.
- tournaments.ko_plan speichert Anfangsreihenfolge, Methode und Neusetzung. Vor RC2 begonnene K.-o.-Wettbewerbe ohne Plan werden weiter mit ihren bisherigen Regeln geführt. Die Zuordnung von Freilosen und Begegnungen wird aus der gespeicherten Reihenfolge und den Ergebnissen rekonstruiert.
- tournaments.event_comment enthält den öffentlichen Hinweis. opening_plan ist ein nach Rundennummer indiziertes JSON-Objekt mit manuellen Vorgaben. rounds.opening_text wird beim Losen für die ganze Runde geschrieben, auch bei Doppelpartien. Katalogänderungen ersetzen diesen Text nicht.

## Migrationen und Pakete

RC1 ist die Basis, keine Ausführung historischer Beta-Skripte. Das leere SQL-Versionsskript definiert die Ausgangsversion. Künftige Änderungen sowohl in der Neuinstallation als auch als aufsteigend versionierte Dateien in admin/sql/updates/mysql vorsehen. Zuerst additive Spalten mit sicheren Standards, Daten validieren, Indizes ergänzen, dann erst über den Abbau alter Felder entscheiden. Versionen mit PHP version_compare prüfen. Vergleich leerer Installation und aktualisierter Kopie einschließlich Tabellen, Indizes, Zeichensatz, Zähler, Berechtigungen und Historien ist Pflicht. MySQL-DDL kann implizit committen. Ein vollständiges Rollback durch Joomla wird nicht zugesichert. Vor Wiederholung Schema und Dateien mit der Sicherung vergleichen.

Python 3 führt im Projektstamm python tools/build.py aus. dist enthält ZIP und .zip.sha256. Das Manifest muss im ZIP-Stamm liegen. Es werden nur Komponentenressourcen und das SHA256SUMS.json-Inventar eingebunden. Für reproduzierbare Ergebnisse LF aus dem Git-Baum verwenden. Siehe [CI, Entwurf, Pages, Schutzregeln und Releasefolge](github.md) sowie [Updateverfahren](updates.md). Öffentliche Feeds sind bis zur Prüfung veröffentlichter Artefakte leer. Neue Versionen sind neue Tags. Keine Pakete eines veröffentlichten Tags ersetzen.

## Sicherheit und Tests

Die Schutzgrenzen sind Joomla-Identität, Komponenten-ACL, POST-Token und serverseitige Statusprüfung. Parameter typisieren, erlaubte Aufgaben, Werte und Kennungen explizit prüfen, SQL über Joomla mit quotierten Bezeichnern und Werten oder typisierten IDs ausführen. Benutzereingaben am Ausgabekontext maskieren. Kataloge als unvertrauenswürdige Eingaben behandeln, Größenlimits und feste Quellen beibehalten. Die Medienauswahl ersetzt keine Rechteprüfung der Medienverwaltung. Kein eigener Benutzer- oder Kennwortspeicher. Rechte möglichst eng setzen. Direkte URLs, Veröffentlichung, Exporte und Listen vor jeder Freigabe mit Gast und Jugendrolle kontrollieren. Updateprotokoll und Joomla-Logs vor öffentlichem Zugriff schützen und begrenzt aufbewahren. [Meldeweg](../SECURITY.md).

Die Testmatrix und verbleibenden Grenzen stehen im [Prüfbericht](tests-rc2.md). Nur isolierte Kopien ohne produktive Daten verwenden. tests/integration/joomla-matemate.php ersetzt Katalogdaten. tests/integration/upgrade-browser.py installiert ausschließlich in einem lokalen Wegwerfsystem das RC3-Paket über RC2 und verändert dessen Schema. Niemals echte Zugangsdaten an Tests übergeben.

## RC4

MateMateService koordiniert Turniersperren, Transaktionen und vorhandene Rollen. StrictRules begrenzt das Berger-Profil. Rotation berechnet Paarungen ohne Joomla, TandemRotation verarbeitet gespeicherte Runden und Modellstarts, RotationView zeigt die Kontrolle der Partnerwechsel. RankingTemplates kopiert validierte Rangfolgen ins Turnier. GameFacts ordnet Einzelpartien nach ihrer tatsächlichen Phase zu. ScheduleLinks leitet bedingte Termine aus den vorhandenen Duellen ab.

Der Installer prüft inkompatible Bestände vor der Ausnahme für laufende Turniere. Er ergänzt tournaments.rule_profile und rotation_config, rounds.pairing_log sowie single_games.result_audit als nullable MEDIUMTEXT. Die SQL-Datei legt ranking_templates mit IF NOT EXISTS an. Alte Profile bleiben leer. Keine Neuberechnung historischer Ratings. Die Versionsdatei allein ersetzt das Installationsskript nicht. Bei Problemen Dateien und Datenbank gemeinsam aus der Sicherung wiederherstellen. [Prüfprotokoll](tests-rc4.md).

## Age classes and interactive lists · 1.0.4

Use the shared PHP class AgeClass for every sporting age decision, including new filters, prizes and future series rules. Use the event start year unless a season override applies. General lists use the current year. U-N includes birth years from reference year minus N onwards, N+ includes that year and earlier. Unknown birth years remain unclassified. Keep explicit birth-year cutoffs, actual birthdays and finalized awards distinct. Test both sides of each boundary and a change of year. Never recalculate archived awards.

Prefer live filtering and sorting for comparable lists. Reuse the picker and Joomla Web Asset Manager. Keep selection independent of visibility and require explicit submission. Apply public visibility rules on the server before searching or sorting. Never send private fields to the browser to hide them there. Verify no navigation in a real browser and retain ACL, CSRF, eligibility and duplicate checks on submission.

## Testreihe ab 1.1.1

Die Anzeige liest Turniere ohne zusätzliche Terminzeilen. Negative Detail-IDs bezeichnen automatische Turniere, positive IDs redaktionelle Ereignisse. Verknüpfte Turniertage verwenden im ICS dieselbe Kennung wie automatische. Die Neuinstallation und die wiederholbare Spaltenergänzung in script.php setzen show_directory und show_ranking für Spieler sowie show_calendar für Turniere auf 1. calendar_config ist nullable TEXT mit JSON für Farbe und Kategorien an Turnier und Serie. Die Berechtigung B10 gilt weiterhin. [Grenzen und Prüfung](abnahme-111.md).
