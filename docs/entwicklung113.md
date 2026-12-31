# MateMate Chess 1.1.3 · Entwicklungsprotokoll

Basis main 917a562, produktiver Stand 1.1.0, letzte abgenommene Vorschau 1.1.2. Kein Release. GitHub-Milestone 15 umfasst #46, #48–50, #113 und #124–129. Die spätere Verwaltungsoptimierung liegt in #130 für 1.1.7.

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

## Vorläufige Bedienungsprüfung

* Bereits asynchron sind Katalogsuche, Vorschauen, lokale Listenfilter und Beamerabruf. Der Turniereditor lädt nach bestimmten Änderungen weiterhin neu.
* Für 1.1.3 sind Spieleraufnahme, Ergebnisse, Teilnehmerpflege und Verfügbarkeit vorgesehen. Der gemeinsame Fetch-Helfer überträgt die vorhandenen Formulardaten und Tokens. Die Controller prüfen die bestehenden Rechte. Die Ergebnislogik prüft expected_result bzw. expected_winner und expected_forfeit. Mehrere verschiedene Spiel-IDs können gleichzeitig speichern. Danach wird der Serverstand gemeinsam gelesen. Derzeit wird dabei das volle HTML übertragen und ein Abschnitt ausgetauscht. Bei lokalen Änderungen bleibt der Abschnitt erhalten und wird als veraltet gemeldet. Eine automatische Mehrbenutzer-Synchronisation fehlt.
* Für 1.1.4–1.1.6 bleiben die Anmeldeprozesse der jeweiligen Stufe reserviert. Für 1.1.7 bleiben ausstehende Optimierungen an Stammdaten, Katalog, Mitgliedern und Kalender. Installation, Wiederherstellung und abschließende Statuswechsel dürfen eigene Ansichten verwenden.

## Mannschaftsseiten

Freigabe je Saisoneintrag, zusätzlich getrennt für Kader und Namen der Mannschaftsführung. Die Veröffentlichung umfasst auch die Beschreibung und Links. Kopien übernehmen die Freigabe nicht. Joomla-Menüs speichern Team- und Saison-UUIDs. Bei Überlappungen gilt der spätere Saisonbeginn, dann die höhere Saison- und Eintragsnummer. Bei fehlender Freigabe oder fehlendem Zeitraum bleibt die Seite leer. Archivierte freigegebene Einträge sind nur über die feste Saison sichtbar. Termine kommen aus der Kalenderprojektion und verwenden deren Sichtbarkeitsprüfung.
