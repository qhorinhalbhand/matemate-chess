# MateMate Chess 1.0.7 · Abnahme und Migration

[PR #93 und Abschlussprüfung](https://github.com/qhorinhalbhand/matemate-chess/pull/93/checks) · [CI mit Migrationsfällen](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/50691116429) · [Turnierkorrekturen und Browserprüfung](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/50691339618)

## Ergebnisse am integrierten Stand

- Joomla 6.2.2, PHP 8.5, MySQL/InnoDB. Neuinstallation ohne behaviour/compat6 und Update von 1.0.5 und 1.0.6 bestanden. Je Ausgangsstand eigene Joomla-Tabellen und eigener Port. Geprüft wurden Sperre bei laufendem Turnier, bestätigte Ausnahme, Updatekanal und Vergleich der Bestandsdaten vor und nach dem Update. Zusätzlich lokal Neuinstallation unter MySQL 8.4.10 mit 13 Integrationsprogrammen bestanden.
- Gesonderte Migrationsdaten unter 1.0.6 vor dem Update ergänzt und nach der Prüfung vor dem allgemeinen Datenvergleich entfernt. Bestanden für automatisch, manuell, fehlendes Modell, unklar, gespielt, Verlauf und gleiches Ergebnis. Erneuter Aufruf nach geänderter DWZ bleibt ohne Wirkung. Tandem unverändert. Weitere Tests für eingefrorene Werte und Reservierungen. Keine Neuberechnung historischer Partien.
- Bearbeitung über die Turnierleitung im Browser, Rücknahme und neue Setzung, Schutz vor veralteten Formularen, laufenden Spielen und unberechtigter Umbenennung. Der erste Test der K.-o.-Rücknahme sowie die Übernahme einzelner kompatibler Feinwertungen schlugen fehl. Beide Fälle korrigiert und unter SQLite und MySQL nachgeprüft.
- Spielerverwaltung, Rundenauslosung, Wertungen und Profile. Die veraltete Prüfung auf eine vorbelegte Chess960-Zahl wurde durch die Prüfung des leeren Feldes für automatische Berechnung ersetzt.
- Veranstaltungsorte mit gespeicherten und individuellen Adressen, Serienvorgaben, abweichenden Orten, Entfernung und Archivierung. Prüfung der Berechtigungen, ungültiger Webadressen, Trennung der internen Notizen und unveränderter Adresskopie nach zentraler Änderung.
- Projektion mit Chromium bei 375 × 700, 768 × 600, 1080 × 768, 1366 × 768, 1920 × 1080 und 3840 × 2160. Seitenwechsel, unveränderte Zeilenzahl bei zusätzlicher DWZ im Vergleichsfall mit 38 Personen, fortlaufende Nummern, Größen und Dichten, Farbkontrast, Logos, Endergebnisse und Verbindungsabbruch. Die Projektion zeigt kompakte Zahlen ohne Herkunftszusatz. Direkte Layoutmessung im Browser mit synthetischen Daten. Berechtigung und Live-Aktualisierung zusätzlich mit Joomla. Kein physischer Beamer und keine Vereinsserver.

## Reproduktion

Aus der Projektwurzel mit PHP 8.5, Python und den in CI festgelegten Abhängigkeiten ausführen.

```bash
set -e
python3 tools/build.py
find com_matemate tests -name '*.php' -print0 | xargs -0 -n1 php -l
for test in tests/*.php; do php "$test"; done
for test in tests/*.py; do python3 "$test"; done
```

Der [Workflow](../.github/workflows/ci.yml) führt zusätzlich [tools/joomla-ci.sh](../tools/joomla-ci.sh) nur auf einem isolierten GitHub-Runner aus. Die Release-Pipeline wiederholt die Prüfungen, baut das Paket neu und vergleicht den Download mit den erzeugten Dateien. Erst nach grünen Abschlussprüfungen, Abgleich des Inventars, der Prüfsumme und Installation des Entwurfs veröffentlichen.

## Empfohlene Praxisprüfung

Auf einer gesicherten Testkopie bekannte frühere Startwerte und gewertete Profile vergleichen. Sehr lange Namen und reale Saalaufstellung mit dem gewählten Beamer prüfen. Die Mindestgröße von 14 CSS-Pixeln ersetzt keine Sichtprüfung aus der letzten Reihe. Bei Platzmangel mehrere Seiten verwenden. Die Komponente kennt pausierte Spieler, keinen getrennten dauerhaften Rücktrittsstatus. Drittanbieter-Templates, alle möglichen Namenslängen und die Untergrenze MySQL 8.0.13 wurden nicht einzeln geprüft.
