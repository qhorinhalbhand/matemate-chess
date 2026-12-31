# MateMate Chess · Technik und Datenhaltung

## Datenmodell und Schreibpfade 1.1.4

Die Installation legt drei InnoDB-Tabellen mit JSON-Nutzdaten in MEDIUMTEXT an. #__matemate_aliases hält den vereinsweiten Katalog und je Turnier die vergebenen Namen mit Herkunft, Eintragskennung und Sperre. #__matemate_series_teams hält je Serie Kader, Regel und Zuordnungen nach Turnier und lokaler Mannschaft. #__matemate_signups hält je Turnier oder Kalendertermin Konfiguration, Einträge, Revision und Aktionshistorie. Fremdschlüssel binden die Daten an das jeweilige Elternobjekt. Der Mitglieds- und Spielerstamm bleibt von der Voranmeldung getrennt. Sicherungen vor Versionswechsel immer mit dem zugehörigen Dateistand aufbewahren.

Die bestehende Turniersperre prüft das Format weiterhin bei sämtlichen sportartspezifischen Aktionen. Gemeinsame Vorgänge wie Aufnahme, Veranstaltungsdaten und Ort dürfen auch Mannschaftsturniere bearbeiten. TeamState bleibt die Quelle für Besetzungen und Ergebnisse. SeriesTeams liest tatsächliche Einsätze einschließlich Ersatz und entscheidet über die Zuordnung vor SeriesScoring. Beim Übergang aus Gruppen zählen Ausgeschiedene auf gemeinsamen Rängen hinter den Finalisten.

Vor jeder Anmeldeänderung schützen UpdateGuard, Transaktion, FOR UPDATE und Revision die Kapazitätsentscheidung. E-Mail-Schlüssel stammen aus 32 Zufallsbytes. Nur die Prüfsumme wird gespeichert. Versand folgt dem Commit über Joomla MailerFactoryInterface. Pro Anmeldung liegen mindestens 120 Sekunden zwischen erneuten Sendungen. Pro Veranstaltung werden höchstens 100 Nachrichten in einer Stunde eingeplant. Ein Versandfehler wird gemeldet. Die Bestätigungs- und Rücknahmeseiten sind ohne Cache und ohne Referrer vorgesehen. Webserver-Protokolle mit URL-Parametern vertraulich behandeln.

Die hier verwendeten Aggregate sind für Vereinsturniere ausgelegt. Last, Sicherung und Wiederherstellung großer Bestände, Altersklassen und rollenabhängige Ansichten vor Stable weiter prüfen.

## 1.1.3 · Entwicklung

Der geschützte Formulardispatch bleibt der Schreibpfad. actions.js überträgt den angeklickten Submitter und das Joomla-Token, prüft die Antwort-ID und liest den autorisierten Bereich erneut. Fehlgeschlagene Anfragen werden nicht automatisch wiederholt. Ein vollständiger GET bleibt für Teilnehmerpflege und Mannschaftsbretter nötig. Die Einzelverwaltung kann mit mm_results=1 das Komponentenlayout einschränken.

TeamState kapselt Turnierzustand und Aufstellungen. TeamBoards berechnet die Brett- und Mannschaftswertungen. TeamRounds delegiert an PairingEngine. PhaseEngine verteilt Teams und prüft die Reihenfolge punktgleicher Qualifikanten. team_boards nutzt rotation_config und die regulären Turnierteilnehmer für historische Referenzen. Die Revision eines Brettes bindet Runde, Begegnung, Spieler, Farbe, Entscheidung und bisherigen Wert. Die Veröffentlichung benötigt C05. Die Brettpartien sind noch kein eigener Teil des portablen Turnierexports.

EventDocument verwaltet je einen Anhang in event_documents mit Fremdschlüsseln und kaskadierender Löschung. Inhalte sind Base64-kodiert und nur über die Sichtbarkeitsprüfung des Eigentümers abrufbar. Einzelfile- und MIME-Prüfung sind kein Virenscanner. Vor Commit einer Datei wird die lokale Sicherungskapazität geprüft. Die unkomprimierte signierte Gesamtsicherung darf 48 MiB erreichen. Sonstige Transferarchive bleiben auf 12 MiB begrenzt. PHP-Speicher, Uploadgrenzen und die maximale MySQL-Paketgröße zusätzlich überwachen.

## Einstieg für Änderungen

[Arbeitsregeln](../AGENTS.md) · [Plattform](platform.md) · [Entwicklungsplan](planung-1.2.0.md) · [Releaseverfahren](github.md)

