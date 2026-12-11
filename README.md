# MateMate Chess

![MateMate Chess – Tournament Manager](com_tandem/media/images/branding/matemate-chess-wordmark.png)

**Good games. Great mates.**

MateMate Chess ist eine Open-Source-Schachturnierverwaltung für Vereine und Veranstalter. Mit MateMate verwaltet ihr Spieler, Teams, Runden, Ergebnisse, Preise und Turnierserien direkt auf eurer Joomla-Website.

**Tournament Manager** · Open Source Chess Tournament Manager · Built by chess players, for chess players.

## 1.0.0-beta19

Das Backend filtert Turniere und Serien nach Status und Art. Die öffentliche Übersicht zeigt laufende Veranstaltungen zuerst und kommende nach Termin. Abgeschlossene Veranstaltungen stehen im eigenen Reiter. Eine Serie endet automatisch, sobald alle geplanten Turniere abgeschlossen sind. Eine manuelle Archivierung ist weiterhin möglich.

Neue Turniere beginnen im Formular bei 00:00 Uhr. Teilnehmerauswahl, Setzliste und Wertungspreise zeigen die Wertung der jeweiligen Disziplin. Die Anmeldung hält die Setzwertung für das Turnier fest. Die Spieleransicht führt die Chess960-Entwicklung je gewertetem Turnier auf.

Für neue Rundenturniere lassen sich Startnummern manuell vergeben oder zufällig ziehen. Bei der Auslosung wird der gesamte Spielplan sichtbar. Bei mindestens 60 Minuten Grundbedenkzeit lassen sich mehrere Spieltage mit Rundenzuordnungen planen.

Die [Verbandskataloge](docs/katalog-beta19.md) unterstützen das Übernehmen einzelner Spieler mit Verbandskennung und das Aktualisieren externer Wertungen. Befehle zum Ersetzen oder Löschen eines Katalogs beziehen sich auf die ausgewählte Quelle.

### Grundlage aus Beta 18

Die gemeinsame Beta 17 und 18 führt die sichtbare Marke MateMate Chess ein. Die Joomla-Komponente bleibt während der Betaphase `com_tandem`. Die [Roadmap](docs/roadmap.md) trennt diese Version von der [technischen Umstellung für RC1](docs/rc1-anforderungen.md).

### Turnierbetrieb

- Klassik, Rapid, Blitz und Chess960 im Schweizer Vereinsmodus, Rundenturnier und KO, auch mit den vorhandenen Doppelpartie-Varianten. Tandem mit festen oder ausgelosten Teams und Monster-DYP mit wechselnden Partnern. Keine FIDE-Zertifizierung des Schweizer Vereinsmodus.
- [Turnierserien](docs/superpowers/specs/2026-12-07-beta16-series.md) mit Teilnahmebonus, Streichresultaten, Ranglisten und Archiv. Spielerstatistiken, Ergebnisfreigabe und getrennte Rollen für die Turnierleitung.
- [Turnierangaben](docs/turnierangaben.md) mit Datum, optionaler Ortszeit, disziplinabhängigen Bedenkzeitvorschlägen, mehrstufiger Freitexteingabe, öffentlichen Preiskategorien und optionalen Geld- oder Sachpreisen. Interne Prioritäten bleiben verborgen.
- [Externe Wertungskataloge](docs/katalog.md) für DSB und FIDE. Admins können getrennte Kataloge einlesen, Personen suchen, IDs bestätigen und positive Werte gezielt übernehmen. Manuelle Spieler ohne Verbands-ID bleiben möglich.
- [Tandem-ELO mit OpenSkill Bradley-Terry Full und Chess960-ELO mit Glicko-2](docs/wertungsmodelle.md). Veröffentlichung beim Turnierabschluss mit Prognosen für Tandem und getrennten Wertungsverläufen. Klassische ELO, Rapid-ELO, Blitz-ELO und DWZ bleiben extern oder manuell gepflegt. Bei Neuanlage kann die Chess960-ELO einmalig aus Rapid, klassischer ELO, DWZ oder Blitz in dieser Reihenfolge geschätzt werden. Fehlen diese Werte, gilt der Eintrag im Chess960-Feld, standardmäßig 1500. Importe ändern bestehende interne Wertungen nicht.

### Installation und Update

1. Joomla 5.4.7 oder 6.x, PHP ab 8.3 und MySQL/MariaDB mit InnoDB und utf8mb4 bereitstellen. Für den Katalog die [PHP-Module und Größenlimits](docs/katalog.md) prüfen.
2. Vor dem Update Datenbank und Dateien gemeinsam sichern. **MateMate_Chess_1.0.0-beta19.zip** unter System → Installieren → Erweiterungen hochladen. Bestehende Betas ohne vorherige Deinstallation aktualisieren. Das Quellarchiv dient der Entwicklung.
3. Unter Komponenten → MateMate Chess das Dashboard öffnen. Berechtigungen prüfen, einen Testspieler und ein Turnier anlegen und die Menüeinträge für die öffentliche Anzeige prüfen. Alte Menütitel, die ein Verein selbst vergeben hat, bleiben erhalten.
4. Über Optionen → Darstellung & Branding die öffentliche Darstellung wählen. Standardmäßig erscheinen ein kleines Icon und „Powered by MateMate Chess“ im Fußbereich. Für eine neutrale Darstellung „Kein Logo“ wählen und den Hinweis abschalten. Der Veranstaltername und ein lokales Rasterbild aus der Joomla-Medienverwaltung unter images/ lassen sich separat im Kopfbereich aktivieren. Vor dem Speichern die Bildrechte prüfen.

Das Paket benötigt weder CDN noch externen Dienst für den Turnierbetrieb. Nur ein bewusst gestarteter Katalogdownload ruft die offizielle Quelle ab. Für den lokalen Paketbau genügt `python tools/build.py dist`. Der [Testbericht](docs/testbericht-beta19.md) enthält die tatsächlich ausgeführten Prüfungen und Einschränkungen.

### Ursprung und Lizenz

Die Schachabteilung des PSV Duisburg 1920 e.V. ist der Ursprungsverein. Developed at Chess department of PSV Duisburg 1920 e.V.

Das Projekt begann als „Power Chess and Tandem Tournament-Companion“. Heute unterstützt es mehrere Schachvarianten. Der Ursprungsverein ist im Frontend anderer Veranstalter nicht voreingestellt. Die Umbenennung des GitHub-Repositories in `matemate-chess` erfolgt separat durch den Inhaber.

