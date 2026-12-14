# K.-o.-Duelle in RC3

## Ein Turnier einrichten

Im Formular für Einzelschach das K.-o.-System wählen. Ohne weitere Eingaben gilt eine Hauptpartie, beim System mit Doppelpartien gelten zwei. Ein Gleichstand führt zu einzelnen Entscheidungspartien mit Farbwechsel bis zum ersten Sieg. Vor dem Auslosen die Setzung kontrollieren. Die Neusetzung ist standardmäßig aus. Der erste Zug im Turnierbaum friert Setzliste, Setzverfahren und Baumvariante ein.

Unter **K.-o.-Duelle und Platzierungsspiele** lassen sich die Vorlagen Einfach, Doppelpartie, Dähne-Pokal, World Cup und Platzierungsspiele anpassen. Sie dienen der Orientierung. Maßgeblich ist die Ausschreibung des jeweiligen Veranstalters. Die Regelauswahl erfolgt beim Anlegen.

- Für die Hauptpartien eine Zahl von 1 bis 1.000 angeben oder das Feld für die Systemvorgabe leer lassen. Im Duell wechseln die Farben. Bei einer ungeraden Partienzahl erhält im automatischen Folgeduell der Spieler mit dem kleineren bisherigen Weißüberschuss zuerst Weiß. Bei gleich ausgeglichenen Bilanzen entscheidet die Baumreihenfolge. Manuelle Farbwahl hat Vorrang.
- Ohne vorzeitiges Ende erzeugt die Software alle Hauptpartien. Bei aktivierter Option erzeugt sie jeweils nur die nächste benötigte Partie. Bei sechs geplanten Partien beendet ein 4:0 das Duell. Bei 3:0 ist noch ein Ausgleich möglich. Ergebnisse im Duell in Spielreihenfolge melden.
- Für jede Stichkampfstufe Partienzahl, Bedenkzeit einschließlich Inkrement, Startfarben, Wertung und Entscheidungsart wählen. Bei Summenwertung wird die gesamte Stufe gespielt, bei Sudden Death entscheidet der erste Sieg. Jede Stufe beginnt punktgleich. Die letzte Stufe muss sich bei Gleichstand wiederholen oder Armageddon sein. Bis zu 64 Stufen sind möglich. Wiederholungen zählen als neue Stufen innerhalb derselben Runde.
- Eine Bedenkzeit wie 15+10 beschreibt die Uhr. Sie ist keine garantierte Spieldauer. Bei fehlender Bedenkzeit für eine Hauptpartie gilt die Turnierangabe zum Zeitpunkt der Auslosung. Für Stichkämpfe ohne Angabe bleibt die Uhr offen.

## Armageddon

Beide Grundzeiten und Inkremente in Sekunden eintragen. Der Startzug 1 bedeutet Inkrement ab dem ersten Zug. Die Turnierleitung kann die Farben auslosen lassen, den letzten Farbwechsel übernehmen, manuell festlegen oder das Wahlrecht dem höher bzw. niedriger Gesetzten zuweisen. Das Formular nennt den Wahlberechtigten. Die Turnierleitung erfasst dessen Entscheidung vor der Ergebnismeldung.

Beim Bieten nimmt die Turnierleitung beide Gebote entgegen und trägt sie gemeinsam in Sekunden ein. Die konfigurierte Schwarzzeit begrenzt die Gebote. Der niedrigere Betrag bestimmt Schwarz und dessen Grundzeit. Bei gleichem Gebot entscheidet das Los. Nach Bestätigung sind die Farben festgelegt. Eine eigene verdeckte Online-Abgabe durch Spieler ist nicht vorgesehen.

Bei Remis bleibt das Partieergebnis ½:½. Den Duellsieg erhält Schwarz, auch bei einer weißen Führung in einer früheren, inzwischen ausgeglichenen Stufe. Die Partiekarte nennt den Duellsieger. Bei einem regulären Sieg entscheidet die Gewinnfarbe. In K.-o.-Duellen ist ein beidseitiges Nichtantreten als Ergebnis gesperrt.

## Runden und Platzierungsspiele

Ohne Zusatzspiele teilen die in einer Runde Ausgeschiedenen den Rang. „Nur Platz 3“ und „Beste 4“ ergänzen das Finale bei zwei echten Halbfinalverlierern um ein Bronzeduell. Bei „Beste 8“, „Beste 16“ und „Alle Plätze“ entstehen weitere Gruppen innerhalb derselben Ausscheidungsrunde. Diese teilen sich nach jeder Runde in Gewinner und Verlierer. Freilose in einer solchen Gruppe führen ohne zusätzliche Partie in die Gewinnergruppe. Bei drei Teilnehmern gibt es nur einen Verlierer der Vorrunde und somit kein Bronzeduell.

