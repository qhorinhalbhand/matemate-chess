# K.-o.-Turniere in RC3

**Es gibt keine Migration alter K.-o.-Turniere.** Bestehende K.-o.-Einträge verhindern ein Update. Die Komponente entfernt sie nicht.

Bei der ersten Auslosung stehen Setzung nach Anmeldewertung, Zufallsreihenfolge und manuelle Nummern von 1 bis zur Feldgröße zur Wahl. Die Nummer 1 hat Vorrang. Bei gleicher Anmeldewertung entscheidet einmalig das Los. Personen ohne Wertung folgen zuletzt, untereinander ebenfalls ausgelost. Der Turnierbaum speichert diese Reihenfolge. Eine spätere dynamische Neusetzung nutzt die ursprünglichen Setznummern ohne erneutes Losen. Manuelle Nummern müssen jede aktive Person genau einmal abdecken. Die Option zur dynamischen Neusetzung ist bei allen drei Methoden verfügbar und standardmäßig aus.

Nach dem Start bleiben Nummern und Teilnehmerfeld unverändert. Die [Duellregeln](duels-rc3.md) bestimmen die Hauptpartien und Stichkämpfe. Der Baum zeigt Vorrunde bei einem unvollständigen Startfeld und danach die Stufe bis zum Finale. Stufen und Rückpartien bleiben Teil derselben Runde. Wer in derselben Runde ausscheidet, teilt sich den Platz. Bei 23 Teilnehmenden liegen die sieben Vorrundenverlierer gemeinsam auf Rang 17. Nur Platzierungsspiele trennen diese Gruppe. Preisentscheidungen ändern die Reihenfolge nicht.

## Qualifikation

Beim Anlegen Schweizer System oder Rundenturnier auswählen. Zahl der Qualifizierten, Zeitkontrolle und Wertungsfolge festlegen. Das Kriterienfeld erwartet die angezeigten Schlüssel, durch Komma getrennt. Bei Tandem stehen points, buchholz, sb, all_wins und played_wins zur Wahl. Die Rundenzahl im Rundenturnier ergibt sich aus der Feldgröße. In der Schweizer Qualifikation muss sie zur Teilnehmerzahl passen.

Ausgelost wird rundenweise. Die Reihenfolge für die K.-o.-Setzung stammt aus der Qualifikation oder wird auf Wunsch unter den Qualifizierten ausgelost. Bei vollständigem Gleichstand entscheidet das Los oder die ausdrücklich bestätigte Reihenfolge innerhalb der Gruppe. Eine externe Stichkampfentscheidung lässt sich durch diese manuelle Reihenfolge abbilden. Nach dem Übergang ist die Qualifikation gesperrt. Die nicht Qualifizierten folgen hinter dem K.-o.-Feld.

## Doppel-K.-o. im Einzel

Unter den erweiterten Einstellungen das Entscheidungsfinale oder ein einziges Finale wählen. Die Doppelpartie bezeichnet dagegen nur die Länge eines Duells. Der Gewinnerbaum gibt Verlierer an den zweiten Baum ab. Dieser wird vor der nächsten oberen Runde verkleinert. Wer zweimal verliert, scheidet aus. Die Ansicht zeigt die ausgelosten Runden getrennt nach Baum. Gewinnt der Teilnehmer aus dem unteren Baum das große Finale, folgt beim Entscheidungsfinale eine zweite Begegnung. Gewinnt der bisher ungeschlagene Teilnehmer sofort, bleibt das zusätzliche Zeitfenster Reserve. Bei nur einem Finale entscheidet dieses unabhängig von bisherigen Niederlagen. Keine Kombination mit Qualifikation oder weiteren Platzierungsspielen.

## Tandem

Im Tandem-Modus K.-o. auswählen. Nach der Anmeldung feste Zweierteams bilden. Summe und Mittelwert der beiden bei Anmeldung gespeicherten Wertungen führen bei Zweierteams zur selben Reihenfolge. Auch Zufall, manuelle Setzung, Neusetzung, Qualifikation und Platzierungsspiele sind möglich. Eine ungerade Zahl von 1 bis 99 Begegnungen sichert eine Entscheidung ohne Remis. Alle vorgesehenen Begegnungen werden gespielt. Die Teams wechseln die Seiten, die Sitzwahl bleibt erhalten. Jedes Ergebnis ist ein eigener Tandemsieg. OpenSkill verarbeitet gespielte Begegnungen beim Abschluss in Runden- und Begegnungsreihenfolge. Freilose erzeugen keine Spiele. Kein Armageddon oder Doppel-K.-o. für Tandem.

## Setzverfahren

Den Startbaum durch Spiegelung erweitern. Aus [1, 2] wird [1, 4, 2, 3], dann [1, 8, 4, 5, 2, 7, 3, 6]. Je zwei benachbarte Plätze ergeben ein Duell. Die höchste Setznummer ohne tatsächliche Besetzung zählt als leeres Feld. Bei 153 Personen im 256er-Baum sind 1 bis 103 automatisch weiter. 104 spielt gegen 153 bis einschließlich 128 gegen 129. Nach diesen 25 Begegnungen verbleiben 128 Personen. Insgesamt acht Runden, 152 auszutragende Begegnungen. Es entstehen keine Spiel- oder Wertungsdatensätze für Freilose, nur Freiloszuordnungen.

Die gespeicherten Setznummern und die Reihenfolge der Begegnungen legen den weiteren Weg fest. Ein unerwarteter Sieg behält den Zweig. Bei aktivierter Neusetzung erfolgt vor jeder Folgerunde eine neue Spiegelung der noch vertretenen ursprünglichen Setznummern. Bereits ausgeschiedene Personen und spätere Änderungen von Stammdaten haben keinen Einfluss.

Im JSON-Feld ko_plan der Turniere liegen die geordnete Liste der Spieler-IDs, das Setzverfahren und die Option zur Neusetzung. Namen liefert die bestehende, von der jeweiligen Berechtigung abhängige Anzeige. Tests in tests/knockout.php und tests/rating-service.php.