Die Komponente steht unter der [GNU GPL Version 2 oder später](com_tandem/LICENSE.txt). Für den OpenSkill-Port gilt zusätzlich der [MIT-Hinweis](com_tandem/LICENSE-OpenSkill.txt). Die vier gelieferten Originalgrafiken sind die offizielle Produktidentität. Vorhandene Lizenz- und Urheberrechtshinweise bleiben erhalten.

## Historische Hinweise zu den bisherigen Betas

Die folgenden Abschnitte dokumentieren frühere Entwicklungsstände. Für die aktuelle Version gelten die Angaben oben und das [Changelog](CHANGELOG.md).

## Beta 16.3 – interne Wertungen

Für neue gewertete Tandemturniere gilt OpenSkill Bradley-Terry Full, für Chess960 Glicko-2. Die erste Auslosung fixiert Wertungen und Einstellungen. Erst der endgültige Abschluss veröffentlicht Änderungen. Ein Fragezeichen kennzeichnet eine Unsicherheit über dem eingestellten Grenzwert, standardmäßig 110 Punkte. In den Komponentenoptionen lassen sich die Modelle getrennt konfigurieren. In der Spielerverwaltung kann die Unsicherheit ausdrücklich zurückgesetzt werden.

DWZ und klassische ELO sind wählbare Setzwerte für Klassik. Blitz und Rapid nutzen die jeweilige externe ELO. Alle vier bleiben manuell gepflegt. Neue Modellwerte und Prognosen benötigen nur PHP und die Joomla-Datenbank.

Vor einem Update bitte ein Datenbank-Backup erstellen. Die [Betriebs- und Migrationshinweise](docs/wertungen-16.3.md) beschreiben Sperren, Bestandswerte und Grenzen. Siehe auch [Mathematik und Referenzen](docs/wertungsmodelle.md) und [Testbericht](docs/testbericht-16.3.md).

## Beta 16.2 – Turnierserien und Preise

Die Turnierübersicht hat eigene Reiter für aktuelle und archivierte Turnierserien. Im Backend lässt sich eine Serie archivieren und wieder aktivieren. Ihre öffentliche Detailseite zeigt auch die verknüpften laufenden und geplanten Turniere sowie die Zahl der abgeschlossenen Turniere, unterschiedlichen Spieler und Teilnahmen. Jede Person zählt je gewertetem Turnier einmal als Teilnahme.

Bei neuen Turnieren sind für die ersten drei Plätze die Preisprioritäten 14, 13 und 12 voreingestellt.

## Beta 16 – Turnierserien

- Im Backend unter **Turnierserien** eine Serie erstellen und bestehende Einzel- oder Tandemturniere zuordnen. Spielleiter und Jugendwart benötigen `core.manage` und `tandem.organize`. Die Rolle Turnierleiter behält ihre Rechte für die Frontend-Leitung einzelner Turniere.
- Geplante Turnierzahl, Streichresultate, Platzierungspunkte und Teilnahmebonus lassen sich nachträglich ändern. Die geplante Zahl muss mindestens alle aktuell verknüpften Turniere abdecken. Die Standardwertung reicht von 15 Punkten für Platz 1 bis zu 1 Punkt ab Platz 15.
- Die besten `geplante Turniere − Streichresultate` Platzierungsergebnisse zählen je Person. Der Standardbonus beträgt 0. Ein konfigurierter Bonus zählt auch für Teilnahmen mit gestrichenen Platzierungspunkten. Bei 10 geplanten Turnieren und 4 Streichresultaten zählen beispielsweise die besten 6 Platzierungen.
- Serie veröffentlichen und unter **Menüs → Neuer Menüeintrag → Turnierserie** die konkrete Serie auswählen. Die öffentliche Tabelle wertet ausschließlich verknüpfte, abgeschlossene und veröffentlichte Turniere aus. Veröffentlichte Archivturniere zählen mit. Die Aufschlüsselung zeigt Platzierung, Teilnahmebonus, Streichung oder Abwesenheit je gewertetem Turnier.
- Vor dem Upgrade die Datenbank sichern und das Beta-16-ZIP als Update einspielen. Zwei zusätzliche Tabellen speichern Serien und Zuordnungen. Die Wertung wird aus bestehenden Turnierergebnissen berechnet.

## Beta 15.1 – Bedienung, Rollen und Statistiken

- Installierte Paketversion im Backend und Frontend; aufklappbarer Entwicklungsplan im Dashboard. Keine Netzabfrage, kein automatisches Update.
- Im Backend als Superuser: Übersicht → Benutzergruppen einrichten. Erzeugt die drei Gruppen unter Registered mit minimalen Komponentenrechten; für Spielleiter und Jugendwart wird global nur Administrator-Anmeldung ergänzt. Bereits vorhandene gleichnamige Gruppen und deren Rechte bleiben unverändert; Benutzer müssen anschließend in der Joomla-Benutzerverwaltung zugeordnet werden. Bei einem abweichenden ACL-Setup die effektiven Berechtigungen prüfen; bestehende Rechte aus anderen Gruppen bleiben gültig. Falls das Backend-Menü durch Zugriffsebenen ausgeblendet wird, `administrator/index.php?option=com_tandem` direkt aufrufen oder Zugriffsebenen in Joomla gezielt konfigurieren.
- Spielleiter: Turniere anlegen und verwalten, Spieler anlegen/bearbeiten (nicht löschen), Frontend-Leitung. Jugendwart: Turniere anlegen und verwalten, Frontend-Leitung; keine Bearbeitung von Spieler-Stammdaten. Turnierleiter: ausschließlich geschützte Frontend-Verwaltung bestehender Turniere. Berechtigungen `tandem.organize` und `tandem.run` sind in den Komponentenoptionen konfigurierbar; bestehende `core.*`- und `tandem.*`-Rechte bleiben wirksam. Kein Zugriff auf globale Joomla-Administration allein durch die neuen Komponentenrechte.
- Frontend: Link Turnierleitung (nur bei passender ACL); optional eigener Menüeintrag „Turnierleitung (geschützt)“. Die Verwaltung zeigt auch unveröffentlichte Turniere sowie die benötigten realen Spielernamen und Teilnehmer-Metadaten an. Keine Turnier-/Spielerstammdatenlöschung und keine Turnier-Neuanlage im Frontend. Turnierbetrieb inklusive Teilnehmer, Teams, Paarungen, Ergebnissen, Punkt-/Paarungskorrekturen und Abschluss. Alle drei Rollen können grundsätzlich sämtliche bestehenden Turniere leiten; derzeit keine individuelle Turnierzuordnung. Eine öffentliche Ergebnismeldung mit bisherigen Einzelrechten bleibt unverändert.
- Spielerstatistik: Turnieranzahl, tatsächlich gespielte Partien/Teambegegnungen, Siege/Remis/Niederlagen und Punkteausbeute separat für Tandem, Klassik, Rapid, Blitz und Chess960. Nur abgeschlossene Turniere; öffentlich nur veröffentlichte Veranstaltungen. Die bisherige Tandem-ELO-Gesamtstatistik enthält weiterhin aggregierte Daten auch unveröffentlichter gewerteter Turniere. Turnierhistorie mit Disziplin, Platz und Punkten, klar bezeichnete Tandem-ELO-Änderungen. Freilose, kampflose Ergebnisse und manuelle Punkte zählen nicht als gespielte Partien. Klassik-ELO, Rapid-ELO, Blitz-ELO und DWZ bleiben reine externe/manuelle Stammdaten; Chess960-ELO wurde in Beta 15.1 nur gepflegt. Keine neue interne Elo-Berechnung in Beta 15.1.
- Beta 15.1 führte die Rollen ohne Schemaänderung ein.

