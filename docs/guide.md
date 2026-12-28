# MateMate Chess · Vereinshandbuch / User guide

## 1.1.0-rc.8 · Vereinsmannschaften und Terminplanung

[Meine Mannschaften](mannschaften118.md) ermöglicht die Erfassung eines Saisonspielplans direkt im Frontend. Der [Vereinskalender](kalender118.md) trennt den allgemeinen Kalender von gefilterten Joomla-Menüs und blättert standardmäßig nach zwölf Terminen. Die [Planungshilfe](spielplan118.md) unterstützt Runden über Mitternacht.

[Installation](updates.md) · [Praktische Prüfung](abnahme-118.md) · [Prüfprotokoll](tests-1.1.0-rc.8.md) · [Rechte](rechte110.md). Ausschließlich Vorabversion. Produktiv bleibt 1.0.7.

Die Vereinsorganisation ersetzt in 1.1.0 den erweiterten Ligabetrieb. Verbandsmeldungen, NRW-Ranglisten, Kaderregeln, Nominierungen, Einsatzprüfung und interne Freigaben sind deaktiviert. Code und historische Daten bleiben erhalten. Die Reaktivierung hat keinen verbindlichen Meilenstein. Mannschaftsturniere als eigenes Turnierformat bleiben in der Planung. RC8 schließt die funktionale Entwicklung für 1.1.0 ab. RC9 kommt nur zur Stabilisierung und Abnahme infrage.

## 1.1.0-rc.7 · Bisheriger Stand

[Mitgliederkartei](mitgliederdaten117.md) mit zeitbezogener Spielberechtigung, [Kassenwart und P01–P17](rechte110.md), [Kalenderfilter, Farben und Quellenprüfung](kalender117.md) sowie überarbeitete Turniererstellung. [Abnahme](abnahme-117.md) und [Prüfprotokoll](tests-1.1.0-rc.7.md) gehören zu #94 und #108. Die praktische Freigabe steht aus. Produktiv bleibt 1.0.7.

## 1.1.0-rc.6

[Installation, Sicherung und Abnahme](abnahme-116.md) · [Kalender und Wiederholungen](kalender116.md) · [ECO-Suche und eigene Varianten](eco.md) · [Eröffnungspools und Doppelpartien](eroeffnungsplan-rc6.md) · [Beamer](screen106.md). Die Vereinsprüfung läuft unter #94. Produktiv bleibt 1.0.7.

[RC4 · Schritt für Schritt](praxis-114.md) · [Abnahme](abnahme-114.md)

## RC3 · Arbeitsabläufe

[Vereinsmannschaften und Regelprofile](mannschaften-113.md) · [Vereinskalender](kalender-1.1.0-rc3.md) · [Turniere](turniere-113.md) · [Konten und Rechte](rechte110.md) · [Abnahme](abnahme-113.md)

**Club teams**. Create a team and season, register teams from top to bottom, select a roster, submit it and approve an effective date. Assign separate team and season permissions. A substitute release is independent of confirmation and actual nomination. Check the tournament rules before recording a real nomination. Keep contacts private. Print from the dedicated team view. Back up files and database before upgrading.

## 1.1.0-rc.2 · Abnahme auf dem Testserver

