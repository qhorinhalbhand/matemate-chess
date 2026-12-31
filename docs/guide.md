# MateMate Chess · Vereinshandbuch / User guide

## 1.1.4 · Testbetrieb

[Abnahme mit 16 Spielern](abnahme-1.1.4.md) · [Prüfbericht](entwicklung114.md)

Im Backend unter Turniere → Neu → Mannschaft zuerst Termin, Spielort, Bedenkzeit und System wählen. Speichern und bei Bedarf veröffentlichen. Die Aufnahme erfolgt in der Frontend-Turnierleitung oder im Backend. Spieler markieren und gemeinsam hinzufügen. Der Pool trennt die Anmeldung von der Zuordnung zu einem Team. Die Filter ändern die Anzeige. Eine automatische Verteilung berücksichtigt alle aktiven Poolspieler.

Vor dem ersten Kader eine Vorschau per Zufall oder nach Spielstärke erstellen. Die Zahl der Mannschaften bestimmt die Größe der Gruppen. Bei vier Brettern bilden die ersten vier Plätze den Stamm. Weitere Spieler sind Ersatz. Nach Übernahme die Reihenfolge im Kader kontrollieren. Für manuelle Bildung zunächst einen Mannschaftsnamen speichern und anschließend die Kader befüllen. Vor dem Verschieben eines Spielers die alte Zuordnung lösen. Nach dem Start muss die Aufstellung der aktuellen Begegnung separat geprüft werden.

Bei einem reinen Kampfnamenturnier unter Namensanzeige die Themen wählen. Im Stammdatenbereich eigene Namen zeilenweise hinzufügen. Die turnierbezogene Verwaltung erlaubt Neuauslosung und Fixierung. Für individuelle Teamnamen die separate Option einschalten. Das sportliche Team behält seine Kennung.

Beim Anlegen der Serie die Wertungseinheit festlegen. Bei Teamwertung jedes Turnierteam ausdrücklich mit einem bestehenden Serienteam verbinden oder eine neue Identität anlegen. Ein gleichlautender Name allein genügt nicht. Die Regel für die Besetzung kontrollieren, bevor Ergebnisse veröffentlicht werden.

### Interne Voranmeldung und Mail

Unter den Komponentenoptionen zuerst Testmail und Empfänger setzen. Joomla muss den Versand über die globale Serverkonfiguration bereits beherrschen. Testmodus ohne gültiges Ziel verhindert die Zustellung. Pro Veranstaltung Voranmeldung aktivieren, Zeitraum in UTC, Limit, Gruppe, Prüfung und Warteliste einstellen. Null bedeutet unbegrenzt. Der Kalenderverweis eines Turniers verwendet die Turnierliste. Die Begleitung eines allgemeinen Termins zählt mit.

Eine organisatorische Freigabe erfasst weder Anwesenheit noch Startlisteneintrag automatisch. Tatsächliche Aufnahme gesondert vornehmen. Bei unklarem Speicherausgang neu laden. Ein Bestätigungslink gilt 24 Stunden. Erneutes Senden ersetzt die bisherigen Links. Ein Aufruf allein bestätigt nichts. Im Fehlerfall Joomla-Mailversand und Testziel kontrollieren.

### English · 1.1.4 testing

Create an unrated board event through Tournaments → New, then add multiple players through frontend management. Preview balanced or random rosters before creating teams. Assign reserves after the starting boards. Check lineups and enter board results before advancing. Configure player aliases and fixed team names separately. For team series explicitly link each local side to a series identity.

Use Joomla global mail settings and configure a controlled test recipient before enabling pre-registration. Times are UTC. A zero limit is unlimited. Email verification requires a POST within 24 hours. Review, attendance and actual entry are separate steps. Reload after a conflict. Public signup forms are deferred.

## 1.1.3 · Anleitung zum Entwicklungsstand

Nur auf einer isolierten Testkopie mit gesicherten Dateien und Datenbank erproben. [Manuelle Abnahme](abnahme-1.1.3.md) · [Testprotokoll](entwicklung113.md)

### Navigation und Kalender

In den Joomla-Komponentenoptionen die Frontend-Navigation und die Turnierreiter getrennt einstellen. Automatisch übernimmt die zulässigen Einträge. Individuell erlaubt auch eine leere Auswahl. Ein ausgeblendeter Link entzieht kein Zugriffsrecht. Bei einem eigenen Joomla-Menü kann die interne Navigation im Menüeintrag ausgeblendet werden.