## Beta 15 – Turnierformate, Turnierleitung und Wertungspreise

- Backend: Teilnehmer vor Runde 1 entfernen (ein vorhandenes festes Team wird aufgelöst; Spielerprofil bleibt). Nachmeldungen und Pausen vor/zwischen Runden auch in Tandem. Bei festen Teams werden beide Partner gemeinsam pausiert oder reaktiviert; neu gemeldete Personen müssen zu vollständigen Teams zugeordnet werden. Bereits gezogene Zufallsteams bleiben vor Runde 1 geschützt; zum Ergänzen die vorhandenen Teams entfernen. Nach Runde 1 können Nachmeldungen als neue feste Teams ergänzt werden, auch im Zufallsmodus. Fehlende Runden bringen keine Punkte. Bei Rundenturnieren werden nur noch nicht gespielte Begegnungen aktiver Teams neu eingeplant. Rundenanzahl kann sich dadurch ändern; spielfreie Teams erhalten keinen Punkt. Keine Neuberechnung abgeschlossener Paarungen.
- Einzelturniere: mit `tandem.correct` im Backend die Zuordnung aller bisherigen Personen einer Runde zu den Brettern (auch Freilos, falls vorhanden) korrigieren. Ergebnisse bleiben an Brett und Farbe; spätere Runden bleiben bei Schweizer- und Rundenturnieren unverändert. KO-Korrekturen aktualisieren eindeutig zuordenbare Qualifizierte in Folgerunden. Mehrfachzuordnung und veraltete Formulare werden abgewiesen. Manuelle Paarung: belegte Personen werden in den anderen Auswahlfeldern ausgeblendet und beim Löschen einer Auswahl wieder freigegeben.
- Punktbuchungen während des laufenden Turniers (Backend, `core.edit`), optional öffentliche Begründung; Korrekturbuchungen fließen in Punkte und Feinwertung ein, nicht in Elo-Berechnungen. Bei festen Teams werden persönliche Korrekturen zur Teamwertung addiert. Einzelne Buchungen bleiben mit Zeit und Benutzer-ID erhalten. Keine Änderung nach Turnierabschluss.
- Preise: 1–14 eindeutige Prioritätswerte, fünf optionale Wertungspreise mit inklusiver Obergrenze. Maßgeblich ist die Anmeldewertung: Tandem-ELO, Rapid-ELO, Blitz-ELO, Chess960-ELO oder bei Klassik DWZ bzw. ELO (wählbar). Wertungszahl 0 bedeutet unbekannt, also keine Berechtigung für Wertungspreise. Neue Einzelwertungszahlen manuell im Spielerprofil pflegen; alte Anmeldungen haben für neue Wertungsfelder zunächst 0. Alte DWZ/Tandem-ELO bleiben erhalten. Preisprioritäten öffentlich verborgen; sortiert weiterhin nach Priorität. Preisformular unter der Teilnehmeraufnahme. Bestehende gespeicherte Preise bleiben erhalten.
- Einzel-Rundenturnier: einmal jeder gegen jeden, optional zweimal mit vertauschten Farben. Bei ungerader Zahl spielfreie Runden ohne Punkte. Nachmeldungen und Pausen planen nur ausstehende Paarungen aktiver Teilnehmer neu. Automatische Planung; Korrekturen im Backend.
- Schweizer Doppelpartien: zwei Partien je Begegnung, mit Farbwechsel. Jede Partie zählt separat, ein Freilos zählt zwei Punkte. Manuelle Paarung und Korrektur beziehen sich auf die Begegnung; beide Partien werden konsistent gespeichert.
- Einzel-KO: Setzung nach Anmeldewertung, Zufall oder manuelle Paarung. Bei ungerader Zahl ein Freilos pro Runde (möglichst ohne Wiederholung). Optional zwei reguläre Partien mit Farbwechsel, deren Summe entscheidet. Remis bzw. Gleichstand erzeugt einzelne Stichkämpfe mit wechselnder Farbe bis zur Entscheidung; Doppelkampflos scheiden beide aus. Die Turnierleitung legt die Bedenkzeit der Stichkämpfe außerhalb der Komponente fest. Nur Qualifizierte und neu Gemeldete kommen in die nächste Runde; Pausierte überspringen sie nicht als Qualifizierte. KO-Platzierung nach erreichter Stufe, dann Punkten, Buchholz, Sonneborn-Berger; Sieger/-in steht auf Platz 1. Partien einschließlich Stichkämpfen zählen für die Punkte. Die Rundenzahl ergibt sich aus dem Teilnehmerfeld.
- KO-Korrekturen vor Abschluss: eindeutige Änderungen der Qualifizierten übertragen sich auf deren spätere Paarungen (Ergebnisse bleiben an Brett und Farbe). Eine historische Änderung, die einen neuen Stichkampf vor einer bestehenden Folgerunde, eine andere Zahl an Qualifizierten oder eine mehrdeutige Zuordnung erzwingt, wird transaktional abgewiesen. Keine automatische Löschung bereits gespielter Folgerunden.
- Additive Migration: vier neue Stammdatenfelder, vier zugehörige Anmeldewertungen und `point_adjustments`. Keine automatische Berechnung externer Einzelwertungszahlen. Externe Importe sind noch nicht implementiert. Die zusätzlichen Einzelturniermodi benötigen keine weiteren Datenbankfelder. Serien siehe `docs/superpowers/specs/2026-12-07-beta16-series.md`.