Das Manifest [matemate.xml](../com_matemate/matemate.xml) und die Service Provider registrieren `com_matemate`. Die Controller unter `admin/src` und `site/src` verarbeiten die Anfragen. Gemeinsame Fachklassen liegen in [admin/src/Shared](../com_matemate/admin/src/Shared). Änderungen an der Turnierleitung auch über die Website prüfen. Versionsbezogene Abschnitte weiter unten erklären die Herkunft gespeicherter Daten.

| Änderung | Einstieg und zu erhaltende Regeln |
| --- | --- |
| Rechte und Datenschutz | Joomla-ACL, `Rights`, `TaskRights` und [Rechtematrix](rechte110.md) zusammen prüfen. Zielobjekt, Turnierstatus und Zuständigkeit auf dem Server neu ermitteln. Die Freigabe eines Termins schaltet weder Aufstellungen noch Mitgliederdaten frei. |
| Spieler und Kataloge | `PublicIdentity` wertet die heutige Namensfreigabe auch bei alten Turnierständen aus. `first` zeigt den Vornamen, `hidden` im Turnier nur die Initiale. Beide sperren öffentliche Detailprofile. Verzeichnis und Rangliste getrennt filtern. [Verbandskennungen](katalog.md) statt Namensgleichheit zur Zuordnung verwenden. Bei optionalem Joomla-Input den fehlenden Wert fachlich definieren und mit fehlendem Parameter testen, siehe [Spielereditor](player112.md). |
| Turnierablauf | `TournamentRules` und `TournamentActions` prüfen, Schreibvorgänge über `MateMateService` koordinieren. Im gesperrten Turnier den erwarteten Stand erneut vergleichen. [Rundenfreigabe](rounds106.md) und Ergebnisvollständigkeit sind verschiedene Zustände. Alte Formulare, doppelte POSTs und konkurrierende Änderungen testen. |
| Paarungen | `SingleEngine`, `BergerSchedule`, `PairingEngine` und [Rotation](rotation-rc4.md) weiterverwenden. BYP und einmalig gelostes DYP behalten die Partner. Bei wechselnden Partnern (Monster-DYP, Whist) kein K.-o. Das freie Schweizer System bleibt unabhängig vom eingeschränkten [Regelprofil](strict-rc4.md). Strenges FIDE-Dutch bleibt gesperrt, kein stiller Ersatz. |
| Spielstärke | [Setzwerte bei Anmeldung](seed106.md), Turnierpunkte und Spielerwertung getrennt behandeln. DWZ sowie klassische, Rapid- und Blitz-ELO extern oder manuell pflegen. `ModernRatings` veröffentlicht [OpenSkill für Tandem und Glicko-2 für Chess960](wertungsmodelle.md) erst beim Abschluss. Tandem rundenweise berechnen, Chess960 als gemeinsame Periode. Eingefrorene Parameter verwenden, intern nicht auf Anzeigewerte runden. Freilose, kampflose Ergebnisse und administrative Punkte erzeugen keine persönliche Wertungsänderung. `MatchForecast` erfasst Prognosen vor dem Ergebnis auch bei ungewerteten Tandems. Korrekturen erhalten die ursprüngliche Prognose. |
| Platzierung | `Ranking` und `RankingTemplates` für Feinwertungen nutzen. Technische Sortierung darf keinen sportlichen Gleichstand entscheiden. `SeriesService` und `SeriesScoring` werten die Turniere aus, ohne deren Ergebnisse, Preisvergaben oder Historien umzuschreiben. Altersgrenzen zentral über `AgeClass` gemäß [Arbeitsregeln](../AGENTS.md). |
| Vereinsdaten | Bei jeder Schemaänderung [Datenmatrix](datenverwaltung-110.md), Exportumfang, Importvalidierung und Wiederherstellung einschließlich Referenzen und privater Felder prüfen. [Vereinsmannschaften](mannschaften-113.md) und die Aufstellung eines Turniers getrennt halten. |

## Teststand 1.1.2 · Gruppen und K.-o.

`PhaseEngine` berechnet mit IDs der Turniereinheiten. `PhaseOperations` speichert in `tournaments.phase_plan` die Zuordnung der realen Runden zu Phase, Gruppe und lokaler Nummer. Ohne Plan bleibt der normale Pfad erhalten. Übernommene Spiele zählen in der Finaltabelle, ohne eine weitere Partie zu erzeugen. Bereits gespielte Folgepartien sperren widersprechende Korrekturen. `PhaseView` und `Presentation` müssen dieselben freigegebenen Daten zeigen.

[Abnahme 1.1.2](abnahme-1.1.2.md) und [K.-o.-Grenzen](ko112.md) vor Änderungen lesen. Regressionen in `tests/phases112.php`, `tests/knockout112.php`, `tests/integration/phase-service.php` und `tests/integration/joomla-ko112.php`. Die Datei `abnahme-112.md` ohne Versionspunkte gehört dagegen zu 1.1.0-rc.2.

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

