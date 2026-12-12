# MateMate Chess · Technik und Datenhaltung

## Architektur und Änderungen

Die technische Identität beginnt mit RC1 neu. com_matemate/matemate.xml registriert Namespace, Updatequelle, Installations-SQL, Medien und Sprachdateien. Service Provider registrieren die Joomla-Komponente und MVC. Die beiden DisplayController trennen Administrator- und Site-Aufgaben. TournamentRules ordnet Aktionen Rechten zu, TournamentActions verarbeitet Felder, MateMateService koordiniert Transaktionen. AdminRenderer und SiteRenderer bauen Ansichten. Gemeinsame Fachklassen liegen in com_matemate/admin/src/Shared. BergerSchedule, PairingEngine und SingleEngine kapseln die Paarungslogik, SeriesService die Serien. [OpenSkill und Glicko-2](wertungsmodelle.md) sind unabhängig testbar. Die historische K-Faktor-Berechnung und nachträgliche Beta-Initialisierung entfallen.

Umsetzungsfolge für RC1 war zunächst der Vergleich des letzten Beta-Baums mit main und die Sicherung des Stands. Danach folgten Tests für die neuen Anforderungen, technische Umstellung und Schema, Veranstaltungs- und Katalogfunktionen, Update-Schutz, Installations- und Freigabeprüfung. Die Dokumentation älterer Versionen bleibt historisch.

## Datenbank

Maßgeblich ist [install.mysql.utf8.sql](../com_matemate/admin/sql/install.mysql.utf8.sql). Alle 20 InnoDB-Tabellen erhalten das Joomla-Präfix und matemate_. IDs verbinden Stammdaten mit Turnierständen. Constraints und Indizes stehen an den jeweiligen Tabellen. Nicht jede fachliche Referenz ist ein Fremdschlüssel. Keine manuellen Löschungen im laufenden Betrieb.

| Tabellen | Zweck |
| --- | --- |
| players | Stammdaten, Altersklassenwahl, externe Werte und Anzeigeinformationen |
| tournaments, tournament_players | Format, Publikation, Termine, Preise, Teilnehmerstatus und Anmeldewerte |
| rounds, teams, matches, byes, individual_byes, single_games | Paarungen, Teams, Einzelpartien, Ergebnisse und Pausen |
| ratings, rating_starts | Modellzustände und Ausgangswerte für die Turnierberechnung |
| model_history, rating_history, predictions | Vorher/Nachher, Änderungen und Prognosen. Interne Informationen nicht öffentlich ausgeben |
| series, series_events, series_archive | Serien, Zuordnungen und Archivstatus |
| catalog, catalog_status, catalog_links | Externe Datensätze, Importzustand und Zuordnung über Verbandskennungen |

Spieltage werden als ISO-Datum → Anzahl und optional als ISO-Datum → Liste lokaler Uhrzeiten in round_days und round_times abgelegt. Das Eingabeformat bleibt TT-MM-JJJJ. Ergebnis- und Wertungsänderungen über die Services ausführen. Veraltete Modellstände verhindern den Abschluss. Bei Konflikten weder Snapshots überschreiben noch den Abschluss per SQL erzwingen. Vorher sichern und Ursache anhand der beiden Turnierverläufe klären. Überschneidende gewertete Turniere derselben Disziplin mit gleichen Personen bis dahin vermeiden.

## Migrationen und Pakete

RC1 ist die Basis, keine Ausführung historischer Beta-Skripte. Das leere SQL-Versionsskript definiert die Ausgangsversion. Künftige Änderungen sowohl in der Neuinstallation als auch als aufsteigend versionierte Dateien in admin/sql/updates/mysql vorsehen. Zuerst additive Spalten mit sicheren Standards, Daten validieren, Indizes ergänzen, dann erst über den Abbau alter Felder entscheiden. Versionen mit PHP version_compare prüfen. Vergleich leerer Installation und aktualisierter Kopie einschließlich Tabellen, Indizes, Zeichensatz, Zähler, Berechtigungen und Historien ist Pflicht. MySQL-DDL kann implizit committen. Ein vollständiges Rollback durch Joomla wird nicht zugesichert. Vor Wiederholung Schema und Dateien mit der Sicherung vergleichen.

Python 3 führt im Projektstamm python tools/build.py aus. dist enthält ZIP und .zip.sha256. Das Manifest muss im ZIP-Stamm liegen. Es werden nur Komponentenressourcen und das SHA256SUMS.json-Inventar eingebunden. Für reproduzierbare Ergebnisse LF aus dem Git-Baum verwenden. Siehe [CI, Entwurf, Pages, Schutzregeln und Releasefolge](github.md) sowie [Updateverfahren](updates.md). Öffentliche Feeds sind bis zur Prüfung veröffentlichter Artefakte leer. Neue Versionen sind neue Tags. Keine Pakete eines veröffentlichten Tags ersetzen.

## Sicherheit und Tests

Die Schutzgrenzen sind Joomla-Identität, Komponenten-ACL, POST-Token und serverseitige Statusprüfung. Parameter typisieren, erlaubte Aufgaben, Werte und Kennungen explizit prüfen, SQL über Joomla mit quotierten Bezeichnern und Werten oder typisierten IDs ausführen. Benutzereingaben am Ausgabekontext maskieren. Kataloge als unvertrauenswürdige Eingaben behandeln, Größenlimits und feste Quellen beibehalten. Die Medienauswahl ersetzt keine Rechteprüfung der Medienverwaltung. Kein eigener Benutzer- oder Kennwortspeicher. Rechte möglichst eng setzen. Direkte URLs, Veröffentlichung, Exporte und Listen vor jeder Freigabe mit Gast und Jugendrolle kontrollieren. Updateprotokoll und Joomla-Logs vor öffentlichem Zugriff schützen und begrenzt aufbewahren. [Meldeweg](../SECURITY.md).

Die Testmatrix und verbleibenden Grenzen stehen im [Prüfbericht](tests-rc1.md). Nur isolierte Kopien ohne produktive Daten verwenden. tests/integration/joomla-matemate.php ersetzt Katalogdaten. tests/integration/upgrade-browser.py installiert ausschließlich in einem lokalen Wegwerfsystem ein künstliches Paket und verändert dessen Schema. Niemals echte Zugangsdaten an Tests übergeben.