Für einen Termin oder ein vorhandenes Turnier im Editor eine PDF-Datei oder eine HTTPS-Adresse mit PDF-Pfad eintragen. Titel ergänzen und speichern. Zum Ersetzen eines Links durch eine Datei das Adressfeld leeren. Ein abgelehnter Ersatz darf die bisherige Datei nicht entfernen. Downloads in einer abgemeldeten Sitzung kontrollieren. Für Turnierausschreibungen ist C20 zusätzlich zur Bearbeitung erforderlich.

Bei einer Vereinsmannschaft zuerst Beschreibung, Spielort und Links auf öffentliche Eignung prüfen. Seite, Kader und Namen der Mannschaftsführung getrennt freigeben. Im Menü die Mannschaft und bei Bedarf eine feste Saison wählen. Eine automatische Seite bleibt leer, falls die aktuelle Saison keine Freigabe hat.

### Turnierleitung

Bei der Aufnahme den Suchbegriff mit Enter bestätigen. Mit Pfeil nach unten zum Treffer wechseln und mit Enter übernehmen. Anschließend kehrt der Fokus ins Suchfeld zurück. Bei unklarem Speicherstatus zuerst den Serverstand kontrollieren. Eine abgewiesene Meldung darf nur mit Korrekturrecht und nach Abgleich erneut erfasst werden.

Im Einzelturnier nach Namen oder Brett suchen und den Filter für offene Partien verwenden. Mehrere Spiele eines Duells erscheinen zusammen. Beim festen Einzel-K.-o. zeigt die kompakte Beameransicht jeweils zusammengehörige Zweige. Die Anzeige mit allen Runden bleibt verfügbar.

### Mannschaftswettbewerb

In der Administration unter Turniere den Eintrag Mannschaftsturnier wählen. Für einen Mannschaftsblitz 5+0, vier Bretter, relative Aufstellung und 2/1/0 eintragen. Die Kürzel mp,bp,bh_mp,sb_mp sortieren nach Mannschaftspunkten, Brettpunkten, Buchholz und Sonneborn-Berger. Mit berlin wird das erste Brett bei vier Brettern vierfach und das letzte einfach gewertet.

Spieler in Brettreihenfolge über die Namensvorschläge auswählen oder einen freigegebenen Saisonkader kopieren. Ohne Zugriff auf das Verzeichnis je Feld eine Spieler-ID eingeben. Eine Lücke in der Aufstellung leer lassen. Der Stand einer Begegnung folgt der Mannschaftsreihenfolge. Das einzelne Ergebnis wird aus Weißsicht eingegeben. Erst nach allen Brettern zur nächsten Runde wechseln. Bei einem bereits gewerteten Brett vor einer Besetzungskorrektur das Ergebnis mit Korrekturberechtigung zurücknehmen.

Bei fester Heimreihe bezeichnet 3.2 den zweiten Platz an der Tischreihe von Mannschaft 3. Die jeweils erstgenannte Mannschaft empfängt dort den Gegner. Der Pfeil nach unten zeigt die Farbe auf der nahen Tischseite.

Bei Gleichstand im K.-o. die konfigurierte Reihenfolge beachten. Die Wiederholung vertauscht die Farben. Beim Armageddon an Brett eins genügt Schwarz ein Remis. Die manuelle Entscheidung erfordert eine Begründung.

Bei Gruppen mit anschließender Finalgruppe oder K.-o. Gruppenanzahl und Anzahl der Qualifikanten je Gruppe vorab festlegen. Bei punktgleichen Teams an der Qualifikationsgrenze die verlangten Team-IDs in entschiedener Reihenfolge eingeben. Feste Tandempaare verwenden genau zwei Spieler und eine gemeinsame Ergebnismeldung. Der neue Gruppenmodus ist ungewertet. Für das Doppelrundenturnier mit bisheriger Tandemwertung steht die entsprechende Auswahl im Tandemeditor bereit.

Die Veröffentlichung ist eine eigene Entscheidung. Vor der Freigabe Teamnamen und Aufstellungen prüfen. Eine Freigabe kann auch nach Abschluss zurückgenommen werden.

## Schnellstart für 1.1.0

