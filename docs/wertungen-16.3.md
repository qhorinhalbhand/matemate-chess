# Betrieb und Migration für Beta 16.3

## Installation

1. Datenbank und Dateien gemeinsam sichern. Das Update zuerst auf einer Kopie durchführen und während der Installation keine Turniere bearbeiten.
2. Das Installationsarchiv mit tandem.xml im Stammverzeichnis über die Joomla-Erweiterungsinstallation einspielen. Bei einem Update die bestehende Komponente installiert lassen.
3. Unter Komponenten → Turnierverwaltung die Spielerverwaltung, ein abgeschlossenes Turnier und eine Serie mit der Sicherung vergleichen. Für jede Person müssen zwei Zeilen in #__tandem_ratings vorhanden sein.
4. Eine neue gewertete Veranstaltung in der Testumgebung auslosen, Ergebnisse melden und abschließen. Erst nach Abschluss sollen die neuen Werte in der Rangliste erscheinen.
5. Bei einem notwendigen Rücksprung Dateien und Datenbank aus derselben Sicherung wiederherstellen. Eine ältere Komponentenversion kann offene moderne Wertungen nicht zuverlässig verarbeiten.

PHP 8.3, Joomla und MySQL/MariaDB mit InnoDB genügen. Die Python-Referenz und Playwright dienen ausschließlich der Entwicklung. Das Paket enthält die MIT-Lizenz von OpenSkill.py 6.2.0. Der Glicko-2-Code setzt die [veröffentlichte Spezifikation](https://www.glicko.net/glicko/glicko2.pdf) selbständig um. Siehe [Mathematik](wertungsmodelle.md).

## Datenmodell

Das Installationsschema und die Update-Datei 1.0.0-beta16.3.sql erzeugen dieselben vier zusätzlichen InnoDB-Tabellen. Die Spalten mit JSON enthalten numerische Modellwerte in PHP-Double-Genauigkeit. Das kompatible Spielerfeld für Tandem bleibt bei zwei Nachkommastellen, das ältere Chess960-Feld bei ganzen Punkten. Die Berechnung verwendet die gespeicherten Modellzustände.

| Tabelle mit Joomla-Präfix | Inhalt |
| --- | --- |
| tandem_ratings | Ein Datensatz je Person und Verfahren. model enthält Wertung, Unsicherheit, μ und σ bzw. RD und Volatilität, Anzahl, Initialisierung, letzte Partie, Aktualisierung und Zeitanker. revision identifiziert Änderungen, reserved das laufende Turnier oder 0. |
| tandem_rating_starts | Je Turnier und Person genau ein Startzustand einschließlich Inaktivitätszuschlag, Revision und unveränderlicher Konfiguration. |
| tandem_model_history | Eingangs- und Endzustand, Differenz, Spielzahl, Algorithmusversion, Einstellungen und Zeit. Manuelle Änderungen haben keine Turnier-ID. |
| tandem_predictions | Pro Tandembegegnung Turnier, Runde, Match-ID, Meldezeit und zwei Wahrscheinlichkeiten. details enthält Mannschaften als Spieler-IDs, Gewinner, Vorher-/Nachherzustände, Konfiguration, Datum, Format und ggf. Bedenkzeit. |

Die bisherige Historie bleibt vorhanden. Der Modus des Turniers unterscheidet feste und automatische K-Faktoren. Neue Tandemabschlüsse schreiben zusätzlich eine kompatible Projektion für bestehende Diagramme. Die genaue moderne Historie ist für statistische Zwecke maßgeblich. Projektion und Modellverlauf nicht als zwei Turniere zählen.

Beim Installationsabschluss werden nur fehlende Zustände ergänzt. Vorhandene Zahlen bleiben erhalten. Eine bisherige Chess960-Null steht für fehlende Wertung und liefert einen Modellstart von 1500. Bestehende Anmeldungen bleiben unverändert. Tatsächlich gewertete Tandembegegnungen aus abgeschlossenen K-Turnieren zählen weiter. Die letzte gespeicherte Ergebniszeit wird übernommen, sofern vorhanden. Alte Spiele werden nicht nachgerechnet. Für alte K-Turniere gibt es daher keine nachträglich erfundenen Wahrscheinlichkeiten oder Unsicherheitsverläufe.

## Turnierbetrieb und Schutz vor Konflikten

- Eine neue Veranstaltung kann gewertet oder ungewertet sein. Nur Tandem und Chess960 aktualisieren lokale Modelle. Für klassische Schweizer und KO-Auslosungen wird DWZ oder klassische ELO gespeichert. Blitz und Rapid nutzen die zugehörigen externen Anmeldewerte. Wertungspreise haben ihre eigene bisherige Datenquelle.
- Die erste erfolgreiche Auslosung reserviert die betreffende Wertung aller gemeldeten Personen, auch bei einer Pause. Nachmeldungen erhalten den aktuellen eigenen Stand und die bereits festgeschriebenen Turnierparameter. Eine gescheiterte Auslosung wird zurückgerollt.
- Die Reservierung sperrt weitere gewertete Starts mit derselben Person im selben Modell sowie manuelle Änderungen dieser Wertung. Andere Disziplinen und ungewertete Veranstaltungen bleiben möglich. Bei Terminkollisionen das erste Turnier abschließen oder den zweiten Start verschieben. Ein berechtigt gelöschtes offenes Turnier gibt seine Reservierungen frei.
- Der Abschluss sperrt das Turnier und prüft die Modellzeilen in Spieler-ID-Reihenfolge mit SELECT FOR UPDATE. Falsche Revisionen, andere Reservierungen, fehlende Eingangsstände und unbekannte Algorithmusversionen brechen ihn ab. Ergebnisse, Statistiken und Preise werden im bestehenden Ablauf berücksichtigt. Modellverlauf, Prognosen, neue Werte und Abschlussstatus werden gemeinsam festgeschrieben. Ein zweiter Abschluss wird abgewiesen.
- Bei alten K-Turnieren gilt die bisherige Berechnung. Ihr Abschluss synchronisiert die neue Tandemwertung und wartet bei einer aktiven Reservierung auf deren Freigabe durch den Veranstalter. Solche Turniere möglichst zuerst abschließen.
- Eine manuelle Wertänderung erhält die Unsicherheit, Volatilität, Spielzahl und Historie. Die gesonderte Auswahl für das Zurücksetzen stellt nur die Unsicherheit auf den konfigurierten Startwert und setzt den Zeitanker neu. Eine automatische Massenrücksetzung findet nicht statt.
- Ein Fragezeichen entspricht einer Unsicherheit strikt über der aktuellen Grenze des jeweiligen Systems. Änderungen an dieser Anzeigegrenze wirken sofort. Einstellungen für die eigentliche Berechnung bleiben pro Turnier eingefroren.

## Datenschutz und Grenzen

Die bestehenden Joomla-Rechte und POST-Tokenprüfungen gelten weiter. Die öffentliche Einzelhistorie filtert unveröffentlichte Turniere aus. Wie bisher können aggregierte Ratings und Zähler auch gewertete private Begegnungen berücksichtigen. Interne Prognosen und Modellparameter haben keine öffentliche Exportfunktion. Spieler-IDs bleiben personenbeziehbar. Datenbankzugriffe und Sicherungen entsprechend beschränken.

Die Prognosen entstehen beim Abschluss durch chronologische Wiederholung der endgültigen Ergebnisse. Vor dem Update jeder Begegnung sind nur der Startzustand und frühere Runden eingeflossen. Bei einer nachträglichen Korrektur einer früheren Runde wird deren endgültiges Ergebnis verwendet. Der Verlauf rekonstruiert keine zwischenzeitlich falsch gemeldeten Resultate. Die bisherige Anwendung kennt nur die letzte Ergebnismeldung als Zeitangabe. Bei fehlender Meldungszeit wird der Abschlusszeitpunkt als Ersatz gekennzeichnet. Die Rundennummer bestimmt die Reihenfolge. Eine separate Erfassung von Uhrzeit und Bedenkzeit bleibt für die nächste Version vorgesehen.

Für den Verein offen bleiben die Kalibrierung anhand echter Ergebnisse, der Umgang mit dauerhaft parallelen Wertungsserien und die Entscheidung über einen separaten tatsächlichen Spielzeitpunkt. Für die spätere Auswertung zuerst die Datenqualität der Meldezeiten prüfen. Feste Partner lassen sich anhand reiner Teamergebnisse nur eingeschränkt individuell unterscheiden.