## Beta 14.1 – Bedienung, Darstellungsmodus und Paarungsbindung

- Spielerverwaltung im Backend: Liste über die volle Breite, kompakte Zeilen, Name und Kampfname in einer Spalte; in der Liste steht der Jahrgang, das vollständige Datum bleibt im aufklappbaren Bearbeitungsformular. Beim Bearbeiten ist das Formular automatisch geöffnet. Kleine Bildschirme dürfen weiterhin horizontal scrollen, damit keine Daten verborgen werden.
- Neue Turniere: Tandem standardmäßig nur Kampfname, Einzelturniere nur Name. Jede der drei Anzeigeoptionen bleibt wählbar; bestehende Turniere behalten ihre Einstellung.
- Teilnehmerauswahl und Teilnehmerliste im Backend zeigen Jahrgang und Geschlecht; diese Stammdaten bleiben aus der öffentlichen Ausgabe ausgeschlossen.
- Backend-Karten, Tabellen und Freilose übernehmen die Text- und Hintergrundfarben des Administratortemplates. Ergebnisbuttons behalten die Joomla-Farben. Optionale Browserprüfung der Komponenten-CSS mit `python3 tests/admin-theme.py` (Playwright und Chromium, kein echter Joomla-Integrationstest).
- Einzel-Schweizer: Die erste erfolgreich gespeicherte automatische Auslosung legt Schweizer oder Zufall für das Turnier fest. Der andere automatische Modus ist danach sowohl in der Oberfläche als auch serverseitig gesperrt. Manuelle Paarungen bleiben bei jeder auslosbaren Runde möglich und ändern die Festlegung nicht. Die bisherigen Prüfungen für Teilnehmer, Gegnerwiederholungen, Freilose, Rundenstand und Rechte gelten weiter. Ein zuerst manuell gepaartes Turnier bleibt bis zur ersten automatischen Auslosung ungebunden. Die manuelle Maske ist oben separat zugänglich; im Frontend verlinkt auch der untere Auslosungsbereich dorthin.
- Additive Migration: `automatic_pairing` in `#__tandem_tournaments`, zunächst leer. Bei bereits vor 14.1 ausgelosten Runden ist der automatische Modus nicht zuverlässig rekonstruierbar, daher legt die erste automatische Auslosung nach dem Update den Modus fest. Bereits gespeicherte Ergebnisse und Paarungen bleiben erhalten. Vor dem Update Datenbank sichern.

## Beta 14 – Schweizer Einzelturniere

- Vor jeder Runde können berechtigte Turnierleiter im Frontend (`tandem.pair`) und Backend (`core.edit` bei Backendzugang) Schweizer System, Zufall oder manuelle Paarung wählen. Zufall ignoriert Punkte und DWZ bei der Gegnerwahl, ist aber keine mathematisch gleichverteilte Stichprobe aller gültigen Paarungen. Keine Wiederholung früher ausgeloster Gegner, auch nicht bei kampflosen Partien (Vereinskonvention). Die manuelle Maske speichert Brettreihenfolge und Farben exakt wie eingegeben; sämtliche aktiven Teilnehmer müssen einmal vorkommen, bei ungerader Zahl mit einem Freilos. Kein Teilimport fehlerhafter Paarungen.
- Schweizer Vereinsmodus: Punktgruppen, obere gegen untere Hälfte als Präferenz, Farbausgleich, zwei gleiche Farben in Folge nach Möglichkeit nicht durch eine dritte ergänzen. Startfarbe per Zufall, abwechselnd pro Brett. Zuerst Suche nach farbverträglicher vollständiger Paarung, dann bei Bedarf gelockerte Farbregeln. Freilos mit einem Punkt: möglichst wenige bisherige Freilose oder volle kampflose Siege; im Schweizer Modus unter diesen zunächst niedrige Punktzahl/DWZ. Begrenzte Suche (25.000 Suchknoten je Pass), Fehlermeldung statt ungültiger Paarung. Keine offizielle FIDE-Zertifizierung; Feinwertungen ungespielter Partien bleiben bisherige Vereinsregel. Referenz: https://handbook.fide.com/chapter/C0401202507 und https://handbook.fide.com/chapter/C0403202602.
- Teilnehmerstatus nur für dieses Einzelturnier: Aktiv, pausiert, reaktiviert. Backend-Nachmeldungen vor oder zwischen noch auszulösenden Runden, mit 0 Punkten für verpasste Runden. Keine Änderung einer offenen Runde oder abgeschlossener Veranstaltung. Vergangene Partien, Punkte, Gegner und Freilose bleiben bestehen. Die bereits vorhandene Tabelle und Preislogik behalten alle registrierten Teilnehmer. Ein zuvor pausierter Teilnehmer bekommt bei Reaktivierung keinen Bonus für verpasste Runden. Bestehende Tandem-Modi bleiben unverändert. Nachmeldung speichert Eintrittsrunde.
- U-Jahrgangspreise: ausschließlich im angegebenen Jahr oder später geboren, einschließlich der Grenze. Die alte Richtungsauswahl entfällt. Alte `before`-Flags werden für noch offene Turniere nicht mehr beachtet; bereits gespeicherte Preisträger bleiben unverändert. Ü und Datenschutz wie Beta 13.2.
- Datenbank-Upgrade additiv: `tournament_active` (Standard 1), `entry_round` (Standard 1) in `#__tandem_tournament_players`. Vor Installation sichern. Keine Änderungen vorhandener Paarungen. Bei Nachmeldungen kann ein persönlicher Kampfname mit einem bisherigen generierten Alias kollidieren; die generierten Aliasse werden wie bisher neu berechnet.
- Frontend/Backend-Service- und Paarungstests: `php tests/rating-service.php`, `php tests/single-pairing.php`; vollständige Testsuite weiterhin `for t in tests/*.php; do php "$t" || exit 1; done`. KO, Rundenturnier und Doppelrunden wurden mit Beta 15 ergänzt. Turnierserien wurden in Beta 16 ergänzt.

## Beta 13.2 – Jahrgangsgrenzen und Geburtsdatum (historisch)

