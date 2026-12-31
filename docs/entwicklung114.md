# MateMate Chess 1.1.4 · Entwicklungs- und Prüfbericht

**Einsatzbereich** ist eine isolierte Testinstallation. Der produktive Stand bleibt 1.1.0. [Manuelle Abnahme](abnahme-1.1.4.md) · [Arbeitsliste](status114.md) · [Änderungen](https://github.com/qhorinhalbhand/matemate-chess/pull/136)

## Ausgangslage und Ursache

Basis war 1.1.3 aus PR #131, Commit 0cfb5c7. Der Praxistest wurde beim ersten Mannschaftsturnier abgebrochen. Die in 1.1.3 geprüfte Kaderpflege im Backend erfasste den Weg über die normale Frontend-Turnierleitung unzureichend. Die Reproduktion mit 16 markierten Spielern gelang. Die Frontend-Verzweigung öffnete für Mannschaften die Oberfläche fester Tandempaare. Der gemeinsame Aufnahmedienst wies das Format bei der Datenbanksperre ab. Die allgemeine Meldung zur Turnierart lenkte vom tatsächlichen Fehler ab. Auch der alte Anspruch an eine umfassende Abnahme aller Ansichten war damit nicht belegt.

## A bis I · Stand und Grenzen

| Paket | Umgesetzt | Grenzen der Abnahme |
|---|---|---|
| A | Gemeinsames Mannschaftspanel in beiden Bereichen, breitere Auswahl, Fokus und Dunkeldarstellung, spezifische Hinweise bei leerem Kader, Doppelzuordnung und offenen Ergebnissen | Nicht jede Fehlermeldung und jeder Kontrast in Fremdtemplates geprüft |
| B | Gemeinsamer Einstieg, System, Bretter, Gruppen, Farben, Sitzvorschau, Uhrzeit, Ort, Funktionsträger, Preise, Termin, Serie und Veröffentlichung. Wechselnde Tandempartner bleiben getrennt. | Ungewerteter Modus. Vollständige Vorlagenübernahme und jede Kombination nachträglicher Bearbeitung offen |
| C | Turnierpool, Mehrfachaufnahme, Bestands- und Katalogsuche, Gäste, freie und zugeordnete Spieler, Stamm/Ersatz, manuelle Kader und Kopien, Vorschau und asynchrone Übernahme | Automatik vor dem ersten Kader. Keine automatische Optimierung bereits fixierter Teilkader. Vorjahresübernahme über bestehende Kader, kein allgemeiner Import beliebiger Turniere |
| D | Öffentliche Übersicht und Details, Veröffentlichung ohne Teilnehmer, Kalendereintrag, Kader, Paarungen, Tabellen und Archiv. Sportliche Panels sind auch Grundlage der Projektion. | Nicht jede Druck-, Export-, Preis- und Beameransicht mit jeder Mannschaftsvariante geprüft |
| E | Themen, Suche, Sammelpflege, Mehrfachzuordnung, Aktivierung, Vergabe, Sperren, Neuauslosung und Rückkehr zum Profil | Themenwahl bei der Anlage. Keine vollständige Übertragung aller neuen Vorgaben in ältere Vorlagen. Sprachliche Qualität der generierten Wortspiele redaktionell prüfen |
| F | Getrennte Themen und optionale individuelle Namen für Mannschaften und passende feste Paare. Lock, Zufall, manuelle Änderung, Originalbezeichnung und Kollisionsprüfung | Zusatzanzeige der Spieler im öffentlichen Mannschaftskader. Keine durchgehende Prüfung aller Tandem-, Projektions- und Druckvarianten. Genehmigte Anmeldewünsche werden nicht automatisch in sportliche Datensätze übertragen |
| G | Einzelwertung als Standard, Teamwertung bei Neuanlage, Serienidentität, Kaderkopie, Regeln, explizite Verknüpfung, Mehrfachzuordnung, Wiederverwendung des Punkteschlüssels | Kein nachträglicher Wechsel der Wertungseinheit. Mehrere reale Spieltage mit wechselnden Kadern und allen Bonus- und Streichkombinationen noch abnehmen |
| H | Gemeinsamer interner Anmeldekern für Turniere und eigenständige Termine, Gruppen, Kontingent, Warteliste, Begleitung, Bestätigung, Prüfstatus, Einwilligung, Namensfreigabe und Testmail | Mitgliedsgruppe ist eine organisatorische Auswahl ohne automatischen Mitgliedsnachweis. Anwesenheit und Startlistenübernahme sind Vermerke. Keine vollständige Teammitgliedererfassung, kein automatischer Versand bei Absage oder Terminverschiebung und keine vollständige Vorlagenbindung. Öffentliche Formulare sind später vorgesehen |
| I | Reale Browserläufe, Joomla- und MySQL-Prüfungen, gleichzeitige Anfragen, isolierte Lastmessung, Layoutprüfungen und Regressionen | Getrennte Vereinsabnahme ausstehend. Umfassende komponentenweite Last- und Ausfallprüfung für 1.1.7 |

## Sportliche Regeln und Speicherung

Die Aufnahme schreibt zuerst die bestehenden Teilnehmer-Snapshots. Der Kader verweist auf Spielerkennungen. Pro Runde bleibt die Besetzung der Begegnung erhalten. Bei der automatischen Bildung werden die aktiven Spieler nach ihrer gespeicherten Setzzahl absteigend sortiert. Bei vier Mannschaften gehen die ersten vier Plätze an 1, 2, 3, 4 und die nächsten vier an 4, 3, 2, 1. Der Wechsel wiederholt sich. Nicht bewertete Spieler mit Wert null stehen hinten und gehen nicht in das angezeigte Mittel ein. Die Zufallsvariante mischt dieselben Spieler vor der Verteilung. Ein Rest führt zu unterschiedlich großen Kadern. Die Vorschau lässt sich vor der Übernahme wiederholen. Danach ist die manuelle Korrektur möglich.

Die Namensbibliothek enthält **1.200 eindeutige Einträge**. Weihnachtszeit, Halloween, Silvester, Ostern, Frühling, Sommer, Herbst, Winter, Karneval und Allgemeines Schach enthalten jeweils 120 Namen. Die Weihnachtsliste erhält die bisherigen 80 Vorschläge. Der Katalog wird einmal angelegt. Profilnamen werden standardmäßig bevorzugt, fehlende Namen aus aktiven Themen gezogen. Nummerierte Varianten sind bei Erschöpfung optional. Der frühere deterministische Algorithmus initialisiert bestehende reine Kampfnamenturniere. Manuelle Vergaben und Fixierungen gehören zur jeweiligen Veranstaltung.

Die Einzelserie wertet jede eingesetzte Person pro Turnier höchstens einmal. Ein tatsächlich eingesetzter Ersatz zählt. Ein reines Freilos und beiderseitiger Nichtantritt zählen nicht als Einsatz. Bei einseitigem kampflosem Ergebnis zählt nur die angetretene Seite. Die Teamserie wertet ausschließlich zugeordnete Serienkennungen. Kader können frei, mit einem Stammspieler, mindestens halbem Stamm, nur mit registrierten Spielern oder fest besetzt sein. Eine Ausnahme bindet sich an die geprüfte Besetzung. Nach einer Gruppenphase belegen Ausgeschiedene gemeinsame Plätze hinter den Finalisten. Die Serienwertung erzeugt keine weiteren Ratingbuchungen.

Die Tabellen für Namen, Serienteams und Voranmeldungen sind in [Technik](technical.md) beschrieben. Teilnehmer, Turnier, Kalender, Spielerprofil, Vereinsmitglied und Joomla-Konto bleiben getrennte Objekte.

## Mail und Warteliste

Die Voranmeldung ist zunächst aus, Verifikation voreingestellt und Freigabe manuell. Im Joomla-Backend zuerst den globalen Mailversand und in den Komponentenoptionen den Testempfänger einstellen. Das System benötigt keine zusätzlichen SMTP-Zugangsdaten. Die Kapazität zählt je Spieler, festem Paar, Mannschaft oder Person samt Begleitung. Unbestätigte E-Mails blockieren keinen Platz. Gültige Einträge erhalten eine Reihenfolge. Eine größere Gruppe wird beim automatischen Nachrücken nicht übersprungen.

Die Bestätigungsseite erfordert eine ausdrückliche POST-Aktion mit Joomla-Token. Die Bestätigung gilt 24 Stunden. Erneuter Versand rotiert die Schlüssel. Ein GET verändert die Anmeldung nicht. Statusmails sind optional. Fehler nach dem Datenbank-Commit werden gemeldet. Die Verifikation benötigt keinen Cronjob. Zugangsdaten, Anmeldelinks und personenbezogene Protokolle nicht in Issues aufnehmen.

## Nachweise nach Testart

**Grafische Oberfläche, automatisiert mit Chromium.** Lokales Joomla 6.2.2, PHP 8.5.14, MySQL 8.4.10, synthetische Spieler, Superuser und abgemeldeter Gast. Die tatsächliche Vereinsabnahme steht aus.

- Auf dem frisch installierten Paket 100 synthetische Spieler zusätzlich angelegt. Der erste Browserlauf wurde beim Login durch ERR_NETWORK_IO_SUSPENDED unterbrochen. Der vollständige Wiederholungslauf erstellte „PSV Mannschaftsturnier 2027“ mit vier Brettern, 5+3, 02.01.2027, 18:30 Uhr. Gastliste, Detail und Kalendereintrag geprüft. 16 Spieler in einem Vorgang aufgenommen, freie Spieler und Teamfilter geprüft, Zufallsvorschau mit 16 eindeutigen Spielern erzeugt und ausgeglichene Aufstellung übernommen. Vier zufällige Teamnamen, Umbenennung in „PSV Duisburg“ und Fixierung geprüft.
- Drei Runden zu acht Weißsiegen über die reguläre Ergebniseingabe, sechs Begegnungen zu 2 zu 2, je Team 3 MP und 6 BP. Teilnehmeraufnahme, Kaderübernahme und einzelne Ergebnisse ohne Dokumentwechsel. Rundenwechsel und Abschluss benötigen Navigation. Archiv und öffentliche Abschlusstabelle geprüft. Anschließend auf derselben Installation in zwei Serien verknüpft. Öffentlich 16 Einzel- und vier Teamplatzierungen mit je 15 Punkten.
- Auf der Entwicklungskopie zusätzlich eine Mannschaft ohne Spieler, vier manuelle Kader und die Auslosung der ersten acht Brettpartien geprüft. Einzelne Aliase geändert, fixiert, neu ausgelost und nach Neuladen geprüft. Voranmeldung mit einem Platz, Warteliste, Rücknahme und automatischem Nachrücken. Joomla-Testmail ausschließlich an einen lokalen Testempfänger. GET, Bestätigungs-POST, Rücknahme und Wiederholungsversuche geprüft.
- Editor, Pool, Runde, Backenddetail, Serie und Katalog bei 375, 768, 1366 und 1920 Pixeln hell und dunkel geometrisch geprüft. Bei 1920 Pixeln standen im Frontend 986 Pixel zur Verfügung. Bei 375 Pixeln scrollte die Auswahltabelle intern um 212 Pixel. Ein Überlauf von 48 Pixeln im Backend bei 768 Pixeln wurde korrigiert. Die Filterprüfung bestand anschließend zwischen 320 und 1920 Pixeln. Geometrie allein belegt keine vollständige Barrierefreiheit.

**Automatisierte Integration.** Separate Neuinstallation, Direktupdate vom veröffentlichten Paket 1.1.0 mit synthetischen Bestandsdaten und Wiederinstallation derselben ZIP. Die 38 Zeilen des lokalen Vergleichs einschließlich Kompatibilitätsstatus und Prüfsummen der bisherigen Tabellen blieben gleich. Das Joomla-Kompatibilitätsplugin blieb deaktiviert. Die Anmeldung über zwei lokale PHP-Prozesse gegen dieselbe MySQL-Datenbank ließ bei Limit 1 genau eine von zwei konkurrierenden Anmeldungen und nach Freigabe des Platzes genau eine von zwei konkurrierenden Genehmigungen zu. Die andere Sitzung erhielt einen Revisionskonflikt.

**Isolierte Funktionstests.** formation114, aliases114, series114 und signup114 prüfen unter anderem Mehrfachzuordnungen, Eindeutigkeit, Überlauf der Namen, tatsächliche Einsätze, Freilose, feste Besetzung, Gruppenränge, Ablauf, Wiederholung, Namensfreigabe und Gruppenlimits. Ältere Regressionstests verwenden teilweise Joomla- und Datenbankattrappen.

**Simulation.** signup-load114 simulierte 32, 100, 500 und 1.000 Anmeldungen mit anschließender Rücknahme der jeweils ersten Hälfte. Ein lokaler Durchlauf dauerte rund 3, 12, 122 und 539 Millisekunden. Ohne Netzwerk, Datenbank oder E-Mail. Das ist keine Aussage zur Antwortzeit des Testservers.

**Nur statisch geprüft oder offen.** Eingeschränkte Rollen in allen neuen Formularen, alte Fremdsicherungen, Mehrfachserien über ganze Saisons, tatsächlicher DSB/FIDE-Abruf im Mannschaftsmodus, Ausfall des produktiven Mailservers, Verbindungsabbrüche bei paralleler Ergebniseingabe, jede Projektions- und Druckvariante sowie fremde Joomla-Templates. Vor Stable separat abnehmen. Die öffentliche Turnieranmeldung 1.1.5 und die allgemeine Anmeldung 1.1.6 wurden nicht begonnen.

## GitHub und Paket

[Meilenstein 1.1.4](https://github.com/qhorinhalbhand/matemate-chess/milestone/16) mit #114, #115 und den Ergänzungen #132 bis #135. Die offenen Befunde zu #46 und #113 bleiben nachvollziehbar. #130 bleibt für die abschließende Prüfung in 1.1.7. Wichtige Entwicklungsstände sind e3ef92a für die Aufnahme, e026190 für die Verteilung, e27550e für Anmeldungen, 1bcc93d für die Namensbibliothek, 7b46d4d für Serien, 21b455b für die Integrationskorrekturen und 014f08e für Poolfilter und Gruppenwertung.

[Vorabversion](https://github.com/qhorinhalbhand/matemate-chess/releases/tag/v1.1.4) · [Installationspaket](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.4/MateMate_Chess_1.1.4.zip) · [Prüfsumme](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.4/MateMate_Chess_1.1.4.zip.sha256)

SHA-256 `dca76204a24d50e8d07809594d8b36e3e1d4868e154d4c7252c4e5de085ad875`