## Datenbank

Maßgeblich ist [install.mysql.utf8.sql](../com_matemate/admin/sql/install.mysql.utf8.sql). Die folgende Auswahl nennt Tabellen ohne das Präfix `#__matemate_`. Zusätzlich die [Migrationen](../com_matemate/admin/sql/updates/mysql) und den [Installer](../com_matemate/script.php) prüfen. IDs verbinden Stammdaten mit Turnierständen. Constraints und Indizes stehen an den jeweiligen Tabellen. Nicht jede fachliche Referenz ist ein Fremdschlüssel. Keine manuellen Löschungen im laufenden Betrieb.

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

## 1.0.0 RC3 – Update von RC2

Das PHP-Installationsskript prüft unter den vorhandenen Sperren vor dem Kopieren, ob alte Einzel-K.-o.-Turniere bestehen. Dann bricht es auch bei expliziter Updatefreigabe ab. Die Prüfung umfasst archivierte Datensätze und aufbewahrte ältere Tabellen bei Neuinstallation. Die Migration 1.0.0-rc.3.sql markiert die Version. Die Spalten ergänzt script.php über getTableColumns und ALTER TABLE, damit ein erneuter Versuch keine Spalten doppelt anlegt. Neuinstallationen verwenden das vollständige Schema.

| Tabelle | Neue nullable Spalten | Zweck |
| --- | --- | --- |
| tournaments | ko_rules, ranking_config jeweils MEDIUMTEXT | Duellregeln, Phasen oder Trostverknüpfung sowie Tabellenkonfiguration und Änderungen |
| single_games | ko_meta TEXT, ko_winner INT UNSIGNED | Stufenparameter und Sieger auf der entscheidenden Partie |
| series | ranking_order VARCHAR(80) | Reihenfolge der Serienkriterien |

Das bestehende ko_plan enthält die eingefrorenen Setznummern und gegebenenfalls Qualifikationsergebnis, Phasenversatz und Platzierungsgruppen. Spieltage bleiben in round_days und round_times. Zusätzliche Angaben liegen unter _meta und _open. Leere Tabellenkonfigurationen bestehender Veranstaltungen verwenden die RC2-Logik. Die Migration berechnet weder Ergebnisse noch Wertungen neu. Für einen Rückweg immer den gemeinsamen Datenbank- und Dateistand wiederherstellen.

[Abnahme](tests-rc3.md) · [Duellmodell](duels-rc3.md) · [Tabellen](rankings-rc3.md) · [Kalender](schedule-rc3.md)

## 1.0.0 RC2 – Update von RC1

Die Neuinstallation enthält alle Spalten und Tabellen. Bei einem Upgrade erzeugt das [versionierte SQL-Skript](../com_matemate/admin/sql/updates/mysql/1.0.0-rc.2.sql) die Eröffnungsliste. Die [Joomla-Installationsroutine](../com_matemate/script.php) prüft in update() je Tabelle die Spalten über getTableColumns und ergänzt nur fehlende Spalten. Damit ist der Ablauf auch bei erneuter Ausführung der DDL-Schritte auf MySQL möglich. Die Upgradeprüfung selbst verlangt weiterhin eine höhere Version. Es gibt keine Rückmigration.

- players.public_visibility übernimmt für Bestandsdaten full. first und hidden werden bei der öffentlichen Ausgabe auch auf alte Turnierteilnahmen angewandt. Gespeicherte Namen bleiben für die berechtigte Verwaltung erhalten. Nach dem Update bestehende Seiten- und Proxy-Caches leeren.
- tournaments.expected_entries speichert die Prognose. Der Bedarf wird unabhängig von round_days und round_times berechnet.
- tournaments.ko_plan speichert Anfangsreihenfolge, Methode und Neusetzung. Vor RC2 begonnene K.-o.-Wettbewerbe ohne Plan werden weiter mit ihren bisherigen Regeln geführt. Die Zuordnung von Freilosen und Begegnungen wird aus der gespeicherten Reihenfolge und den Ergebnissen rekonstruiert.
- tournaments.event_comment enthält den öffentlichen Hinweis. opening_plan ist ein nach Rundennummer indiziertes JSON-Objekt mit manuellen Vorgaben. rounds.opening_text wird beim Losen für die ganze Runde geschrieben, auch bei Doppelpartien. Katalogänderungen ersetzen diesen Text nicht.

## Migrationen und Pakete

