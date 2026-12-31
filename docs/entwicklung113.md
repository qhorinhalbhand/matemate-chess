# MateMate Chess 1.1.3 · Entwicklungsprotokoll

Basis main 917a562, produktiver Stand 1.1.0, letzte veröffentlichte Vorschau 1.1.2. GitHub-Milestone 15 umfasst #46, #48–50, #113 und #124–129. Die spätere Verwaltungsoptimierung liegt in #130 für 1.1.7.

## Rotation

Die Freilossperre, die Suche nach neuen Partnern und der Ausschluss bereits gespielter identischer Teamduelle bei Monster bleiben erhalten. Bei der Tischwahl minimieren Classic, Swiss und Balanced zuerst quadratisch gewichtete Gegnerkontakte und anschließend wiederkehrende Vierergruppen unabhängig von der Aufteilung. Bei Gleichstand folgen die bisherigen modusspezifischen Kriterien. Die Suche liefert eine zulässige Lösung ohne Optimalitätsgarantie. Random bleibt uneingeschränkt zufällig.

Simulation mit PHP 8.5.14 unter Windows, tests/rotation-simulation.php mit der Rotation-Klasse vor und nach der Änderung. 180 Durchläufe pro dynamischem Modus, jeweils fünf oder sieben Runden, 8, 13–19, 23 und 24 Spieler. Die Werte sind Mittelwerte. Gegner und Partner zählen je Spieler, Vierergruppen je Turnier, Laufzeit je Simulation nur für die Auslosungen. Die Eingaben sind synthetisch, die Zeiten stammen aus je einem lokalen Lauf.

| Modus | Partner vorher / jetzt | Gegner vorher / jetzt | Wiederholte Vierer vorher / jetzt | mittlerer Wertungsabstand | ms vorher / jetzt |
|---|---|---|---|---|---|
| Classic | 0,021 / 0,021 | 2,071 / 2,067 | 0,050 / 0 | 109,767 / 109,772 | 1,711 / 2,024 |
| Balanced | 0,025 / 0,025 | 3,204 / 2,056 | 0,083 / 0 | 36,685 / 49,044 | 3,723 / 3,848 |
| Swiss | 0,001 / 0,001 | 3,261 / 1,942 | 0,333 / 0,017 | 59,680 / 71,275 | 2,127 / 2,163 |

Keine identischen Teamduelle und keine aufeinanderfolgenden Freilose in diesen Läufen. Das mittlere Minimum bzw. Maximum der Freilose blieb 0,2 bzw. 0,933. Mehr Gegnervielfalt geht hier zulasten der sportlichen Nähe. Bei Balanced stieg die mittlere Abweichung der Siegprognose von 50 Prozent von 5,391 auf 7,046 Prozentpunkte.

Whist verwendet für 45, 49, 81, 117 und 121 Plätze zwei gleich große zyklische Koordinaten und gegebenenfalls einen weiteren Faktor. Eine Vierteldrehung und die Gegenpunkte erzeugen die Tische, Verschiebungen alle Runden. Die Validierung prüft den vollständigen Plan vor Kürzung. Bei ungerader Größe pausiert pro Runde eine Person. Vollständige reguläre Pläne benötigen n modulo 4 gleich 0 oder 1. Eine fehlende Konstruktion für andere passende Größen beweist keine Unmöglichkeit.

## Bedienungsprüfung

* Bereits asynchron sind Katalogsuche, Vorschauen, lokale Listenfilter und Beamerabruf. Der Turniereditor lädt nach bestimmten Änderungen weiterhin neu.
* Spieleraufnahme, Ergebnis- und Teilnehmerpflege sowie Verfügbarkeiten verwenden asynchrone Eingaben. Der gemeinsame Fetch-Helfer überträgt die vorhandenen Formulardaten und Tokens. Die Controller prüfen die bestehenden Rechte. Die Ergebnislogik prüft expected_result bzw. expected_winner und expected_forfeit. Mehrere verschiedene Spiel-IDs können gleichzeitig speichern. Danach wird der Serverstand gemeinsam gelesen. Die Einzelansicht lädt den Ergebnisabschnitt mit Joomla-Komponentenlayout nach. Die Teilnehmerpflege liest die ganze Detailseite und tauscht den Turnierbereich aus. Bei lokalen Änderungen bleibt der Abschnitt erhalten und wird als veraltet gemeldet. Bei Fensterfokus und alle 30 Sekunden liest der sichtbare, unbearbeitete Ergebnisbereich erneut. Ohne Server-Push können in der Zwischenzeit ältere Werte sichtbar sein.
* Für 1.1.4–1.1.6 bleiben die Anmeldeprozesse der jeweiligen Stufe reserviert. Für 1.1.7 bleiben ausstehende Optimierungen an Stammdaten, Katalog, Mitgliedern und Kalender. Installation, Wiederherstellung und abschließende Statuswechsel dürfen eigene Ansichten verwenden.

## Mannschaftsseiten