1. [Installieren oder direkt aktualisieren](updates.md). Zeitzone, Vereinsbranding und [Rechte](rechte110.md) einrichten. Auftrag mit einem zweiten Konto prüfen. Öffentliche Menüeinträge als Gast testen.
2. Spieler anlegen oder über DSB und FIDE zuordnen. Für das Turnier reicht die einfache Spielerverwaltung. Die [Mitgliederkartei](mitgliederdaten117.md) ist eine getrennte Option für den Verein. Kontakt- und Beitragsdaten gehören nicht in öffentliche Kommentare.
3. [Saisons und Mannschaften](mannschaften118.md) anlegen. [Gegner und Spielorte](vereine110.md) wiederverwenden. [Ranglisten und Aufstellung](aufstellung110.md) sind optional.
4. [Kalendermenüs](kalender118.md) nach Bereich konfigurieren. Ein bestätigter Termin ist nicht automatisch öffentlich. ICS als Gast kontrollieren.
5. Turnierform, Teilnehmer, [Spieltage](spielplan118.md) und Veröffentlichung festlegen. Bei Chess960 die Stellung, bei Vorgabe die Eröffnung kontrollieren. Für die Saalanzeige nur freigegebene Runden zeigen. Bei Anmeldeproblemen das zugeordnete Turnier und die Rolle prüfen.
6. Vor dem Abschluss Ergebnisse und Preise prüfen. Spielertransfer, historische Turnierarchive und vollständige [Datensicherung](datenverwaltung-110.md) unterscheiden.

## English