1. Vor dem Update extern sichern. [Berechtigungen](rechte110.md) zuerst mit einer zweiten Sitzung prüfen. Änderungen als Entwurf speichern und erst nach Kontrolle aktivieren. Bei einer Abweichung die vorige Zuordnung wiederherstellen.
2. Unter Stammdaten Spielorte deaktivieren, bevor sie entfernt werden. Bei Eröffnungen Züge eingeben, Diagramm und Zugrecht prüfen und erst dann speichern. Alte Freitexte bleiben beim Anzeigen erhalten. Unter Wertungsvorlagen Formate wählen, Kriterien aktivieren und mit Auf/Ab ordnen. Standards an einem neuen Turnier testen.
3. Unter Turniervorlagen ein Namensmuster wie „Vereinsabend {Monat} {Jahr}“ speichern. Unter Turniere eine Vorlage aufklappen, Vorschau, Datum und Zeit prüfen. Einen Entwurf vor Veröffentlichung auf Preise, Wertung, Leitung und Beginn prüfen. Teilnehmer nur beim einmaligen Duplizieren ausdrücklich auswählen.
4. Im Vereinskalender Kategorien und Heimort festlegen. Einen Termin zunächst als Entwurf mit getrennten Abschnitten anlegen. Wiederholungen beim Anlegen wählen und danach einzelne Abschnitte verändern. Für vorhandene Turniere die Quelle verknüpfen. Die Veröffentlichung des Turniers getrennt prüfen. Interne Kontaktangaben bleiben intern.
5. Unter Joomla → Site-Module „Kommende Veranstaltungen“ je Position hinzufügen, Anzahl, Filter, Zugriff, Menüzuordnung und Veröffentlichung wählen. Für die Jugendseite eine weitere Instanz mit eigenem Filter anlegen. Die Installation veröffentlicht keine Instanz. Im Gastfenster zusätzlich das Menü und die Abo-Adresse prüfen.

### Kalenderdatei und Abonnement

Eine heruntergeladene ICS-Datei übernimmt den aktuellen Stand einmalig. Für laufende Änderungen den öffentlichen Link nach Auswahl der Filter kopieren. Der Client bestimmt das Abrufintervall. Bereits heruntergeladene Kopien bleiben auch nach einem Entzug der Freigabe auf dem Endgerät.

| Anwendung | Einmalig | Laufende Aktualisierung |
| --- | --- | --- |
| Outlook | Kalender hinzufügen, Datei hochladen | Kalender hinzufügen, aus dem Internet abonnieren |
| Google Kalender im Browser | Einstellungen, Importieren | Weitere Kalender, per URL |
| Apple Kalender auf macOS | Ablage, Importieren | Ablage, neues Kalenderabonnement |
| Thunderbird | Kalender, importieren | Neuer Kalender im Netzwerk, iCalendar-Adresse |

Die Bezeichnungen können je nach Version abweichen. Diese Wege sind Abnahmehinweise. Sommer- und Wintertermine mit Europe/Berlin, verschobene Termine und Absagen nach dem nächsten Abruf prüfen.

### English quick start

Back up Joomla files and the database before upgrading. Keep the existing access mode until the [role assignments](rechte110.md) have been tested with separate accounts. Check the opening diagram and side to move before saving. Create a scoring template, order the criteria and verify a tournament draft before publication. In the club calendar choose categories, venue, time slots and visibility. Publish each Upcoming events module instance explicitly with its own position and menu assignments. Download an ICS file for a one-time import or subscribe to the public filtered URL for changes. Private contacts must stay out of public calendars.

## Release Candidate 1.0.6-rc.1

Für das Testturnier zuerst die [Setzwertung](seed106.md) prüfen. Anschließend die [Rundenverwaltung](rounds106.md) nutzen und die [Brettverteilung](boards106.md) und die [Beameransicht](screen106.md) kontrollieren. Die Anzeige im Saal wird mit einem zweiten Tab desselben Browserprofils gesteuert. Auf dem Testserver vor dem ersten Start die [Abnahmeliste](tests-1.0.6-rc.1.md) lesen.

For test events check the seed source first. Draw privately to review board numbers and points before release. See [round management](rounds106.md) and [presentation controls](screen106.md).

## Spieler auswählen · 1.0.4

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

## Inbetriebnahme