Freigabe je Saisoneintrag, zusätzlich getrennt für Kader und Namen der Mannschaftsführung. Die Veröffentlichung umfasst auch die Beschreibung und Links. Kopien übernehmen die Freigabe nicht. Joomla-Menüs speichern Team- und Saison-UUIDs. Bei Überlappungen gilt der spätere Saisonbeginn, dann die höhere Saison- und Eintragsnummer. Bei fehlender Freigabe oder fehlendem Zeitraum bleibt die Seite leer. Archivierte freigegebene Einträge sind nur über die feste Saison sichtbar. Termine kommen aus der Kalenderprojektion und verwenden deren Sichtbarkeitsprüfung.

## Lokaler Prüfstand vor Freigabe

Joomla 6.2.2, PHP 8.5.14, MySQL 8.4.10, compat6 aus. Betreiberangabe für beide Webserver PHP 8.5.14. Neuinstallation des ersten internen Builds. Separater Web-Upload von Build 5 über 1.1.0 mit synthetischen Spielern und geschlossenem Testturnier, danach identische ZIP erneut eingespielt. Vergleich der Hashes über die ursprünglichen Spalten in beiden Schritten ohne Abweichung. Weitere Änderungen erfordern eine Wiederholung.

Chromium, lokale Einzelprozess-PHP-Umgebung, erste Runde, fünf parallele Klicks je Block. Beide Läufe mit 1.1.3, im zweiten Lauf wurden Renderer und JS auf dem Testsystem ausgetauscht. Keine Messung der veröffentlichten 1.1.2. Je Größe und Stand nur eine Stichprobe. Spalten zeigen Sekunden, Anzahl Fetch-Anfragen und übertragene Bytes.

| Spieler | vor Eingrenzung | nach Eingrenzung |
|---:|---:|---:|
|18|2,77 / 11 / 505853|3,31 / 11 / 101366|
|32|3,95 / 20 / 1371409|3,94 / 20 / 381690|
|40|4,16 / 24 / 1627369|3,92 / 24 / 534374|
|64|7,67 / 39 / 4324378|6,81 / 39 / 1869404|
|100|15,09 / 60 / 10325517|16,47 / 60 / 5655111|

Weniger Übertragung bei allen Feldgrößen, Zeitgewinn uneinheitlich. 20 Tastaturanmeldungen im ersten Lauf in 12,75 s bei 60 Abrufen und 3974056 Bytes ohne Seitenwechsel. Bei 375, 768, 1366 und 1920 CSS-Pixeln kein Überlauf des Gesamtdokuments in dieser Ansicht. Dies prüft keine Lesbarkeit. Der separate simulierte HTTP-Test prüft neun gleichzeitige Eingaben, Doppelklick und Fensterfokus.

## Vergleich mit veröffentlichter 1.1.2

Lokal archiviertes GitHub-Paket mit SHA-256 802fe12a6ebf5990f1b8d4eb68d2857babf402dee786f8735ccf0210ebee83e5 gegen die mitgelieferte Prüfsumme geprüft. Separate Joomla-Installation unter PHP 8.5.14, MySQL 8.4.10 und deaktiviertem compat6. Nach Korrektur des lokalen Joomla-Basispfads wurde die erste 18er-Messung verworfen und mit neuem Turnier wiederholt. Gleiche synthetische Feldgrößen und Blitzdisziplin, Schweizer System ohne Rating. Die Testdaten setzen keine Bedenkzeit. Ein Durchlauf je Version, kein kontrollierter Lasttest. Bestehende Datenbestände und Hintergrundlast sind unterschiedlich. 1.1.3 ist eine lokal aktualisierte Installation des Zwischenstands.

| Vorgang | 1.1.2 Sekunden | 1.1.3 Sekunden | Seitenwechsel vorher / jetzt |
|---|---:|---:|---:|
| 20 Spieler nacheinander anmelden | 24,77 | 15,03 | 20 / 0 |
| 18 Teilnehmer, 9 Ergebnisse | 8,33 | 5,14 | 9 / 0 |
| 32 Teilnehmer, 16 Ergebnisse | 25,48 | 8,36 | 16 / 0 |
| 40 Teilnehmer, 20 Ergebnisse | 29,39 | 9,19 | 20 / 0 |
| 64 Teilnehmer, 32 Ergebnisse | 54,48 | 14,89 | 32 / 0 |
| 100 Teilnehmer, 50 Ergebnisse | 86,98 | 31,97 | 50 / 0 |

Chromium automatisiert. Bei 1.1.2 jeweils bis zum Ladeereignis, bei 1.1.3 bis zum aktualisierten Ergebnis bzw. leeren Suchfeld mit Fokus. Die Suche wurde bei 1.1.2 mit der Schaltfläche bestätigt, bei 1.1.3 per Tastatur. 1.1.3 übertrug im 100er-Lauf 26.463.380 Bytes für 100 Fetch-Anfragen. Bei 1.1.2 wurden ausschließlich die Dokumentübertragungen gemessen, daher kein direkter Vergleich der gesamten Netzwerkbytes.

