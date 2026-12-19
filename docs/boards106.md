# Brettnummern und Punkte bei der Auslosung

## Reihenfolge

MateMate sortiert vollständige Begegnungen zwischen der Schweizer Auslosung und dem Speichern der Brettnummern. Gegner, Farben, Mannschaften, Sitzwahl und Freilose bleiben erhalten. Bei Doppelpartien folgt die Rückpartie unmittelbar auf die Hinpartie.

- Einzel und feste Teams folgen der Reihenfolge aus dem Auftrag zu FIDE C.04.2 § 3.6. Zuerst zählt der höhere Punktestand, dann die Summe beider Punktestände, jeweils absteigend. Bei Gleichstand entscheidet die bessere Startposition der höher eingestuften Seite. MateMate hat für Schweizer Turniere keine separat gepflegten Startnummern. Die Startreihenfolge entspricht der Setzung im Paarungsverfahren nach Eingangswertung beziehungsweise Teamwertung absteigend und ID aufsteigend.
- Schweizer Monster-DYP nutzt eine Vereinsregel. Es zählen der höchste Einzelpunktestand, die Summe aller vier Punktestände, der beste Rang der konfigurierten Tabelle und die höchste Tandem-ELO bei Turniereintritt. Bei vollständigem Gleichstand entscheidet die aufsteigend sortierte Liste der vier Spieler-IDs.
- Die Sortierung gilt auch für automatisch ausgeloste Schweizer Qualifikationen. Manuelle Brettzuordnungen, Zufallsrunden, Rundenturniere und K.-o.-Bäume behalten ihre eigene Reihenfolge. Der Sortierer ist unabhängig vom Regelprofil. Das bestehende strenge Profil ist nur für Einfachrundenturniere freigegeben.

## Historische Daten

Die neue optionale Spalte #__matemate_rounds.draw_scores (MEDIUMTEXT) enthält je Runde ein JSON-Objekt mit Punkten nach Spieler-ID oder bei festen Mannschaften nach Team-ID. Die Installation ergänzt das Feld bei Bedarf. Der Stand umfasst vor der Auslosung bekannte Ergebnisse, Freilose und Punktkorrekturen. Bei vollständig vorab ausgelosten Berger- und Whist-Plänen haben alle Runden denselben Auslosungszeitpunkt.

Die Anzeige liest den ursprünglichen Wert anhand der jeweils zugeordneten ID. Das funktioniert auch bei nachträglich zugeordneten, damals bereits gemeldeten Personen. Eine neu ausgeloste Runde erhält eine neue Aufnahme. Für unbekannte IDs oder alte Runden ohne verlässlichen Stand erscheint (–). Die aktuelle Tabelle lässt bei nachträglichen Änderungen keinen sicheren Rückschluss auf die damaligen Auslosungsdaten zu.

## Praktische Kontrolle

1. Schweizer Einzelturnier mit sechs Personen starten, Runde eins abschließen und vor Runde zwei eine Viertelpunktkorrektur hinzufügen.
2. Runde zwei auslosen und Brettnummern, Farben und angezeigte Punkte notieren. Ein Ergebnis melden und die Punkte erneut ändern. Die Tabelle muss sich aktualisieren, die Auslosungsdaten müssen erhalten bleiben.
3. Im Schweizer Monster-DYP alle vier Einzelstände und bei festen Teams beide Teamstände prüfen. In den Paarungen die Wertungszahlen und vorhandenen Tandem-Prognosen aufklappen.
4. Eine vor dem Update ausgeloste Runde auf die neutrale Kennzeichnung prüfen. Bei einer zulässigen Neuauslosung die neuen Werte mit der Tabelle unmittelbar vor der Auslosung vergleichen.

Automatisierte Prüfungen stehen in tests/draw-scores.php, tests/rating-service.php und tests/rating-migration.php.
