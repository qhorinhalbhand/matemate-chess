# MateMate Chess 1.0.4 · Prüfprotokoll für #39

## Lokale Ergebnisse

- 41 PHP-Testskripte und neun Python-Testskripte erfolgreich. Zu den Schwerpunkten gehören die Grenzjahrgänge 2026 und 2027, identische Jahrgänge bei unterschiedlichen Geburtstagen, unbekannte Jahrgänge, Saisonüberschreibungen, Alterspreise, Datenschutz, Rollen, Wertungen und Paarungsregeln. Alle elf XML-Dateien der Komponente sind lesbar.
- Isoliertes Joomla 6.2.2, PHP 8.5.14, MariaDB 11.4.8, Kompatibilitäts-Plugin ausgeschaltet. Neuinstallation und Update von 1.0.3 mit künstlichen Testdaten geprüft. Die 24 bestehenden Tabellen behielten ihre bisherigen Inhalte. Für die Turniertabelle wurden die alten Spalten in ID-Reihenfolge verglichen und die beiden neuen Standardwerte separat kontrolliert.
- Browserprüfung mit Chromium auf der aktualisierten Installation bestanden. Rangliste, Verzeichnis, Spielerbestand, Teilnehmerauswahl im Backend und in der Spielleitung blieben bei Filterwechseln im selben Dokument. Erst die bestätigte Anmeldung löste den Seitenwechsel aus. Verdeckte Markierungen blieben erhalten. Bereits angemeldete Personen fehlten anschließend in der Auswahl. Unvollständige Übermittlungen und Doppelanmeldungen wurden separat geprüft.
- Der Test mit mehr als 200 künstlichen Spielern prüft auch Namensvarianten, kombinierte Filter, geschützte Profile, Desktop und eine schmale mobile Ansicht. Der erste CI-Lauf konnte die Filterung der Rangliste nicht nachweisen. Der lokale PHP-Testserver in CI hat jetzt eine feste Basisadresse. Der Test kontrolliert zusätzlich Skript und Netzwerkantwort. Die anschließende PHP-8.5-Prüfung meldete einen fehlenden Sortierschlüssel im Verzeichnis. Ein Aufruf ohne mm_sort nutzt nun explizit den leeren Standardschlüssel. Das Verzeichnis wird in der Browserprüfung ohne Sortierung aufgerufen und das Serverprotokoll auf PHP-Diagnosen geprüft.

## Reproduktion

Vom Repository-Stamm mit PHP 8.5 und den Python-Abhängigkeiten aus dem [CI-Workflow](../.github/workflows/ci.yml) ausführen.

```sh
set -e
for test in tests/*.php; do php "$test"; done
for test in tests/*.py; do python "$test"; done
python tools/build.py
```

[PR #83](https://github.com/qhorinhalbhand/matemate-chess/pull/83/checks) dokumentiert die getrennten MySQL- und MariaDB-Läufe einschließlich PHP-Lint, Installation, Datenvergleich und Browserprüfung. Nur für isolierte Testinstallationen mit künstlichen Daten sind [Joomla-Testablauf](../tools/joomla-ci.sh) und [Browserfälle](../tests/integration/filters-browser.py) bestimmt.

## Grenzen

Kein Eingriff auf Vereinsservern. Keine Prüfung auf physischen Mobilgeräten, mit jeder Browserfamilie oder in jeder Turniervariante per Browser. Für die Abnahme auf einer Kopie eine bekannte historische Preisvergabe, die Saisonabweichung sowie eine Anmeldung aus zwei unterschiedlichen Filtergruppen prüfen.
