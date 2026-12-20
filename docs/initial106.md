# Anfangswertungen ab 1.0.6

Unter **Komponenten → MateMate Chess → Optionen** gibt es jeweils einen Bereich für die Anfangswertung von Tandem und Chess960. Änderungen gelten nur für neue Spieler.

## Manuelle Anlage

Beide Felder zeigen zunächst den jeweiligen Festwert, standardmäßig 1200. Eine Eingabe überschreibt diesen Vorschlag. Das optionale Häkchen für Chess960 berechnet den Startwert einmalig nach den Importregeln und ersetzt dabei den angezeigten Eingabewert. Beide Wertungen starten mit null Begegnungen und der bisherigen Anfangsunsicherheit. Bei den Standardeinstellungen erscheinen sie mit Fragezeichen.

## Einzel- und Vereinsimport

Bei einer Neuanlage zählen die gültigen Werte im ausgewählten Katalogeintrag. Der Standard gewichtet die DWZ mit 80 Prozent und die Klassik-ELO mit 20 Prozent und rundet das Ergebnis auf ganze Punkte. So ergeben 1800 und 1900 einen Startwert von 1820. Bei nur einer dieser beiden Zahlen zählt sie vollständig, auch bei einer DWZ von beispielsweise 950.

* **Gewichteter Durchschnitt** erlaubt einen ganzzahligen DWZ-Anteil von 0 bis 100 Prozent. Die übrigen Prozent entfallen auf die Klassik-ELO.
* **DWZ bevorzugen** und **Klassik-ELO bevorzugen** verwenden zuerst die gewählte, danach die jeweils andere Zahl.
* Fehlen beide Zahlen, folgt standardmäßig Rapid vor Blitz und zuletzt der Festwert. Die Reihenfolge lässt sich umkehren. Beide Ersatzquellen können auch einzeln oder zusammen entfallen.
* **Nur Festwert** setzt unabhängig von den Katalogdaten den eingestellten Wert von 100 bis 5000.

Leere, ungültige und mit null gemeldete Zahlen bleiben bei der Schätzung unberücksichtigt. Es gelten die Eingabegrenzen von 100 bis 4000 für DWZ und 100 bis 5000 für ELO.

## Bestand und Nachvollziehbarkeit

Die Anlage speichert im JSON-Feld `model` der Tabelle `#__matemate_ratings` je Wertung unter `initial` die Herkunft, die gewählte Quelle und den Startwert. Bei einer Berechnung stehen dort auch die verwendbaren Eingangswerte und die damaligen Einstellungen. Ein neuer Spieler erhält keinen künstlichen Historieneintrag. Wiederholte Importe, Katalogaktualisierungen und das Update belassen die internen Wertungen und Historien unverändert. Das SQL-Update ändert ausschließlich die beiden Spaltenvorgaben für neue Spieler.

Die [Setzwertung eines Turniers](seed106.md) bleibt eigenständig. Vor der ersten gewerteten Begegnung überspringt die Setzung automatisch ermittelte Startwerte und den unveränderten Festwert. Eine bewusst eingetragene Schätzung ist als interne Schätzung nutzbar. Für ältere Modelle ohne gespeicherte Herkunft bleibt die bisherige Erkennung erhalten.
