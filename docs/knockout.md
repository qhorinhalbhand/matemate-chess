# K.-o.-Turniere ab RC2

Bei der ersten Auslosung stehen Setzung nach Anmeldewertung, Zufallsreihenfolge und manuelle Nummern von 1 bis zur Feldgröße zur Wahl. Die Nummer 1 hat Vorrang. Bei gleicher Anmeldewertung entscheidet einmalig das Los. Personen ohne Wertung folgen zuletzt, untereinander ebenfalls ausgelost. Der Turnierbaum speichert diese Reihenfolge. Eine spätere dynamische Neusetzung nutzt die ursprünglichen Setznummern ohne erneutes Losen. Manuelle Nummern müssen jede aktive Person genau einmal abdecken. Die Option zur dynamischen Neusetzung ist bei allen drei Methoden verfügbar und standardmäßig aus.

Nach dem Start bleiben Nummern und Teilnehmerfeld unverändert. Für laufende, bereits in RC1 ausgeloste Wettbewerbe bleibt die dort gültige Rundenlogik erhalten. Neue Bäume werden ausschließlich beim Start erzeugt, niemals rückwirkend für archivierte Veranstaltungen.

## Spielbetrieb

Die Übersicht zeigt je Runde Begegnungen mit Laufnummer und Setznummern. Ein Häkchen kennzeichnet das Weiterkommen. R2 · #3 bezeichnet die dritte Begegnung der zweiten Runde, einschließlich Freilosen. Kleine Bildschirme zeigen die Runden untereinander. Bei Doppelpartien und Stichkämpfen sind die Ergebnisse in zeitlicher Folge aus Sicht von Weiß angegeben. Das erste Spiel einer Begegnung bestimmt die Reihenfolge der angezeigten Namen. Die einzelnen Farbpaarungen und Eingabefelder bleiben in der Rundenansicht.

Auswertung und Stichkämpfe bleiben unverändert. Farbtausch per berechtigter Paarungskorrektur betrifft nur das betreffende Brett einschließlich Rückpartie und Stichkämpfen. Nach einer dynamischen Neusetzung sind nachträgliche Siegerwechsel gesperrt, die eine bereits angelegte Folgerunde verändern würden. Ergebnisse vor Anlegen der Folgerunde prüfen.

## Berechnung

Den Startbaum durch Spiegelung erweitern. Aus [1, 2] wird [1, 4, 2, 3], dann [1, 8, 4, 5, 2, 7, 3, 6]. Je zwei benachbarte Plätze ergeben ein Duell. Die höchste Setznummer ohne tatsächliche Besetzung zählt als leeres Feld. Bei 153 Personen im 256er-Baum sind 1 bis 103 automatisch weiter. 104 spielt gegen 153 bis einschließlich 128 gegen 129. Nach diesen 25 Begegnungen verbleiben 128 Personen. Insgesamt acht Runden, 152 auszutragende Begegnungen. Es entstehen keine Spiel- oder Wertungsdatensätze für Freilose, nur Freiloszuordnungen.

Die gespeicherten Setznummern und die Reihenfolge der Begegnungen legen den weiteren Weg fest. Ein unerwarteter Sieg behält den Zweig. Bei aktivierter Neusetzung erfolgt vor jeder Folgerunde eine neue Spiegelung der noch vertretenen ursprünglichen Setznummern. Bereits ausgeschiedene Personen und spätere Änderungen von Stammdaten haben keinen Einfluss.

Im JSON-Feld ko_plan der Turniere liegen die geordnete Liste der Spieler-IDs, das Setzverfahren und die Option zur Neusetzung. Namen liefert die bestehende, von der jeweiligen Berechtigung abhängige Anzeige. Tests in tests/knockout.php und tests/rating-service.php.