1. Auf einer eigenen Joomla-Installation mit eigener leerer Datenbank beginnen. Ab 1.0.2 wird ausschließlich Joomla 6 ab 6.2.2 unterstützt. Ab 1.0.6 gelten PHP 8.5.0, MySQL 8.0.13 mit InnoDB. Zusätzlich die Anforderungen der Joomla-Version beachten. Für Kataloge ZIP, XMLReader, Zeichensatzunterstützung, temporären Speicher und HTTPS prüfen.
2. Installations-ZIP und zugehörige .sha256-Datei aus derselben vertrauenswürdigen Veröffentlichung beziehen. Unter Windows Get-FileHash mit SHA256 verwenden und alle 64 Stellen vergleichen. Keine Beta darüberinstallieren. In Joomla unter System → Installieren → Erweiterungen das ZIP hochladen. Unter Komponenten → MateMate Chess die Version prüfen.
3. In Optionen → Berechtigungen den effektiven Zugriff mit getrennten Konten testen. Die Schaltfläche für Benutzergruppen erstellt Rollen, weist niemanden automatisch zu. Backend-Zugriff erfordert zusätzlich Joomla-Administratoranmeldung und Komponentenverwaltung. Spielleiter erhalten je nach Aufgabe Pflege- und Organisationsrechte. Jugendwarte benötigen für Turniere keine generellen Schreibrechte am Spielerbestand. Turnierleiter können über das Recht zur Durchführung im Frontend arbeiten. Melden, Paaren und Korrigieren getrennt prüfen. Löschen und Konfiguration nur bei Bedarf freigeben.
4. Über Menüs → Neuer Eintrag die Turnierübersicht wählen, Zugriffsgruppe zuweisen und veröffentlichen. Unveröffentlichte Turniere mit einem Gastkonto kontrollieren. Für reine Vereinsnutzung die Joomla-Zugriffsrechte der Komponente und direkte URLs prüfen. Ein versteckter Menüpunkt ist kein Zugriffsschutz.
5. Unter Darstellung & Branding eigenes Logo aus der lokalen Medienverwaltung und Vereinsnamen einrichten, Vereinsbranding einschalten. Das Softwarelogo kann oben oder unten, klein, vollständig oder gar nicht erscheinen. Für eine neutrale Darstellung auch „Powered by“ abwählen.

## RC3 installieren und einrichten

Vor dem Update von RC2 eine vollständige Sicherung anlegen und die Wiederherstellung auf einer getrennten Installation prüfen. Bei vorhandenen K.-o.-Turnieren anhalten. RC3 kann diese Daten nicht übernehmen. Auch eine erzwungene Aktualisierung kann diese Sperre nicht umgehen. Die Entscheidung über entbehrliche Testturniere liegt beim Betreiber. Die Komponente nicht zum Aktualisieren deinstallieren.

1. In der Turnierverwaltung Einzel oder Tandem wählen. Für K.-o. beim Anlegen die [Duellregeln](duels-rc3.md) festlegen, gegebenenfalls [Qualifikation oder Doppel-K.-o.](knockout.md) wählen. Bei Tandem zuerst die festen Teams bilden.
2. Unter Spieltage Kalender und Ortszeiten eintragen oder einen Vorschlag erzeugen. Vorschau, Reserve und fehlende Zeitfenster prüfen. [Spielplan und Kalenderexport](schedule-rc3.md).
3. Für Tabellen vor der ersten Runde die [Wertungskriterien](rankings-rc3.md) ordnen. Die Schweizer Paarungen bleiben davon unabhängig. Vor einem Phasenwechsel alle Ergebnisse kontrollieren. Für ausgeschiedene Spieler kann die Leitung ein [Trostturnier](trostrunden.md) anlegen.
4. Vor Abschluss offene Partien, geteilte Plätze und Preisentscheidungen prüfen. Der Abschluss sperrt Ergebnisse und veröffentlicht gegebenenfalls interne Wertungen.

## Von RC1 auf RC2 aktualisieren

