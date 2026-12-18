# MateMate Chess 1.0.5 · Layoutprüfung

## Befund auf 1.0.4

Reproduziert in Chromium bei 1920 × 1080 und 100 % auf Joomla 6.2.2 mit Cassiopeia, rechter Seitenleiste und einem Monster-DYP-Testturnier. Von 970 px Inhaltsbreite blieben in der linken Turnierspalte 376 px für das Formular. Die CSS-Datei war mit dem automatischen Joomla-Medienparameter geladen. Der Browser berechnete für die Legende 376 px Breite und float left. Zwischen legend und den Werkzeugen liegt die versteckte Eingabe picker_start. Das übliche Aufheben des Floats am direkten Folgeelement erreichte den sichtbaren Bereich daher nicht.

Das Grid begann bei x = 701 statt 325, war 0 px breit und 1607 px hoch. Der neue Test schlug auf dieser Darstellung fehl. Allein float none auf der Legende ergab 376 px Rasterbreite, 230 px Höhe und zwei Spalten. Bei der Spielerverwaltung im Backend reichte die Karte bei 1024 px wegen der intrinsischen Tabellenbreite ebenfalls über den Rand hinaus.

## Korrektur

Die semantische Gruppe mit fieldset und legend und die Übertragungsmarker bleiben erhalten. Nur die Legende der Auswahl verliert den Float. Der Werkzeugbereich beginnt unter ihr. Das vorhandene Grid mit automatischer Spaltenzahl und 10 rem Mindestbreite pro Spalte bleibt erhalten. Eingaben und Beschriftungen nutzen ihre Zelle. Die Spielerkarte begrenzt den Einfluss der Tabelle auf die äußere Breitenberechnung durch contain inline-size. Die Tabelle hat weiterhin ihren eigenen Scrollbereich.

PlayerPicker registriert das Stylesheet über den Joomla Web Asset Manager mit ReleaseInfo::VERSION. Der Test prüft die einmalige Einbindung, die geladene Datei und den Versionsparameter. Keine globalen Template-Regeln, Änderungen an der Filterlogik oder Datenmigration.

## Messungen nach Neuinstallation

Chromium mit Cassiopeia und Atum, Hell und Dunkel über Medienpräferenz und Bootstrap-Farbschema. Die Tabelle zeigt Spalten × Zeilen für die Filterfelder. Die Werte hängen vom Platz im jeweiligen Template ab.

| Ansicht | 1920 × 1080 | 1024 × 768 | 390 × 844 | 320 × 640 |
|---|---|---|---|---|
| Spielleitung im Frontend | 2 × 4 | 4 × 2 | 1 × 8 | 1 × 8 |
| Turnier im Backend | 8 × 1 | 3 × 3 | 1 × 8 | 1 × 8 |
| Spielerbestand | 8 × 1 | 3 × 3 | 1 × 8 | 1 × 8 |
| Öffentliche Rangliste | 4 × 1 | 3 × 2 | 1 × 4 | 1 × 4 |
| Öffentliches Verzeichnis | 1 × 1 | 1 × 1 | 1 × 1 | 1 × 1 |

Bei 1920 px waren die Filter der Spielleitung jeweils rund 184 px breit. Bei 1024 px rücken die beiden Turnierbereiche untereinander und die Auswahl erhält 690 px statt 376 px. Daher passen vier Felder nebeneinander. Bei 390 und 320 px messen die Felder 308 und 238 px. Im Spielerbestand bei 1024 px passt das 624 px breite Raster in die Joomla-Inhaltsspalte.

## Nachweise und Grenzen

- 40 Kombinationen auf einer isolierten Neuinstallation mit PHP 8.5.14, MariaDB 11.4.8 und deaktiviertem behaviour/compat6. Die Tests messen Feldposition, Breite, Zeilen, Rasterhöhe, Abstand zur Legende, Beschriftungen und Überlauf. Live-Suche, Datenschutz, Mehrfachauswahl über Filter hinweg und bestätigte Anmeldung im Frontend und Backend bestanden.
- Joomla-Update von 1.0.4 mit synthetischen Daten. Das aktive Turnier sperrte den ersten Versuch. Nach expliziter Ausnahme blieb der Kanal erhalten. Datenvergleich aller 24 Tabellen inklusive abweichender Bezugsjahre und Gruppierungen bestanden. Das Kompatibilitäts-Plugin blieb ausgeschaltet.
- Separater Test mit nachträglich geladenen Regeln für schwebende Legenden, Flex-Feldgruppen und feste Label- und Eingabebreiten bei 1440, 900, 600 und 320 px. Keine umfassende Prüfung kommerzieller Templates, realer Mobilgeräte, Firefox, Safari oder Vereinsserver.
- Reproduktion im Repository mit PHP 8.5 und der [CI-Umgebung](../.github/workflows/ci.yml). Die bestehenden GitHub-Jobs prüfen auch den Updatepfad von 1.0.3 auf MySQL und MariaDB. Der Browserablauf verwendet ausschließlich lokale Testdaten.

```sh
set -e
for test in tests/*.php; do php "$test"; done
for test in tests/*.py; do python "$test"; done
python tools/build.py
python tests/integration/filters-browser.py http://127.0.0.1:18080 "$site.filters"
```

Der letzte Befehl setzt das laufende Testsystem aus [joomla-ci.sh](../tools/joomla-ci.sh) einschließlich Zugangsdaten und frischer Testspieler voraus. Die Messungen stehen in [filter_layout.py](../tests/integration/filter_layout.py).