- Geburtsdatum optional im Backend; wenn bekannt, leitet es das Geburtsjahr ab. Bestehende Geburtsjahre bleiben unverändert, unbekannte Tage werden nicht erfunden. Keine öffentliche Ausgabe von Geburtsjahr oder Geburtsdatum.
- U-Preise: vierstelliger Jahrgang, einschließlich der Grenze. Pro Turnier kann die Richtung gewählt werden: bis einschließlich (früher geboren, Standard entsprechend Anforderung) oder ab einschließlich (später geboren, übliche Jugendwertung). Alte U-Altersgrenzen werden beim Lesen anhand des Turnierjahrs in die gleichwertige Ab-Jahrgangsgrenze umgerechnet (z. B. U12 in 2026 → ab 2015). Bereits eingefrorene Preisträger bleiben unverändert.
- Ü-Preise: vollendetes Mindestalter am eingetragenen Turniertag, einschließlich Geburtstag. Bei nur bekanntem Geburtsjahr wird der Preis nur vergeben, wenn das Alter sicher erreicht ist. Für 29. Februar gilt in Nichtschaltjahren der 1. März als Altersgrenze.
- Additive Migration: `birth_date DATE DEFAULT NULL`. Vor dem Update Datenbank sichern, ohne Deinstallation aktualisieren.

## Beta 13.1 – Preise und Bedienung (historisch)

- Spieler: Geburtsjahr (unbekannt = leer) und Geschlecht (weiblich, männlich, divers oder keine Angabe). Keine öffentliche Ausgabe dieser Stammdaten.
- Turnierart zuerst auswählen: Tandem oder Einzel; nur passende Disziplin-/Modusfelder werden angezeigt.
- Drei Namensanzeigen pro Turnier: Name + Kampfname, nur Kampfname, nur Name. Das historische Feld `nickname_only` kodiert 0/1/2. Das allgemeine Spielerverzeichnis bleibt unverändert.
- Preis-Punktwerte 1–10 müssen innerhalb eines Turniers eindeutig sein. Plätze 1–3 standardmäßig 10/9/8; optional drei U-, zwei Ü-Grenzen und beste Spielerin (0 = deaktiviert). U bedeutet strikt kleiner, Ü strikt größer als das Alter im Turnierjahr (Turnierjahr minus Geburtsjahr). Unbekannte Angaben berechtigen nicht zu den entsprechenden Sonderpreisen.
- Bei der endgültigen Auswertung werden Preise in absteigender Priorität vergeben, jeweils an die beste noch nicht ausgezeichnete qualifizierte Person. Platzpreise beginnen ab der entsprechenden Position in der stabilen individuellen Reihenfolge; bei festen Teams wird die Teamtabelle in einzelne Personen aufgelöst (Partner nach Spieler-ID). Bei vollständigem Gleichstand entscheidet die stabile Tabellenreihenfolge. Die sportliche Tabelle wird nicht geändert. Ein Preis ohne berechtigten Empfänger bleibt unvergeben. Die Gewinner werden beim Abschluss eingefroren; spätere Profiländerungen ändern sie nicht. Altturniere, die vor Beta 13.1 abgeschlossen wurden, werden nicht nachträglich bewertet.
- Unfertige Turniere können mit `core.delete` samt eigener Paarungen und Ergebnissen gelöscht werden; Spieler und fremde Turniere bleiben erhalten. Abgeschlossene Turniere oder Turniere mit Wertungshistorie sind geschützt.
- Frontend: zusätzliche nächste Runde am Ende der Paarungsliste; nur die jüngste Runde ist standardmäßig geöffnet.
- Upgrade erweitert das Schema additiv um `birth_year`, `gender`, `prize_config`, `prize_results`. Vor Installation Datenbank sichern, nicht deinstallieren.
- Test: `php tests/prizes.php` sowie Service- und Migrationstests.

## Beta 13 – Einzelspielerturniere (erste Ausbaustufe)

Neu: Wähle im Backend unter Turniere den Modus **Einzel – Schweizer System (Vereinsmodus)** und die Disziplin Klassisch, Rapid, Blitz oder Chess960. Die Teilnehmer werden wie bisher aus dem lokalen Spielerbestand ausgewählt. Die automatische Paarung berücksichtigt Punkte, vorhandene DWZ, bisherige Gegner, Freilose und Farbbalance; sie ist noch nicht FIDE-zertifiziert. Weiß/Schwarz werden in jeder Partie gespeichert. Ergebniscodes: 1:0, ½:½, 0:1, kampflose Siege und beidseitiges Nichtantreten. In dieser Ausbaustufe bleiben Einzelturniere ungewertet; es wird keine Tandem-Elo geändert. Freilose und kampflose Partien erhalten in dieser Beta keinen direkten Buchholz-/SB-Beitrag (vereinsinterne Übergangsregel). Finale Sperre und bisherige ACL gelten auch hier. Teilnehmer werden vor Turnierbeginn aufgenommen; Nachmeldungen und manuelle Paarungen sind noch nicht verfügbar.

Upgrade: Datenbank sichern und ZIP ohne Deinstallation einspielen. Der Installer ergänzt `discipline` (Standard `tandem`) und eine separate `single_games`-Tabelle. Alte Tandemturniere bleiben erhalten. Der sichtbare Name wurde geändert, die Joomla-Komponentenkennung bleibt bis zur finalen Neuinstallation `com_tandem`.

Roadmap: siehe [Design](docs/superpowers/specs/2026-12-06-club-chess-design.md) und [Implementierungsplan](docs/superpowers/plans/2026-12-06-single-games.md). Die offizielle externe FIDE/DSB-Wertungsdatenbank und automatische Downloads sind noch nicht implementiert. KO und Einzel-Rundenturniere sind seit Beta 15 verfügbar. Die bereitgestellte Swiss-Chess-LST/SWX-Datei wird nicht in das Paket aufgenommen. Die Datenquellen für den geplanten Import sind die offiziellen FIDE-Ratinglisten und DSB-CSV-Downloads.

## Beta 12 – endgültiger Turnierabschluss und Weihnachtskampfnamen

Ab dem endgültigen Turnierabschluss im Backend sind sämtliche Ergebnisse auch für Administratoren und Superuser gesperrt. Die Sperre gilt für gewertete, ungewertete und archivierte Turniere. Während des laufenden Turniers bleiben historische Ergebniskorrekturen mit `tandem.correct` möglich; bereits ausgeloste Paarungen können bei Einzelturnieren im Backend gezielt korrigiert werden. Vor dem endgültigen Abschluss werden alle Ergebnisse geprüft; nach dem Abschluss ist keine erneute Elo-Auswertung möglich.

