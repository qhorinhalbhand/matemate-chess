# Anfangswertungen ab 1.0.6

Unter **Komponenten → MateMate Chess → Optionen** gibt es jeweils einen Bereich für die Anfangswertung von Tandem und Chess960. Änderungen gelten nur für neue Spieler.

## Manuelle Anlage

Das Tandem-Feld zeigt zunächst den Festwert, standardmäßig 1200. Seit 1.0.7 bleibt das Chess960-Feld bei der Anlage leer. So gilt die gleiche Berechnung wie beim Import. Eine Eingabe hat Vorrang, auch wenn sie dem Festwert entspricht. Beide Wertungen starten mit null Begegnungen und der bisherigen Anfangsunsicherheit. Bei den Standardeinstellungen erscheinen sie mit Fragezeichen.

## Einzel- und Vereinsimport

Bei einer Neuanlage zählen die gültigen Werte im ausgewählten Katalogeintrag. Der Standard gewichtet die DWZ mit 80 Prozent und die Klassik-ELO mit 20 Prozent und rundet das Ergebnis auf ganze Punkte. So ergeben 1800 und 1900 einen Startwert von 1820. Bei nur einer dieser beiden Zahlen zählt sie vollständig, auch bei einer DWZ von beispielsweise 950.

* **Gewichteter Durchschnitt** erlaubt einen ganzzahligen DWZ-Anteil von 0 bis 100 Prozent. Die übrigen Prozent entfallen auf die Klassik-ELO.
* **DWZ bevorzugen** und **Klassik-ELO bevorzugen** verwenden zuerst die gewählte, danach die jeweils andere Zahl.
* Fehlen beide Zahlen, folgt standardmäßig Rapid vor Blitz und zuletzt der Festwert. Die Reihenfolge lässt sich umkehren. Beide Ersatzquellen können auch einzeln oder zusammen entfallen.
* **Nur Festwert** setzt unabhängig von den Katalogdaten den eingestellten Wert von 100 bis 5000.

Leere, ungültige und mit null gemeldete Zahlen bleiben bei der Schätzung unberücksichtigt. Es gelten die Eingabegrenzen von 100 bis 4000 für DWZ und 100 bis 5000 für ELO.

## Bestand und Nachvollziehbarkeit

Die Anlage speichert im JSON-Feld `model` der Tabelle `#__matemate_ratings` je Wertung unter `initial` die Herkunft, die gewählte Quelle und den Startwert. Bei einer Berechnung stehen dort auch die verwendbaren Eingangswerte und die damaligen Einstellungen. Ein neuer Spieler erhält keinen künstlichen Historieneintrag. Wiederholte Importe und Katalogaktualisierungen belassen die internen Wertungen und Historien unverändert.

### Einmalige Anpassung in 1.0.7

Das Installationsskript prüft bei Installation und Update den Eintrag `chess960_initial_107` in `#__matemate_migrations`. Es speichert die Änderungen und diese Markierung gemeinsam in einer Transaktion. So bleibt auch eine zweite Installation ohne Neuberechnung, wenn ein Wert zufällig wieder 1500 beträgt. Das Updateprotokoll nennt die Anzahlen der Berechnungen, Modellergänzungen, geschützten und nicht eindeutig automatischen Werte. Modellergänzungen können zugleich Berechnungen sein.

* Nur automatische Chess960-Startwerte von 1500 werden anhand der externen Profilwerte und aktuellen Optionen neu berechnet. Die Herkunft muss im Modell erkennbar sein oder bei fehlenden Herkunftsdaten durch `automatic_960` belegt sein. Eine Zahl von 1500 allein reicht nicht aus. Insbesondere vor 1.0.6 fehlen oft eindeutige Merkmale. Unklare Zahlen bleiben erhalten.
* Gespielte Partien, Wertungsverlauf, Reservierung, eingefrorene Startwertung, Modellrevision und manuelle Korrekturen schützen das Modell. Das Update ändert weder Unsicherheit noch Spielzahl. Das Profil ermittelt den Höchstwert weiterhin aus Profilwert und Verlauf. Ohne Verlauf folgt er dem korrigierten Startwert.
* Fehlt das Modell ohne Hinweise auf Spiel- oder Wertungshistorie, wird es aus dem Profilwert ergänzt. Bei einem fehlenden Wert (0) oder nachweislich automatischen 1500 greift die Berechnung. Es entstehen keine Spiele und keine Verlaufseinträge. Tandem und frühere Turniersetzungen bleiben unverändert.

Die [Setzwertung eines Turniers](seed106.md) bleibt eigenständig. Vor der ersten gewerteten Begegnung überspringt die Setzung automatisch ermittelte Startwerte und den unveränderten Festwert. Eine bewusst eingetragene Schätzung ist als interne Schätzung nutzbar. Für ältere Modelle ohne gespeicherte Herkunft bleibt die bisherige Erkennung erhalten.
