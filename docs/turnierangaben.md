# Turnierangaben in MateMate Chess 1.0.0-beta18

## Beginn und Bedenkzeit

Im Backend unter **Turniere** beim Anlegen das Datum und optional die Uhrzeit am Spielort eintragen. Bei einem offenen Turnier lassen sich die Angaben unter **Turnierbeginn und Bedenkzeit ändern** bearbeiten. Eine leere Uhrzeit lässt das Datum allein stehen. Eine ausdrücklich eingetragene Uhrzeit von 00:00 bleibt sichtbar. Es findet keine Zeitzonenumrechnung statt.

Für die Bedenkzeit einen Vorschlag auswählen oder bis zu 160 Zeichen eingeben. Beispiele sind 5+0 für Tandem, 3+2 für Blitz, 15+10 für Schnellschach, 10+5 für Chess960 und 90 min + 30 sek + 30 min für klassisches Schach. Eigene Angaben können etwa die Zahl der Züge bis zum nächsten Abschnitt enthalten. Die Angabe dient der Information. Sie steuert weder die Uhr noch die Auswahl der Wertung.

Die öffentliche Turnierübersicht, das Archiv, der Turnierkopf und die Serientermine zeigen die gespeicherten Angaben. Eine Datumsänderung kann die Altersberechtigung am Turniertag beeinflussen.

## Preise

Bei der Turnieranlage oder unter **Preise konfigurieren** die Preishöhe direkt bei der jeweiligen Kategorie eintragen, beispielsweise 50 €, 25 CHF oder Buchgutschein. Bis zu 60 Zeichen Klartext sind möglich. Eine leere Angabe blendet nur den Betrag aus. Bei Sonderpreisen deaktiviert der Punktwert 0 die gesamte Kategorie. Für eine deaktivierte Kategorie wird kein Betrag gespeichert.

Die öffentliche Detailansicht zeigt die angebotenen Kategorien ohne Punktwerte. Für die Zuteilung gelten die bisherigen Prioritäten und Teilnahmebedingungen. Beim Abschluss werden die Beträge mit den Preisträgern gespeichert. Abgeschlossene Turniere bleiben gesperrt. Frühere Ergebnisse bleiben unverändert.

## Technische Hinweise

Die optionalen Spalten event_time und time_control in der Turniertabelle bleiben nach dem Update für bestehende Datensätze leer. Die Preiskonfiguration enthält nur bei eingetragener Höhe einen zusätzlichen Schlüssel je Kategorie, etwa rank1_amount. Es gibt keine automatische Währungsumrechnung. Die neuen Felder sind öffentlich. Keine persönlichen Daten in Freitextfelder eintragen.