Fehlende persönliche Kampfnamen werden in turnierbezogenen Frontend-Anzeigen durch eine pseudorandomisierte Zuordnung aus 80 weihnachtlichen Namen ersetzt. Mit aktivierter Option „Im Frontend nur Kampfnamen anzeigen“ erscheint ausschließlich der Kampfname, andernfalls der volle Name plus Kampfname. Die Zuordnung wird aus Turnier-ID, Spieler-ID und Teilnehmer-Snapshots berechnet und bleibt bei unverändertem Teilnehmerbestand stabil, auch nach erneutem Laden oder im Archiv. Eigene Kampfnamen haben Vorrang. Neu hinzugefügte Teilnehmer mit einem kollidierenden persönlichen Kampfnamen können die Zuordnung vor Turnierbeginn beeinflussen. Bei mehr als 80 benötigten Ersatznamen werden nummerierte Varianten verwendet. Zwischen Turnieren kann ein Name zufällig erneut auftreten. Die zentralen Spielerdaten werden nicht verändert. Keine zusätzliche Datenbankmigration gegenüber Beta 11.

Der Beta-11-Hotfix für die Joomla-Datenbankaufrufe bleibt enthalten.

## Installation

1. In Joomla als Administrator anmelden.
2. **System → Installieren → Erweiterungen** öffnen.
3. `MateMate_Chess_1.0.0-beta19.zip` hochladen.
4. Danach unter **Komponenten → Tandem-Turnierverwaltung** die Verwaltung öffnen.
5. Turnier öffnen und **Web freigeben** anklicken. Ein unveröffentlichtes Turnier bleibt für Gäste unsichtbar.
6. **Menüs → Main Menu → Neu → Menüeintragstyp → Tandem-Turnierverwaltung → Turnierübersicht** auswählen. Zugriff: Public (Öffentlich), Status: Veröffentlicht. Als Startseite markieren (Stern), falls das Turnierportal die Homepage sein soll. Weitere Menütypen: Einzelnes Turnier, Turnierarchiv, Spielerverzeichnis und Tandem-ELO-Rangliste. Einen bestehenden URL-Menüeintrag auf den neuen Typ umstellen, statt einen zweiten Eintrag anzulegen.
7. Optional eine Joomla-Benutzergruppe „Tandem-Turnierleitung“ als Untergruppe von Registered anlegen. Unter **Komponenten → Tandem-Turnierverwaltung → Optionen / Berechtigungen** gezielt **Ergebnisse melden** (`tandem.report`) und **Runden auslosen** (`tandem.pair`) erlauben. Keine Backend-Berechtigung nötig. Gästen und normalen Registrierten keine Schreibrechte erteilen.

Direktaufruf: `index.php?option=com_tandem&view=tournaments`. Für eine konkrete Veranstaltung: `index.php?option=com_tandem&view=tournament&id=1` (ID ersetzen). Vor dem Login HTTPS sicherstellen. Berechtigte Ergebnismelder können Ergebnisse der jüngsten Runde auch im Frontend korrigieren; der Turnierabschluss bleibt im Backend. Öffentlich sichtbare Spielerverzeichnisse umfassen den gesamten zentralen Spielerbestand einschließlich inaktiver Spieler; nur zur Veröffentlichung freigegebene Turniere werden in der öffentlichen Historie aufgeführt.

Die Komponente prüft die Mindestversion beim Installieren. Beim Deinstallieren bleiben die Tabellen bewusst erhalten, damit Spieler- und Turnierhistorien nicht versehentlich verloren gehen. Vor einer endgültigen Datenlöschung ist ein Datenbank-Backup nötig.

## Enthaltene Funktionen

- Zentrale, dauerhaft gespeicherte Spielerdatenbank mit Vorname, Nachname, Kampfname, DWZ und Tandem-ELO.
- Manuelle Pflege der DWZ und Tandem-ELO; Tandem-ELO-Änderungen werden historisiert.
- Spieler können gelöscht werden, solange sie keine Turnierhistorie besitzen; ansonsten werden sie deaktiviert.
- Teilnehmer werden aus dem zentralen Spielerbestand in ein Turnier übernommen; für Turniere werden historische Stammdaten-Snapshots gespeichert.
- Fünf Tandem-Modi: Schweizer System mit festen Teams, Rundenturnier mit festen Teams, Schweizer System mit zufälligen Teams, Rundenturnier mit zufälligen Teams und MonsterDYP.
- Schweizer Paarungen berücksichtigen Punkte, Wertungssaat und bisherige Gegner; Freilose werden mit einem Punkt gutgeschrieben und möglichst nicht mehrfach an dasselbe Team vergeben.
- Rundenturniere erzeugen `Anzahl Teams − 1` Runden und verlangen eine gerade Teamzahl.
- MonsterDYP paart in Runde 1 den höchsten mit dem niedrigsten Tandem-ELO-Wert. In späteren Runden werden möglichst unterschiedliche Punktestände als Partner zusammengeführt. Partnerwiederholungen werden verhindert. Außerdem darf dieselbe Vierergruppe nicht erneut gegeneinander antreten, auch wenn sie in einer späteren Runde anders zu Partnerteams kombiniert würde. Wenn keine vollständige neue Partner- und Gegnerkombination ohne Wiederholungen mehr möglich ist, wird keine Runde erzeugt.
- Pro Begegnung gibt es zwei Bretter mit gegensätzlicher Farbverteilung. Die Sitzplätze werden vor Ort gewählt: Team 2 (rechts) entscheidet zuerst, Team 1 (links) anschließend. Die Reihenfolge der Namen ist keine Brett- oder Farbzuweisung. Bei der Ergebnismeldung genügt ein Klick auf „Team 1 gewinnt“ oder „Team 2 gewinnt“. Weder Sitzwahl noch entscheidendes Brett werden erfasst. Der Sieg auf einem Brett entscheidet die Tandembegegnung; Remis-Eingaben sind nicht vorgesehen. Normale Ergebnismelder dürfen nur die jüngste, nicht abgeschlossene Turnierrunde ändern. Die getrennte Berechtigung `tandem.correct` erlaubt nachträgliche Korrekturen; bestehende Paarungen bleiben unverändert.
- Rangfolge nach Punkten, Buchholz und Sonneborn-Berger.
- Gewertete und ungewertete Turniere; OpenSkill und Glicko-2 sowie Unterstützung für bestehende K-Faktor-Turniere.
- Öffentliche Turnierlisten, Teilnehmerlisten, Turniertabellen, Paarungen, Ergebnisanzeige, Spielerverzeichnis und Elo-Rangliste mit verlinkten Profilen.
- Native Joomla-Menütypen und eigener SEF-Router.
- Frontend-Rundenauslosung mit eigener Berechtigung und Prüfung des Rundenstands.
- Ergebnismeldung nur für angemeldete Benutzer, denen die Joomla-Berechtigung `tandem.report` zugewiesen wurde.
- Spielerprofile mit aktueller und höchster Tandem-ELO, gewerteten Begegnungen, Siegen/Niederlagen, Unsicherheit, Wertungsstatus, Wertungsverlauf, Turnierplatzierungen, Tandem-ELO-Änderungen und Teamkollegen.
- Archivansicht getrennt von aktuellen Turnieren; veröffentlichte archivierte Turniere bleiben in Spielerprofilen sichtbar.
- Veröffentlichung und Archivierung sind voneinander unabhängige Einstellungen.