Zusatzspiele finden parallel zu den verbleibenden Hauptrunden statt. Bei acht Spielern und vollständiger Platzierung fallen etwa im letzten Durchgang vier Duelle an. Bretter, Bedenkzeiten und Reserve für Stichkämpfe in der Planung berücksichtigen. Die Software berechnet daraus keine verbindliche Dauer und prüft keine Saalkapazität.

Unter **Abweichende Regeln je Runde** können einzelne Vorgaben als JSON hinterlegt werden. Eine Rundennummer zählt ab 1 einschließlich einer etwaigen Vorrunde. Das folgende Beispiel setzt in Runde 2 vier und im Finale sechs Hauptpartien an. Das Bronzeduell hat zwei Rapidpartien und bei Gleichstand wiederholte Blitzpartien.

```json
{
  "2": {"games": 4},
  "final": {"games": 6},
  "bronze": {
    "games": 2,
    "time": "10+5",
    "rating": "rapid",
    "stages": [
      {"mode": "sudden", "games": 1, "time": "3+2", "rating": "blitz", "repeat": true}
    ]
  }
}
```

Ohne Sondervorgabe gilt die jeweilige Hauptrunde einschließlich der Finalregeln. Bei mehreren passenden Vorgaben hat `bronze` Vorrang vor `placement`, dann folgen `final` und die Rundennummer. Jede definierte Sondervorgabe ergänzt unmittelbar die Turniergrundregeln. Eine eigene Stufenliste ersetzt alle bisherigen Stufen.

## Wertung und Schutz vor falschen Zuordnungen

Die gespeicherten Kennungen sind `event` (aufgelöst zur Turnierdisziplin), `classic`, `dwz`, `rapid`, `blitz`, `960` und `none`. Hauptpartien übernehmen standardmäßig die Disziplin. Stichkämpfe einschließlich Armageddon sind standardmäßig ungewertet. Die externe Kennzeichnung dient der Zuordnung, eine Übermittlung an Verbände findet nicht statt. Nur in einem intern gewerteten Chess960-Turnier gehen tatsächlich gespielte, mit `960` markierte Partien in die Glicko-2-Periode ein. Die allgemeine Spielerstatistik zählt gespielte Partien weiterhin unter der Turnierdisziplin.

Bei bereits gemeldeten Ergebnissen ist ein Farbtausch im Duell gesperrt. Die Korrektur eines Ergebnisses darf keine gespielte Stichkampfpartie überflüssig machen. Ein Siegerwechsel nach der Folgeauslosung ist nur im festen Hauptbaum bei genau einer Folgerunde mit ausschließlich ungespielten betroffenen Partien möglich. Die Turnierleitung prüft die angezeigten Rundennummern und Bretter und bestätigt die Neuanlage ausdrücklich. Geänderte Folgepartien erhalten neue IDs. Bei dynamischer Neusetzung, Doppel-K.-o. oder einem betroffenen laufenden Platzierungspfad bleibt der nachträgliche Siegerwechsel gesperrt. Abgeschlossene Turniere bleiben unveränderlich.

## Speicherung und Tests

- `tournaments.ko_rules` enthält die geprüften Regeln und Rundenvarianten. `ko_plan` hält die ursprüngliche Setzung und den Umfang der Platzierungsspiele fest.
- `single_games.ko_meta` enthält pro Partie die Stufe, Partie innerhalb der Stufe, Entscheidungsart, Uhr, Wertung und den Startplatz der Gruppe. 1 kennzeichnet den Hauptbaum. Ein Duell wird innerhalb einer Runde über das ungeordnete Spielerpaar identifiziert.
- `single_games.result` enthält das tatsächliche Ergebnis. `single_games.ko_winner` kennzeichnet auf der entscheidenden Partie den Duellsieger. Die Auswertung berechnet ihn aus den Partien erneut. Ergebnisspeicherung, Folgespiele und Rundenstatus laufen gemeinsam unter Turniersperre in einer Transaktion.
- `php tests/duels.php` prüft Stufen, Farbwechsel, Gebote und vollständige Platzierung bis 1.025 Teilnehmer. `php tests/rating-service.php` prüft zusätzlich Datenbankzustände, Korrekturen und die Abgrenzung von Glicko-2 mit dem SQLite-Testadapter. `python tests/duel-editor.py` prüft die mobile Chromium-Ansicht und die tatsächliche PHP-Verarbeitung der Vorlage.
- Für die Abnahme zusätzlich gleichzeitige Ergebniseingaben mit zwei berechtigten Konten, Veröffentlichung mit eingeschränkten Namen und Uhrvorgaben am konkreten Spielort prüfen. Der SQLite-Testadapter ersetzt keinen InnoDB-Sperrtest.
