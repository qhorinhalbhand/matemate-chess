# Turnierangaben in MateMate Chess 1.0.0-beta19

## Beginn und Bedenkzeit

Im Backend unter **Turniere** beim Anlegen das Datum und optional die Uhrzeit am Spielort eintragen. Bei einem offenen Turnier lassen sich die Angaben unter **Turnierbeginn und Bedenkzeit ändern** bearbeiten. Eine leere Uhrzeit lässt das Datum allein stehen. Eine ausdrücklich eingetragene Uhrzeit von 00:00 bleibt sichtbar. Es findet keine Zeitzonenumrechnung statt.

Für die Bedenkzeit einen Vorschlag auswählen oder bis zu 160 Zeichen eingeben. Beispiele sind 5+0 für Tandem, 3+2 für Blitz, 15+10 für Schnellschach, 10+5 für Chess960 und 90 min + 30 sek + 30 min für klassisches Schach. Eigene Angaben können etwa die Zahl der Züge bis zum nächsten Abschnitt enthalten. Die Grundbedenkzeit bestimmt, ob sich mehrere Spieltage planen lassen. Die Turnierleitung stellt die Uhren vor Ort ein.

Die öffentliche Turnierübersicht, das Archiv, der Turnierkopf und die Serientermine zeigen die gespeicherten Angaben. Eine Datumsänderung kann die Altersberechtigung am Turniertag beeinflussen.

## Spieltage

Unter **Spieltage planen** erhält jedes Datum eine Rundenzahl. Die erste Zeile beginnt mit dem Turnierdatum. Aufeinanderfolgende und getrennte Termine sind möglich. Für zwei Runden am Samstag, zwei am Sonntag und eine spätere Schlussrunde sieht die Eingabe beispielsweise so aus:

```text
2027-01-09 2
2027-01-10 2
2027-01-17 1
```

Die Mindestgrundbedenkzeit beträgt 60 Minuten pro Spieler. Einfache Angaben wie `60 Minuten` und `90+30` liefern die Grundbedenkzeit direkt. Bei mehrstufigem Freitext gibt der Veranstalter die Minuten der ersten Zeitkontrolle im zusätzlichen Feld an. Der Spielplan zeigt die zugeordneten Rundennummern öffentlich im Turnier. Bei Schweizer System und MonsterDYP muss die Summe der konfigurierten Rundenzahl entsprechen. Beim Rundenturnier erfolgt die Kontrolle beim Auslosen anhand des Teilnehmerfeldes.

## Rundenturniere

Bei Einzelturnieren werden die Spieler nummeriert, bei Tandemturnieren die festen oder zuvor zufällig gebildeten Teams. Unter **Startnummern vergeben** lässt sich eine vollständige Nummerierung speichern oder vorab zufällig verteilen. Ohne gespeicherte Nummern lost der erste Start die Nummern mit aus. Die Auslosung schreibt den gesamten Berger-Plan fest. Bei einer Doppelrunde spielt jeder mit vertauschten Farben gegen dieselben Gegner. Spielfreie erhalten null Punkte.

Ergebnisse lassen sich für die erste noch offene Runde melden. Bei Tandem kann die Turnierleitung „kampflos“ zum Sieger markieren. Eine kampflose Partie zählt zum Turnierpunktestand und fließt nicht in die Modellwertung ein. Bereits vor dem Update begonnene Bestandspläne behalten ihre erzeugten Paarungen und ihr bisheriges Verfahren für die ausstehenden Runden.

## Preise

Bei der Turnieranlage oder unter **Preise konfigurieren** die Preishöhe direkt bei der jeweiligen Kategorie eintragen, beispielsweise 50 €, 25 CHF oder Buchgutschein. Bis zu 60 Zeichen Klartext sind möglich. Eine leere Angabe blendet nur den Betrag aus. Bei Sonderpreisen deaktiviert der Punktwert 0 die gesamte Kategorie. Für eine deaktivierte Kategorie wird kein Betrag gespeichert.

Die öffentliche Detailansicht zeigt die angebotenen Kategorien ohne Punktwerte. Für die Zuteilung gelten die bisherigen Prioritäten und Teilnahmebedingungen. Beim Abschluss werden die Beträge mit den Preisträgern gespeichert. Abgeschlossene Turniere bleiben gesperrt. Frühere Ergebnisse bleiben unverändert.

## Technische Hinweise

Die optionalen Spalten event_time und time_control in der Turniertabelle bleiben nach dem Update für bestehende Datensätze leer. Die Preiskonfiguration enthält nur bei eingetragener Höhe einen zusätzlichen Schlüssel je Kategorie, etwa rank1_amount. Es gibt keine automatische Währungsumrechnung. Die neuen Felder sind öffentlich. Keine persönlichen Daten in Freitextfelder eintragen.