Vor dem Update die [Sicherung und Wiederherstellung](updates.md) testen. Im Wartungsfenster das geprüfte RC2-Paket über Joomla installieren. Bestehende Konten behalten ihre bisherige Namensdarstellung. Joomla-Seitencache und zwischengeschaltete Caches leeren und anschließend eingeschränkte Konten als Gast prüfen. Auf dem Testserver für künftige Vorabversionen den RC-Kanal wählen. Bis Stable keine Tests auf dem Produktivserver.

## Neue Bedienung ab RC2

- **Spieler bearbeiten** · Die öffentliche Namensanzeige pro Spieler wählen. Bei „nur Vorname“ bleibt der Vorname in den Listen. Bei „ausgeblendet“ entfällt der Eintrag in Spielerübersicht und allgemeiner Rangliste. Für Turniere, Paarungen und Serien bleibt dort die Initiale. Beide Einstellungen sperren öffentliche Detailprofile. Die berechtigte Turnierleitung sieht die vollständigen Daten. Freitexte, Kommentare und Titel vor Veröffentlichung auf Namen prüfen. Auch eine Initiale kann in einem kleinen Verein erkennbar sein.
- **Turniere → Eröffnungsliste** · Name und Zugfolge eintragen. Im Einzelturnier „Vorgabeturnier“ mit einfachem oder doppeltem Schweizer System auswählen. Unter „Kommentar und Rundenvorgaben“ je ungespielter Runde eine Vorgabe samt Zugfolge eintragen oder leer lassen. Das Los zieht beim Erzeugen der Runde aus noch verfügbaren Einträgen. Eine gezogene Vorgabe bleibt für alle Bretter und beide Farben erhalten. Ist keine passende Eröffnung übrig, eine weitere erfassen oder die Runde manuell vorgeben. Die Software prüft keine Schachnotation.
- **Kommentar** · Der allgemeine Turnierkommentar ist auf der öffentlichen Turnierseite sichtbar. Nach dem Abschluss bleibt er gesperrt.
- **Turnierleitung** · Frühere Runden aufklappen, um Ergebnisse zu prüfen. Beim Tauschen zweier Personen zunächst beide Plätze über „–“ freigeben. Nur freie Personen stehen zur Neuzuordnung bereit. Vor dem Bestätigen die Zuordnung der Ergebnisse zu Brett und Farbe prüfen.
- **K.-o.** · [Setzung und Turnierbaum](knockout.md) vor dem Start kontrollieren. Bei Gleichstand wird einmal gelost. Fehlt die Wertung, erfolgt die Setzung nach den gewerteten Spielern. Wer eine bestimmte Reihenfolge benötigt, verwendet die manuelle Setzung.
- **Spieltage** · [Zeitplan](turnierangaben.md) mit erwarteter Feldgröße vorbereiten. Nicht benötigte Termine bleiben gespeichert. Offene Termine oder Zeiten beim ersten Auslosen ausdrücklich bestätigen.
- **Menüs → Neuer Eintrag → MateMate Chess → Laufende Turnierserien** · Die Liste zeigt nur begonnene, veröffentlichte und noch offene Serien. Das bestehende Menü für eine einzelne Serie bleibt verfügbar.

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

## English

For RC2 upgrades, back up RC1, install during a maintenance window, clear page and proxy caches and test as a guest. Profiles can show the full name, first name only or be hidden from directories. Hidden players appear by initial in competitions. Neither restricted option exposes a public profile. Check free text for identifying details.

Choose thematic Swiss for a shared opening per round, with optional reversed colours. Enter round instructions separately from the public comment. Blank entries draw from the opening library without replacement. Add an opening if the library runs out. Seeded knockout resolves equal ratings by lot and places unrated players last. Manual order, random seeding and reseeding are optional. Schedule dates in advance and confirm incomplete plans at the first draw. The ongoing series menu excludes future and finished series.