## Betriebshinweise

### Feste Teams

Bei festen Modi müssen alle Turnierteilnehmer genau einem Team zugeordnet sein. Teamnamen sind optional. Teamzuordnung und Teamnamen können bis zur Erzeugung der ersten Runde bearbeitet werden.

### Zufällige Teams

Die zufälligen Teams können in der Turnierverwaltung vor der ersten Runde erzeugt werden. Anschließend lassen sich optionale Teamnamen pflegen. Die Komponente kann die Zufallszuordnung ersatzweise beim Erzeugen der ersten Runde anlegen. Nach der Auslosung ist die Teilnehmerliste gesperrt; für Änderungen müssen zunächst alle zufälligen Teams entfernt und danach die Teilnehmer angepasst werden.

### Rundenturniere

Die gewünschte Formel `Teams − 1` ergibt bei einem vollständigen Rundenturnier nur für eine gerade Teamzahl eine Runde pro Gegner. Deshalb weist die Komponente ungerade Teamzahlen zurück.

### MonsterDYP

MonsterDYP unterstützt jede Teilnehmerzahl ab vier. Pro Runde werden so viele vollständige Vierergruppen wie möglich gebildet; die übrigen 0–3 Spieler erhalten je ein individuelles Freilos (1 Punkt, keine Elo, keine gewertete Begegnung, kein direkter Buchholz-/Sonneborn-Berger-Beitrag). Die Anzahl bisheriger Freilose hat Vorrang, danach werden niedrigere Punktzahl und niedrigere Elo bevorzugt. Die Suche prüft alternative gleich faire Freilosgruppen, wenn keine legalen Partner/Gegner gefunden werden. Eine Runde wird verweigert, wenn unter den Regeln und innerhalb der Suchgrenzen keine gültige Paarung gefunden wird.

### Historische Tandem-ELO

Ältere Turniere behalten ihre gespeicherte automatische oder feste K-Faktor-Regel. Bei der automatischen Regel galten standardmäßig K = 40 für 0–29, 24 für 30–99 und 16 ab 100 Begegnungen. Die Erwartung basiert auf den Teamdurchschnitten bei Anmeldung. Für neue Wertungsturniere gelten die [Modelle ab Beta 16.3](docs/wertungsmodelle.md).

### Update von Beta 1–4

Vor dem Update die Datenbank sichern und das neue Installations-ZIP direkt über die Joomla-Erweiterungsinstallation einspielen, **nicht deinstallieren**. Beta 5 ergänzt zwei Spalten (`rating_mode`, `rating_policy`) in der Turniertabelle über eine wiederholbare Installer-Migration. Sie verändert keine vorhandenen Wertungszahlen oder historischen Ergebnisse. Bereits vorhandene Turniere behalten ihren festen K-Faktor. Ein noch nicht gestartetes älteres Turnier kann in seiner Detailansicht unter Wertungsmodus auf **Gewertet** (automatisch) oder **Ungewertet** umgestellt werden. Nach der ersten Runde bleibt der bisherige Modus erhalten.

## Update von Beta 5

Beta 7 direkt als ZIP über die Joomla-Erweiterungsinstallation einspielen, nicht deinstallieren. Vorher Datenbank sichern. Die additive, wiederholbare Migration legt die Tabelle für individuelle Freilose an; alte Daten und Teamfreilose bleiben erhalten. Die Beta-5-Migration bleibt für ältere Installationen erhalten. Menüpunkt auf den nativen Menütyp umstellen. Joomla-Cache bei Bedarf leeren.

## Update von Beta 8

Beta 9 benötigt keine neue Datenbankmigration. Das nullable Altfeld `deciding_board` bleibt aus Kompatibilitätsgründen erhalten. Alte Brettangaben werden nicht angezeigt, bleiben aber bei unveränderten Ergebnissen erhalten. Neue oder korrigierte Ergebnisse speichern keine Brettnummer. In Beta 9 war die Korrektur für berechtigte Ergebnismelder nur in der jüngsten Runde möglich, solange das Turnier nicht abgeschlossen war. Der Server vergleicht den erwarteten mit dem gespeicherten Sieger, um abweichende veraltete Eingaben abzuweisen.

## Update von Beta 9: Namensanzeige und historische Korrekturen

Vorher Datenbank sichern, ZIP über die Erweiterungsinstallation einspielen und nicht deinstallieren. Die additive Migration ergänzt `nickname_only` (Standard 0), alte Daten bleiben erhalten. Bei der Turniererstellung oder in der bestehenden Turnierdetailansicht „Im Frontend nur Kampfnamen anzeigen“ wählen und ggf. „Namensanzeige speichern“. Die Einstellung wirkt auf Teilnehmer, Tabelle, Paarungen, Sieger, Freilose und Mitspielerangaben zur jeweiligen Veranstaltung. Ohne Kampfname erscheint ab Beta 12 ein turnierbezogener Weihnachtskampfname. Teamnamen und direkte Spielerprofil-Links werden in diesem Modus auf der Turnierseite unterdrückt. Das allgemeine Spielerverzeichnis und die Elo-Rangliste bleiben unverändert; dies ist keine Anonymisierung der Datenbank oder der gesamten Webseite.

Unter **Optionen / Berechtigungen** gibt es die separate Aktion **Ältere Ergebnisse korrigieren** (`tandem.correct`). Joomla-Superuser haben sie inhärent; bei der Einführung wird die unveränderte Standardgruppe Administrator (ID 7, Titel Administrator) explizit berechtigt. Abweichend benannte Administratorgruppen bitte manuell berechtigen. Andere Gruppen haben das Recht nur bei entsprechender ACL-Freigabe. Routineupdates setzen eine einmal entzogene Berechtigung nicht zurück. `tandem.report` bleibt für die jüngste laufende Runde zuständig. Beide Aktionen prüfen CSRF, Zugehörigkeit, Berechtigung und den erwarteten bisherigen Sieger; im Frontend muss das Turnier veröffentlicht sein.