Neuinstallation und Update müssen denselben Zielzustand erreichen. Aufsteigende SQL-Migrationen und idempotente Ergänzungen in `script.php` aufeinander abstimmen. Bei direkten Updates von Stable dürfen keine Zwischenschritte über Testversionen vorausgesetzt werden. Zuerst additive Spalten mit sicheren Standards, Daten validieren, Indizes ergänzen, dann erst über den Abbau alter Felder entscheiden. Versionen mit PHP version_compare prüfen. Vergleich leerer Installation und aktualisierter Kopie einschließlich Tabellen, Indizes, Zeichensatz, Zähler, Berechtigungen und Historien ist Pflicht. MySQL-DDL kann implizit committen. Ein vollständiges Rollback durch Joomla wird nicht zugesichert. Vor Wiederholung Schema und Dateien mit der Sicherung vergleichen.

Python 3 führt im Projektstamm python tools/build.py aus. dist enthält ZIP und .zip.sha256. Das Manifest muss im ZIP-Stamm liegen. Es werden nur Komponentenressourcen und das SHA256SUMS.json-Inventar eingebunden. Für reproduzierbare Ergebnisse LF aus dem Git-Baum verwenden. Siehe [CI, Entwurf, Pages, Schutzregeln und Releasefolge](github.md) sowie [Updateverfahren](updates.md). Neue Versionen sind neue Tags. Keine Pakete eines veröffentlichten Tags ersetzen.

## Sicherheit und Tests

Bei MySQL auch reservierte Bezeichner wie `system` mit `quoteName()` behandeln. SQLite akzeptiert manche in MySQL unzulässigen Abfragen. Die Schutzgrenzen sind Joomla-Identität, Komponenten-ACL, POST-Token und serverseitige Statusprüfung. Parameter typisieren, erlaubte Aufgaben, Werte und Kennungen explizit prüfen, SQL über Joomla mit quotierten Bezeichnern und Werten oder typisierten IDs ausführen. Benutzereingaben am Ausgabekontext maskieren. Kataloge als unvertrauenswürdige Eingaben behandeln, Größenlimits und feste Quellen beibehalten. Die Medienauswahl ersetzt keine Rechteprüfung der Medienverwaltung. Kein eigener Benutzer- oder Kennwortspeicher. Rechte möglichst eng setzen. Direkte URLs, Veröffentlichung, Exporte und Listen vor jeder Freigabe mit Gast und Jugendrolle kontrollieren. Updateprotokoll und Joomla-Logs vor öffentlichem Zugriff schützen und begrenzt aufbewahren. [Meldeweg](../SECURITY.md).

Lokale [Tests](../CONTRIBUTING.md) durch echte Joomla-/MySQL-Läufe ergänzen. [joomla-ci.sh](../tools/joomla-ci.sh) erstellt Testbestände, ersetzt Katalogdaten, aktualisiert das Schema und deinstalliert die Komponente auf einem Wegwerfsystem. Ausschließlich isolierte Testinstallationen mit künstlichen Daten und eigenen Testkonten verwenden.

## 1.0.0 RC4

MateMateService koordiniert Turniersperren, Transaktionen und vorhandene Rollen. StrictRules begrenzt das Berger-Profil. Rotation berechnet Paarungen ohne Joomla, TandemRotation verarbeitet gespeicherte Runden und Modellstarts, RotationView zeigt die Kontrolle der Partnerwechsel. RankingTemplates kopiert validierte Rangfolgen ins Turnier. GameFacts ordnet Einzelpartien nach ihrer tatsächlichen Phase zu. ScheduleLinks leitet bedingte Termine aus den vorhandenen Duellen ab.

Der Installer prüft inkompatible Bestände vor der Ausnahme für laufende Turniere. Er ergänzt tournaments.rule_profile und rotation_config, rounds.pairing_log sowie single_games.result_audit als nullable MEDIUMTEXT. Die SQL-Datei legt ranking_templates mit IF NOT EXISTS an. Alte Profile bleiben leer. Keine Neuberechnung historischer Ratings. Die Versionsdatei allein ersetzt das Installationsskript nicht. Bei Problemen Dateien und Datenbank gemeinsam aus der Sicherung wiederherstellen. [Prüfprotokoll](tests-rc4.md).

## Testreihe ab 1.1.1

Die Anzeige liest Turniere ohne zusätzliche Terminzeilen. Negative Detail-IDs bezeichnen automatische Turniere, positive IDs redaktionelle Ereignisse. Verknüpfte Turniertage verwenden im ICS dieselbe Kennung wie automatische. Die Neuinstallation und die wiederholbare Spaltenergänzung in script.php setzen show_directory und show_ranking für Spieler sowie show_calendar für Turniere auf 1. calendar_config ist nullable TEXT mit JSON für Farbe und Kategorien an Turnier und Serie. Die Berechtigung B10 gilt weiterhin. [Grenzen und Prüfung](abnahme-111.md).