MateMate Chess is an open source tournament manager for clubs. Start with a separate empty Joomla installation. Starting with 1.0.2, only Joomla 6.x from 6.2.2 is supported. From 1.0.6 the component requires PHP 8.5.0+, MySQL 8.0.13+ with InnoDB. Verify the SHA-256 digest and upload the release ZIP in System → Install → Extensions. Beta databases are separate. Add a public menu item and check component permissions using a guest and a restricted director account. Grant backend access, organisation, results, pairing and correction rights by task. Review Appearance & Branding to select local club artwork or hide both the software logo and attribution.

Create player records and verify federation IDs before importing ratings. A FIDE federation filter replaces the entire FIDE catalogue. Minimise personal data and review public names, series and histories, especially for children. Age prizes are optional per player. Select a tournament type, publication, rating mode, local start, time control and prizes. For multiple days enter one line per day, for example 09-01-2027 2 09:00 11:30. Use a dash for unknown times.

Add players, verify seeds and choose club Swiss, round robin, knockout or tandem. Round robin locks the roster and draws all rounds at once. Monster-DYP rotates partners. Record unplayed games separately. Review results before finalising. Finalisation publishes applicable OpenSkill or Glicko-2 changes. A question mark denotes uncertainty. External ratings are maintained separately. Link completed events to a series, choose counting results and participation bonus, check totals and archive as needed.

Keep production on Stable and testing on RC. Install manually after approval. Before maintenance stop writes and back up the entire site and database together. Practise restoring both into a separate environment and verify access, results, histories and media before reopening. Uninstallation retains tables. Use anonymised examples in Issues and private security reporting for vulnerabilities.

## RC4 im Verein

Für das Rapid-Beispiel Einzel → Rapid → Schweizer System im Vereinsmodus wählen. Sieben Runden, 10+3 und die Reihenfolge Punkte, Buchholz, Sonneborn-Berger bestätigen. Vor der nächsten Auslosung die Ergebnisse kontrollieren. Nach der Schlusskontrolle abschließen und archivieren. Der Abschluss sperrt Änderungen.

Für Tandem zwei feste Partner selbst zusammenstellen (BYP) oder ein einziges Mal auslosen (DYP). Beide bleiben anschließend zusammen. Für neue Partner je Runde die Gruppe mit wechselnden Partnern wählen. Hier gibt es keine Ausscheidungsphase. Bei sieben Runden und 5+0 vor Beginn Freilospunkte und Wiederholungsfreigabe prüfen. Random erlaubt Wiederholungen. Classic verteilt Gegner, Balanced sucht ausgeglichene Chancen, Swiss ist eine eigene leistungsorientierte Vereinsvariante. Für Whist zuerst Feldgröße prüfen. Details im [Rotationsleitfaden](rotation-rc4.md).

Bei der Tabellenkonfiguration die gewünschten Kriterien aktivieren und ordnen, Informationsspalten gesondert markieren. Zum Speichern einen Vorlagennamen vergeben. Beim Anwenden wird eine kompatible Vorlage in das Turnier kopiert. Für abweichende Duellregeln eine Vorlage auf die Zielphase kopieren und vor dem Start kontrollieren. Nach Ergebniskorrekturen bedingte Termine und Kalenderdatei neu prüfen.

[Berger-Profil und Veranstaltercheckliste](strict-rc4.md) · [Abnahme](tests-rc4.md)

[RC4 · Datenmodell und Übertragung](praxis-114.md) · [Vereinsabnahme](abnahme-114.md)

## 1.1.0-rc.5 · Vereinsabnahme

[Installation, Update und offene Prüfungen](abnahme-115.md) · [Chess960](chess960-114.md) · [Beamer](screen106.md) · [Spieler anmelden](registration115.md) · [Rechte](rechte110.md) · [Datensicherung](datenverwaltung-110.md)

Die Gesamtrangliste bleibt nach der Meldung unabhängig von späteren DWZ-Änderungen. Vor Freigabe einer Saison die tatsächliche Besetzung, Stellvertretung und zeitliche Überschneidungen getrennt prüfen. Neu angemeldete Gäste erhalten keine automatische Vereinsmitgliedschaft.