[English overview](https://github.com/qhorinhalbhand/matemate-chess/blob/v1.1.0/README.md) · [Installation and changes](releases/1.1.0.md). Set the club timezone, menu access and roles first. Test as a guest and with separate accounts. Keep the optional membership register private. Verify the calendar feed and projector before announcing a tournament. Back up files and database together.

## Spieler auswählen

Öffne als Turnierleitung die Teilnehmerauswahl. Suche etwa nach einem Kampfnamen oder gib „Zizek“ für „Žižek“ ein. Kombiniere Jahrgang, Altersklasse, Verein und Geschlecht. Sortiere etwa nach der für das Turnier maßgeblichen Wertung. Die Schreibweise im Spielerbestand bleibt erhalten.

Markiere einzelne Personen oder alle sichtbaren Treffer. Ändere danach den Filter für die nächste Gruppe. Prüfe vor dem Anmelden auch die Liste der aktuell ausgeblendeten Markierungen. Filter zurücksetzen erhält die Auswahl. Auswahl aufheben entfernt alle Häkchen. Erst „Spieler hinzufügen“ meldet die Auswahl an. Bereits angemeldete Personen werden nicht erneut angeboten.

Die globale Gruppierung lässt sich pro Turnier übernehmen, ausschalten oder ändern. Sie schränkt die Teilnahme nicht ein. Für saisonübergreifende Wettbewerbe das Bezugsjahr am Turnier einstellen. Ansonsten gilt das Startjahr, bei allgemeinen Listen das laufende Kalenderjahr.

| Klasse | 2026 | 2027 |
|---|---|---|
| U18 | ab 2008 | ab 2009 |
| U20 | ab 2006 | ab 2007 |
| 50+ | bis 1976 | bis 1977 |
| 60+ | bis 1966 | bis 1967 |
| 65+ | bis 1961 | bis 1962 |

Beide Grenzen zählen mit. U12 gehört auch zu U18. Ein Geburtstag im Dezember wirkt wie einer im Januar desselben Jahres. Unbekannte Jahrgänge bleiben separat. Bei Preisen gelten zusätzlich die Teilnahmebedingungen und ausdrücklich eingestellte Jahrgangsgrenzen.

## Player selection · 1.0.4

In either manager view, combine name or alias, age class, year range, gender and club. Sort by the relevant rating or a name column. Select individuals or all visible matches. Resetting filters preserves checked players. Review hidden selections or clear the whole selection before confirming with “Add players”. Filtering alone never registers anyone.

Override the default grouping and season year per event if needed. Grouping does not restrict entry. Age classes use the event start year, or the current year in general lists. In 2026 U18 includes players born in 2008 or later and 60+ includes 1966 or earlier. Unknown years remain separate. Individual prize conditions still apply.

[Sicherer Umstieg nach 1.0.2](platform.md) · [Updateanleitung](updates.md). Die PHP-Version im Joomla-Systembericht prüfen. Der Webserver kann eine andere Version als die Kommandozeile verwenden.

## Neu in 1.0.1

[Profile und Ranglisten](profiles101.md) · [Vereinsimport](clubs101.md) · [Anmeldung, Turnierleitung und Punkte](events101.md) · [Update](updates.md)

Die Chancen in Tandempaarungen beziehen sich auf die Teams bei der Auslosung. Freilose haben keine Prognose. Bei ungewerteten Turnieren ändern sich weder Spielstärke noch Erfahrung.

### Administrative Notfalllöschung

Nur im Backend und nach einer vollständigen Sicherung verwenden. Im Turnier oder in der Serie die Warnung aufklappen, Ziel und Verknüpfungen prüfen und DELETE gefolgt von Leerzeichen und der angezeigten Nummer eingeben. Standardmäßig bleibt beim Löschen einer Serie jedes Turnier bestehen. Die zweite Option verlangt eine zusätzliche Bestätigung und entfernt nur exklusiv zugeordnete Turniere. Geteilte Turniere bleiben erhalten. Eine verbleibende Trostrunde verhindert das Entfernen ihres Hauptturniers.

Gelöschte Partien, Prognosen und Ergebnisdetails gehen dauerhaft verloren. Tabellen und Ergebnisstatistiken können sich ändern. Die Wertungen werden nicht zurückgerechnet. Historische Änderungen bleiben ohne Turnierlink erhalten. Eine Wiederherstellung erfordert die Sicherung.

**English.** Compare Tandem and Chess960 in player profiles. Use a club preview to select records and resolve ambiguous IDs manually. New events require local time and default to 30 minutes from registration to play. Existing schedules stay intact. Officials’ names appear publicly on published events. Approve email and telephone separately. Unrated forecasts never change ratings. Emergency deletion permanently removes game data and forecasts while retaining rating changes. Back up first. Deleting a series keeps events unless separately confirmed, and always keeps shared events.

[English below](#english). MateMate verwaltet Schachturniere und Serien als Joomla-Komponente. Für die Durchführung vor Ort sind weder Python noch ein GitHub-Konto erforderlich.



## Ein Turnier durchführen

Unter Spieler einen Stammsatz pro Person pflegen. Geburtsdatum und Geschlecht nur bei Bedarf erfassen, für Jahrgangspreise genügt der Jahrgang. Die Teilnahme an Altersklassen ist standardmäßig aktiv. Für Minderjährige Veröffentlichungsumfang, Namen, Kampfnamen und Serienansicht vorab prüfen. Eine Serie kann Klarnamen zeigen. Öffentliche Ranglisten und Profile vor dem ersten echten Einsatz kontrollieren. [Externe Daten übernehmen](katalog.md) nur nach ID-Prüfung. Bei FIDE ersetzt auch ein einzelner Verband den ganzen FIDE-Katalog.

Unter Turniere die Disziplin, das Format, Datum, Ortszeit, Bedenkzeit und [Spieltage und Preise](turnierangaben.md) wählen. Veröffentlichung und Wertung getrennt entscheiden. Die Teilnehmer aus dem Bestand hinzufügen, Anmeldewertung und Setzliste kontrollieren.

- **Schweizer Vereinsmodus** paart nach bestehendem Stand und berücksichtigt bisherige Begegnungen. Es besteht keine FIDE-Zertifizierung. Automatische Methode vor dem ersten automatischen Los bewusst wählen. Manuell alle aktiven Personen zuordnen und Freilos prüfen.
- **Rundenturnier** mit festen Startnummern oder zufälliger Reihenfolge auslosen. Alle Runden entstehen zusammen. Bei ungerader Zahl pausiert je Runde ein Teilnehmer. Im Doppelrundenturnier wechseln die Farben. Nach der Auslosung keine Nachmeldungen. Ausgefallene Spiele als kampflos erfassen.
- **K.-o.** lässt die Sieger weiterkommen. Bei Varianten mit zwei Partien beide Ergebnisse und gegebenenfalls die Entscheidung prüfen.
- **Tandem** mit festen oder ausgelosten Zweierteams spielen. In Monster-DYP wechseln Partner. Das Mannschaftsergebnis einmal erfassen, keine Einzelbrettwertung.

Vor jeder neuen Runde Ergebnisse, Freilose und Pausen kontrollieren. Ältere Resultate nur mit Korrekturrecht bearbeiten. Administrative Tabellenkorrekturen sind keine Partien. Erst abschließen, wenn alle Ergebnisse stimmen. Dieser Schritt schreibt gewertete Begegnungen und Historien verbindlich fest. Die Frontend-Turnierleitung zeigt anschließend nur noch offene Turniere. Die öffentliche Ergebnisansicht bleibt bei Veröffentlichung erreichbar.

Tandem-ELO beruht auf OpenSkill Bradley-Terry Full, Chess960-ELO auf Glicko-2. Ein Fragezeichen signalisiert hohe Unsicherheit. DWZ sowie klassische, Rapid- und Blitz-ELO werden eingetragen oder übernommen. Sie werden bei Turnierabschluss nicht berechnet. [Mathematische Details](wertungsmodelle.md).

Unter Turnierserien die geplante Turnierzahl, Wertungsanzahl, Punkte und Bonus angeben. Bestehende Turniere zuordnen oder entfernen. Wertung, Streicher und veröffentlichte Einzelergebnisse kontrollieren. Das Archiv der Serie unabhängig von Einzelturnieren verwalten.

## Betrieb und Wiederherstellung

Test und Produktion immer mit unterschiedlichen Datenbanken, Benutzern, Sitzungen und Sicherungszielen betreiben. Vor Beginn, zwischen Runden und nach Abschluss einen nachvollziehbaren Stand sichern. Vor Updates Schreibzugriffe stoppen, Dateien, Medien, Konfiguration und konsistenten Datenbankdump zusammen sichern. Sicherung verschlüsselt und zugriffsbeschränkt außerhalb des Webroots aufbewahren. Bei Fehlern Seite offline lassen, zusammengehörige Dateien und Datenbank auf isoliertem Ziel wiederherstellen, Konfiguration auf dessen Datenbank ändern, Cache leeren, Anmeldungen, Spielstände, Rechte, Historien und Medien kontrollieren. Erst dann wieder öffnen. Deinstallation behält Datenbanktabellen. [Updateanleitung](updates.md).

Fehler mit Version, Modus und anonymisiertem Ablauf über Issues melden. Keine echten Personendaten, Logs mit Zugangsdaten oder Datenbankkopien einstellen. [Sicherheit vertraulich melden](../SECURITY.md). [Lizenz](../LICENSE.txt) und [Beiträge](../CONTRIBUTING.md).

## Beispiele aus dem Verein

Für das Rapid-Beispiel Einzel → Rapid → Schweizer System im Vereinsmodus wählen. Sieben Runden, 10+3 und die Reihenfolge Punkte, Buchholz, Sonneborn-Berger bestätigen. Vor der nächsten Auslosung die Ergebnisse kontrollieren. Nach der Schlusskontrolle abschließen und archivieren. Der Abschluss sperrt Änderungen.

Für Tandem zwei feste Partner selbst zusammenstellen (BYP) oder ein einziges Mal auslosen (DYP). Beide bleiben anschließend zusammen. Für neue Partner je Runde die Gruppe mit wechselnden Partnern wählen. Hier gibt es keine Ausscheidungsphase. Bei sieben Runden und 5+0 vor Beginn Freilospunkte und Wiederholungsfreigabe prüfen. Random erlaubt Wiederholungen. Classic verteilt Gegner, Balanced sucht ausgeglichene Chancen, Swiss ist eine eigene leistungsorientierte Vereinsvariante. Für Whist zuerst Feldgröße prüfen. Details im [Rotationsleitfaden](rotation-rc4.md).

Bei der Tabellenkonfiguration die gewünschten Kriterien aktivieren und ordnen, Informationsspalten gesondert markieren. Zum Speichern einen Vorlagennamen vergeben. Beim Anwenden wird eine kompatible Vorlage in das Turnier kopiert. Für abweichende Duellregeln eine Vorlage auf die Zielphase kopieren und vor dem Start kontrollieren. Nach Ergebniskorrekturen bedingte Termine und Kalenderdatei neu prüfen.

[Berger-Profil und Veranstaltercheckliste](strict-rc4.md) · [Abnahme](tests-rc4.md)

[Datenmodell und Übertragung](praxis-114.md) · [Vereinsabnahme](abnahme-110.md)

## Beamer und Anmeldung

[Installation und Update](updates.md) · [Chess960](chess960-114.md) · [Beamer](screen106.md) · [Spieler anmelden](registration115.md) · [Rechte](rechte110.md) · [Datensicherung](datenverwaltung-110.md)

Die Gesamtrangliste bleibt nach der Meldung unabhängig von späteren DWZ-Änderungen. Vor Freigabe einer Saison die tatsächliche Besetzung, Stellvertretung und zeitliche Überschneidungen getrennt prüfen. Neu angemeldete Gäste erhalten keine automatische Vereinsmitgliedschaft.

## Testbetrieb 1.1.2 · Gruppen und K.-o.

[Gruppen einrichten, qualifizieren und abschließen](abnahme-1.1.2.md) · [Einzel-K.-o. und Entscheidungen](ko112.md) · [Spieler bearbeiten](player112.md)

In English, create a free individual Swiss event in classical, rapid or blitz. Add at least four participants. Before pairing, open **Groups and finals**, choose the number of groups, pool format, qualifiers and final stage. Preview and switch to Manual to edit assignments. Confirm groups and publish rounds independently. Resolve boundary ties by playoff or authorized manual order. Preview final seeds before advancing. Carry uses prior direct games without duplicating them. Undo unplayed dependent rounds before correcting an earlier score. For double elimination or multi-game duels choose a standalone knockout tournament.