Zwei getrennte Joomla-Superuser in zwei Chromium-Sitzungen. Beide sahen dasselbe offene Brett. Weißsieg gespeichert, nachfolgender Schwarzsieg auf veraltetem Stand abgewiesen, Weißsieg in der zweiten Sitzung überprüft. Zwei weitere Bretter unabhängig gespeichert. Wiederholung nach Präzisierung der Konfliktmeldung erfolgreich. Der lokale PHP-Server arbeitet die Anfragen seriell ab. Gleichzeitige InnoDB-Transaktionen und eingeschränkte Rollen sind damit nicht nachgewiesen.

## Mannschaften und Beamer

Mannschaftsmodus ohne Rating und ohne Rückschreiben in die Vereinsliga. C05 steuert die Veröffentlichung. Die Konfiguration und rundenweisen Aufstellungen liegen im vorhandenen JSON-Feld rotation_config des eigenen Formats team_boards. Der Turnierdienst prüft die Revision unter Zeilensperre. Kopien übernehmen nur geordnete Spieler-IDs und Teamnamen. Die vollständige Namensauswahl verlangt globale B02 und B03. Sonst stehen numerische Eingaben zur Verfügung. Gruppenübergänge nutzen PhaseEngine. Beamer und öffentliche Seite erhalten gefilterte Anzeigedaten. Die K.-o.-Platzierung folgt der Ausscheidensrunde.

Echte Browserstrecke auf der separaten Joomla-Installation mit zwei synthetischen Teams zu je vier Spielern, K.-o., 5+0, alternierenden Farben. W/D/D/W aus Weißsicht ergibt aus Mannschaftssicht 2 zu 2 und 6,5 zu 3,5. Team 1 nach Abschluss als Sieger angezeigt. Mit Namensauswahl wiederholt. Gäste sahen nach der Datenschutzkorrektur das Resultat ohne Testnachnamen. Nach Widerruf verschwand das Ergebnis. Der Kaderimport selbst wurde nur im Sortiertest geprüft.

Simulation tests/team-rounds113.php mit synthetischen Resultaten. 4×4 einfach sechs Kämpfe, 6×3 doppelt 30, 8×4 K.-o. sieben, 12×6 und 13×4 Schweizer System je 30 in fünf Runden, beim ungeraden Feld fünf verschiedene Freilose. 16×4 mit vier unabhängigen Gruppen und manuell verketteter Endrunde, 24 plus drei Begegnungen. tests/team-state113.php prüft Kaderwechsel, Doppelbesetzung, gemeinsamen ersten Platz und manuelle K.-o.-Entscheidung. Der SQLite-Diensttest prüft vier feste Tandempaare mit zwölf Hin- und Rückspielen.

Für feste Einzel-K.-o.-Bäume sind zusammenhängende Zweige seitenweise darstellbar. Simulierter Chromium-Test mit acht Zweigen und PHP-Test mit Teilergebnis bestanden. Keine kompakte Vorschau bei Neusetzung, Double Elimination oder vorgelagerter Qualifikation. Platzierungsspiele und vollständige Abschlussplatzierungen fehlen in diesem Modus.

## Weitere ausgeführte Prüfungen

* Joomla mit Chromium und synthetischen Konten. Vier Mannschaften mit einem Brett im K.-o., vier Tandempaare mit Finalgruppe sowie vier Remis mit Wiederholung und Remis im Armageddon. Im letzten Fall gewann Mannschaft zwei mit Schwarz. Der PHP-Test kontrolliert zusätzlich die einzelnen Stichkampfbretter und die Platzierung.
* Gastzugriff auf Mannschaftsübersicht und Detailseite mit Liga, Kader und Beschreibung bei 375, 768, 1366 und 1920 CSS-Pixeln. Interne Markierung und Entwurfstermin fehlten. Kein horizontaler Überlauf der Dokumentseite. Im Backend alle zehn Navigationspunkte deaktiviert, gespeichert und erneut ausgelesen.
* Turnier-PDF hochgeladen und als Gast bytegleich abgerufen. Ungültigen Ersatz abgewiesen, Dokument entfernt und HTTP 404 geprüft. Die eigene Dokumenttabelle und die Größenprüfung vor dem Speichern sollen vollständige Sicherungen ermöglichen. Die ZIP-Grenze für signierte Schnappschüsse liegt bei 48 MiB.
* Vollständige Navigation bleibt unter anderem bei Turnieranlage, Rundenwechsel, Kaderumbau, Freigabe, Dokumentpflege und Wiederherstellung bestehen. Diese Vorgänge können mehrere Ansichten oder den Zugriff verändern. Brettmeldungen verwenden pro Brett einen Vergleichswert über Runde, Zuordnung, Besetzung und Ergebnis. Die Serverseite prüft ihn bei gesperrtem Turnierdatensatz.
* Noch offen sind die praktische Abnahme auf den Betreiberinstallationen, gleichzeitige Datenbankzugriffe mit mehreren Webserverprozessen, langsame Mobilfunkverbindungen und die Sichtprüfung auf einem realen Beamer. Die Prüfung einzelner Beispielturniere mit synthetischen Ergebnissen ersetzt keinen Vereinsspieltag.