Ältere Ergebnisse laufender Turniere sind mit dem Recht `tandem.correct` korrigierbar. Punkte, Buchholz, Sonneborn-Berger und Platzierungen werden aus den korrigierten Ergebnissen neu berechnet. Bereits ausgeloste Runden und Freilose werden nicht rückwirkend geändert; die nächste Auslosung verwendet die korrigierten Punkte. Ab Beta 12 sind abgeschlossene Turniere ausnahmslos gesperrt, auch wenn sie ungewertet oder archiviert sind. Die bisherige rückwirkende Elo-Korrektur ist entfernt.

## Teststatus / bekannte Einschränkung

Die algorithmischen Hilfsklassen sind ohne Joomla-Abhängigkeit testbar. `php tests/run.php` prüft Rundenturnierpläne, Swiss-Paarungen, Freilose, MonsterDYP-Partner- und Gegnerwiederholungen, Ergebnissperren, Teilnehmer-Sperren nach Zufallsauslosung sowie Tandem-ELO-Grundformeln. `php tests/provider-smoke.php` prüft zusätzlich, dass der Joomla-Service-Provider den Namespace so an die Joomla-Fabriken übergibt, wie es Joomla 6 erwartet. `php tests/controller-output-smoke.php` schützt vor dem in Beta 2 aufgetretenen leeren Komponenten-Ausgabebereich.

Beta 16 ist eine Testversion. Der [Testbericht](docs/beta16-testbericht.md) enthält die geprüften Joomla-Versionen und die Grenzen der Testabdeckung. Die [fachlichen Entscheidungen](docs/beta16-entscheidungen.md) halten offene Fragen und die aktuellen Wertungsregeln fest.

Beta-6-Tests: `php tests/site-routing.php` prüft Menüauswahl und SEF-Roundtrips; `php tests/rating-service.php` enthält zusätzlich öffentliche Controller-/ACL-/Rundenauslosungs- und Renderer-Tests. Der Live-Serverfehler konnte ohne dessen Fehlerdetails nicht reproduziert werden.

Neue Beta-5-Tests: `php tests/rating-policy.php` prüft die individuellen K-Faktoren, Grenzen, Erwartungswerte und Wertungsmodi. `php tests/rating-migration.php` prüft die Installer-Migration mit Test-Double. `php tests/rating-service.php` führt die echte Service- und Renderer-Logik mit einer Joomla-API-Testumgebung und einer In-Memory-SQLite-Datenbank aus (benötigt `python3` und `proc_open`). Die MySQL-DDL wird hierfür übersetzt und `FOR UPDATE` für SQLite entfernt; InnoDB-Sperren werden damit **nicht** getestet. Gesamtsuite: `for test in tests/*.php; do php "$test" || exit 1; done`.

## Beta 4 – Fehlerkorrekturen und Review

- Anzeige aller Tandem-Elo-Werte und Änderungen in ganzen Punkten; die Datenbank behält ihre Genauigkeit von zwei Nachkommastellen. In Eingabefeldern werden nur überflüssige Nullen entfernt. Ein angezeigter, gerundeter Änderungswert kann um einen Punkt von der Differenz zweier separat gerundeter Werte abweichen.
- Gut sichtbare primäre und Lösch-Schaltflächen auch in der dunklen Administrationsoberfläche.
- Administratoraktionen werden zusätzlich zu `core.manage` einzeln nach `core.create`, `core.edit` oder `core.delete` geprüft. Turnieraktionen außer dem Anlegen gelten als Bearbeiten. Nicht veröffentlichte Turniere akzeptieren keine öffentlichen Ergebnismeldungen.
- Alternative Freilosvergabe bei blockierten Swiss-Paarungen; MonsterDYP untersucht bis zu 250 alternative vollständige Partnerkombinationen (zusätzlich begrenzte rekursive Suche), falls die bevorzugte Kombination keine wiederholungsfreien Gegner zulässt.
- Bei Swiss und MonsterDYP lässt sich die Rundenzahl vor und während des Turniers ausdrücklich anpassen, aber nicht unter die Zahl bereits erzeugter Runden. Vor der ersten Runde wird eine offensichtlich unmögliche Rundenzahl abgewiesen. Bei vier MonsterDYP-Spielern ist aufgrund der strikten Vierergruppen-Regel nur eine Runde möglich. Weitere Einschränkungen können sich aus bisherigen Paarungen ergeben.
- Neue Tests: `php tests/review-regressions.php` und `php tests/player-render-smoke.php` (echter Renderer mit Test-Doubles, keine echte Joomla-Datenbank).

**Update von Beta 3:** Installations-ZIP direkt über die Joomla-Erweiterungsinstallation einspielen, nicht deinstallieren. Keine Schemaänderung erforderlich; vorhandene Datensätze bleiben erhalten.

## Beta 3 – Fehlerkorrektur

Die Backend- und Frontend-Controller geben das gerenderte HTML jetzt direkt aus. Joomla fängt diese Ausgabe beim Dispatch der Komponente ab. In Beta 2 wurde der Inhalt lediglich in den Dokumentpuffer geschrieben, wodurch die Komponentenansichten leer blieben. Regressionstest: `php tests/controller-output-smoke.php`.

## Beta 7: Startprüfung

Vor der ersten Runde prüfen Backend, Frontend und Service, ob genügend Spieler bzw. vollständige Teams vorhanden sind und die gewünschte Rundenzahl die mathematische Obergrenze überschreitet. MonsterDYP: Pro Runde sind m = floor(N/4) Begegnungen mit je zwei neuen Partnerpaaren und einer neuen Vierergruppe erforderlich. Die Obergrenze ist min(floor(N(N−1)/(4m)), floor(C(N,4)/m)). Sie ist keine Garantie für jede mögliche dynamische Paarungsfolge; auch die Freilosrotation und die bisherigen Paarungen können eine spätere Runde unmöglich machen. Der Algorithmus sucht begrenzt und bricht ohne Teilrunde ab, wenn keine zulässige Kombination gefunden wird. Die Turnierleitung kann die Rundenzahl im Backend reduzieren oder vor dem Start weitere Teilnehmer hinzufügen; keine automatische Änderung der Turnierregeln.
