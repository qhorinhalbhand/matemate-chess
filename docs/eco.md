# Eröffnungen aus dem ECO-Katalog übernehmen

Unter **Stammdaten → Eröffnungsliste → Neue Eröffnung · ECO-Katalog** nach Code, Präfix oder Namensbestandteil suchen. `D06` zeigt 13 Varianten einschließlich der kurzen Folge `1. d4 d5 2. c4`. Jede Zeile enthält Code, Namen und Zugfolge. Die Suche akzeptiert englische Katalognamen und deutsche Suchbegriffe für Damengambit, Spanische Partie, Italienische Partie, Sizilianische Verteidigung, Caro-Kann-Verteidigung und Französische Verteidigung.

1. Eine Variante auswählen. Sie ersetzt die Eingaben im Formular und öffnet die grafische Vorschau. Die Vereinsliste bleibt zunächst unverändert.
2. Name einschließlich Variantenbezeichnung, ECO-Code und Zugfolge bei Bedarf anpassen. Für deutsche Figurenbuchstaben die Notation wechseln. In der automatischen Erkennung bezeichnet ein erstes B den englischen Läufer.
3. Stellung und Zugrecht prüfen und **Eröffnung hinzufügen** wählen. Eigene Varianten können direkt unter dem Katalog ohne ECO-Code eingetragen werden. Die Eröffnungsliste lässt sich danach getrennt verwalten.

Die lokale PHP-Regelprüfung erzeugt für jeden gültigen Halbzug die vollständige FEN mit Rochaderechten, En-passant-Zielfeld und beiden Zählern. Bei Fehlern zeigt die Vorschau den betroffenen Halbzug und die letzte gültige Stellung an. Ungeprüfte Altbestände bleiben erhalten. Für den Stellungsvergleich entfallen die Zähler und ein En-passant-Zielfeld, falls kein legaler Schlag möglich ist.

## Quelle und Lizenz

Der lokale Katalog enthält 3.865 Varianten aus den fünf TSV-Dateien des Projekts [lichess-org/chess-openings, Stand 20. November 2026](https://github.com/lichess-org/chess-openings/tree/48a8c0e733facfdc9a3723fe882e51ec28014074). Die Sammlung steht unter [CC0 1.0 Universal](https://creativecommons.org/publicdomain/zero/1.0/). Der [Originaltext](../com_matemate/admin/src/Shared/Eco/COPYING.txt) liegt dem Installationspaket bei. Die Bezeichnungen und ECO-Zuordnungen folgen dieser konkreten Ausgabe. Die deutschen Suchbegriffe ändern die englischen Originalnamen nicht.

| Code | Katalogname | Grundfolge |
|---|---|---|
| D06 | Queen's Gambit | 1. d4 d5 2. c4 |
| C60 | Ruy Lopez | 1. e4 e5 2. Nf3 Nc6 3. Bb5 |
| C50 | Italian Game | 1. e4 e5 2. Nf3 Nc6 3. Bc4 |
| B20 | Sicilian Defense | 1. e4 c5 |
| B10 | Caro-Kann Defense | 1. e4 c6 |
| C00 | French Defense | 1. e4 e6 |

## Reproduzierbarer Aufbau

Aus dem oben verlinkten Commit die unveränderten Dateien mit LF-Zeilenenden bereitstellen. Für den einmaligen Build [python-chess 1.11.2](https://github.com/niklasf/python-chess/tree/v1.11.2) verwenden. Der Generator prüft die SHA-256-Werte der fünf Quelldateien und des Lizenztexts vor der Verarbeitung.

```sh
python tools/build-eco.py /pfad/zum/chess-openings
php tests/eco-catalog.php
python tests/eco-catalog.py
```

`lines.tsv` enthält Code, vollständigen Namen, Zugfolge und Verweis auf den letzten Halbzug. In `positions.tsv` stehen 8.801 gemeinsame Zwischenstände mit Vorgänger, UCI-Zug, vollständiger FEN und legal nutzbarem En-passant-Ziel. Der PHP-Test spielt jede Variante mit der lokalen Regelbibliothek nach und vergleicht jeden Halbzug mit den unabhängig erzeugten Daten. Der Browsertest benötigt Playwright, Chromium und PHP im Suchpfad oder in der Umgebungsvariablen `PHP`.

Der Betrieb benötigt weder Python noch Internetzugang. Eine Aktualisierung erfolgt ausschließlich über eine neue Komponentenversion nach Prüfung von Datenquelle, Lizenz, Prüfsummen und Regressionstests. Der Katalog wird weder in die Vereinsliste kopiert noch als eigener Bestand in der Datenbanksicherung dupliziert. Bereits gespeicherte Vereinsvarianten bleiben unabhängig vom Katalogstand.
