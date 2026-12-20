# Planungshilfe und Preiskategorien ab 1.0.6

Bei einem neuen eintägigen Turnier übernimmt die Planungshilfe das Turnierdatum für den ersten und letzten Tag sowie die Rundenzahl als Tagesmaximum. Für Formate mit automatischer Rundenzahl kann dazu die erwartete Teilnehmer- oder Teamzahl angegeben werden. Der erste Rundenbeginn ergibt sich aus der Anmeldezeit plus Anmeldedauer. Läuft die Anmeldung über Mitternacht, verschiebt sich der erste Spieltag entsprechend.

Jedes manuell geänderte Feld behält seinen Wert. Beim Wechsel zu mehreren Spieltagen bleiben manuelle Angaben erhalten. Für die automatischen Felder gilt dann zunächst eine Runde pro Tag ohne Enddatum. Die Planungshilfe ändert gespeicherte Spieltage und Startzeiten erst nach Übernahme eines Vorschlags und Bestätigung beim Speichern.

## Rundendauer

Die Schätzung addiert Grundzeit und Inkrement pro Zug für beide Spieler und rundet auf volle fünf Minuten auf. Sie verwendet die Einteilung der Zeitkontrollen aus dem Regelprofil. Ab einer Grundzeit inklusive 60 Inkrementen von mindestens 60 Minuten pro Spieler rechnet sie mit 60 Zügen, sonst mit 40. Das gilt auch für Chess960. Beide Tandembretter laufen parallel. Pausen werden gesondert geplant.

Beispielsweise ergibt 15+10 rund 45 Minuten. Bei mehrstufigen Angaben wie 90/40 + 30/Rest + 30 s werden alle Zeitbudgets addiert und das Inkrement für die ganze Partie angesetzt. Das ergibt 300 Minuten. Leere, unlesbare oder außerhalb des Tagesrahmens liegende Angaben führen zu 60 Minuten. Die Schätzung garantiert keine Höchstdauer. Eine manuelle Eingabe bleibt bis zum Klick auf „Automatisch berechnen“ erhalten.

## Preise

Die zunächst geschlossene Überschrift zählt die Kategorien mit positivem Punktwert einschließlich der drei Platzpreise. Zum Bearbeiten die Überschrift anklicken oder per Tastatur öffnen. Doppelte Prioritäten, fehlende Pflichtgrenzen und andere Eingabefehler öffnen den Abschnitt beim Speichern. Nach einer serverseitigen Ablehnung gelten wie bisher die zuletzt gespeicherten Werte beziehungsweise die Vorgaben für ein neues Turnier.
