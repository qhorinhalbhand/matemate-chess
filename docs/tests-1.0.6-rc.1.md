# 1.0.6-rc.1 · Prüfung und praktische Abnahme

## Automatisierte Nachweise

Die erste vollständige [grüne Integration](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/50488302175) umfasste Joomla 6.2.2, PHP 8.5.14, MySQL 8.0.46 und MariaDB 11.4.14 mit deaktiviertem behaviour/compat6. Der [PR mit den Prüfungen des endgültigen Commits](https://github.com/qhorinhalbhand/matemate-chess/pull/91/checks) ergänzt die Prüfungen für Feinwertungen, Berechtigungen und Vollbild. Lokale Ergänzungen liefen mit MariaDB 11.4.8 und einer isolierten Joomla-Installation. Ausschließlich synthetische Spieler.

- Der GitHub-Workflow prüft die PHP-Syntax, alle 44 PHP-Testskripte, zehn Python-Testskripte, Komponentenpaket, Integrität, Neuinstallation und Update von 1.0.5. Die Joomla-Tests vergleichen die Daten vor und nach dem Update einschließlich der alten Spalten erweiterter Tabellen. Das aktive Turnier verhindert das erste Update. Die ausdrückliche Ausnahme bleibt möglich.
- Der Test zum Ersatzspieler erhält das Ergebnis und spätere Partien, prüft die Zuordnung von Sieg, Buchholz und Sonneborn-Berger sowie manuelle Gutschrift und Abzug. Doppelte Verwendung eines Spielers und alte Formulare werden abgewiesen. Feste Teams und wechselnde Partner werden separat geprüft.
- Weitere Fälle prüfen private Auslosung, Freigabe, Sperre nach Beginn, Schutz eines veröffentlichten strengen Berger-Plans, Rücknahme mit Freilosen, Wiederaufnahme eines gewerteten Chess960-Turniers und Reservierungen. Paralleltests für Ergebnismeldungen laufen mit unabhängigen Prozessen. Keine flächendeckende Lastmessung aller Korrekturkombinationen.
- Brettvergabe, Punkte vor der Runde, Ersatzreihenfolgen, Schätzung und Herkunft, historische Daten, OpenSkill, Glicko-2, Rechte, Datenschutz und bestehende Turnierformate sind Teil der Regression.
- Zwei Chromium-Tabs auf Joomla prüfen Gastzugriff auf Seite und Daten, Entwurf, Freigabe, automatische Aktualisierung, leere Antwort bei unverändertem Stand und Ergebnis. Ein separater Browserlauf mit 150 simulierten Paarungen prüft Seitenwechsel, kombinierte Tabellen, Größen von 375 bis 1920 px, Vollbild, Verbindungsabbruch, Wiederverbindung und Rechteverlust.
- Im Test gefundene Fehler betrafen optionale Joomla-Formularwerte, einen leeren Ergebnisschlüssel bei PHP 8.5, den Benutzerkontext im CLI-Lauf und eine verbliebene Reservierung nach Rücknahme. Die zugehörigen Prüfungen bleiben im Projekt.

## Grenzen

Keine Tests auf den Vereinsservern oder einem physischen Beamer. Keine Garantie für beliebige Drittanbieter-Templates, alle Browser und jede Kombination von Modus und Korrektur. Keine FIDE-Zertifizierung. Für das strenge Profil gilt die [Abgrenzung der Korrekturen](rounds106.md). Ältere interne Startwerte können eine unklare Herkunft haben. Alte Auslosungen ohne gespeicherten Stand zeigen einen Strich. Die Fernsteuerung benötigt zwei Tabs derselben Website im selben Browserprofil mit lokalem Speicher.

## Praktische Abnahme

1. [Update](updates.md) auf einer Kopie durchführen. Zwei bestehende Turniere, Spielerhistorie, Setzliste, manuelle Punkte und Berechtigungen mit der Sicherung vergleichen.
2. Rapid 10+3 anlegen. Eine Person nur mit DWZ und eine ohne Wertung anmelden. Herkunft und Standardwert prüfen. Eine Schätzung setzen. Profile kontrollieren.
3. Privat auslosen und Beamer sowie Gastansicht prüfen. Auslosung zurücknehmen, Feld korrigieren, neu auslosen, freigeben und mit Spielbeginn starten. Kein Zurücksetzen nach Start.
4. Eine tatsächlich eingesetzte Ersatzperson nachmelden und nach Runde zwei den Sieg aus Runde eins übertragen. Vorher und nachher Gegner, Farben, Sieg, Buchholz und Sonneborn-Berger vergleichen. Eine Gutschrift entfernen, einen Abzug stehen lassen und öffentliche Begründungen prüfen.
5. Dasselbe mit wechselnden Partnern erproben. Bei festen Teams die Zuordnung einer ganzen Seite prüfen. Später gespielte Partien, Freilose und Brettfolge kontrollieren.
6. Im Saal den zweiten Tab auf den Projektor ziehen. Bei Raumlicht im Vollbild prüfen, zwischen den Ansichten umschalten und die Verbindung kurz unterbrechen. Automatischen Wechsel nach Ergebnis und nächster Veröffentlichung prüfen. Abmelden und Zugriff erneut kontrollieren.
7. Turnier abschließen, Preisvergabe, Wertungshistorie und Sperre der Korrekturen prüfen. Auffälligkeiten mit Modus, Runde und anonymisierten Beispielen melden.

## Reproduktion

Vom Repository-Stamm mit den Abhängigkeiten aus [.github/workflows/ci.yml](../.github/workflows/ci.yml) ausführen. Die datenbankspezifischen CLI- und Browserabläufe stehen in [tools/joomla-ci.sh](../tools/joomla-ci.sh) und sind ausschließlich für isolierte Testsysteme bestimmt.

```sh
set -e
for test in tests/*.php; do php "$test"; done
for test in tests/*.py; do python "$test"; done
python tools/build.py
```
