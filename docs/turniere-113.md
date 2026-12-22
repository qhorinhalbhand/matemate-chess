# Turniere anlegen und bearbeiten

Unter **Turniere** steht die Vorlagenauswahl über dem leeren Formular, sobald eine Vorlage verfügbar ist. Im geöffneten Turnier lässt sich der Entwurf auch aus einer Kopie erzeugen. Teilnehmende, Preise und Offizielle werden dabei nur auf Wunsch und mit den jeweiligen Rechten übernommen. Bei der Anlage aus dem Kalender gelten dessen Termin und gegebenenfalls Ort.

1. Namen und Turnierart wählen. Bei Einzel die Disziplin festlegen. Beim Aufruf aus einer Serie den Serienbezug prüfen.
2. Datum und Ortszeit eintragen. 18 Uhr und 30 Minuten Anmeldung ergeben einen Beginn um 18.30 Uhr. Mit 0 Minuten beginnt das Spiel um 18 Uhr. Für mehrere Spieltage die Zeitplanung öffnen und einzelne Daten oder eine Folge eintragen. Beim Aufruf aus der Serie kann der hinterlegte Ort übernommen werden.
3. Paarungssystem und gegebenenfalls Runden einstellen. Bei K.-o. lassen sich Qualifikation, Entscheidungsregeln und Phasen anpassen. Für Vorgabeturniere steht das Schweizer System mit Einzel- oder Doppelpartien zur Wahl. Die Eröffnungen vor der Auslosung im Turnier hinterlegen.
4. Eine Bedenkzeit auswählen oder selbst eingeben. 10+3 bedeutet zehn Minuten mit drei Sekunden Inkrement. Mehrstufige Kontrollen sind ebenfalls möglich.
5. Rating und Feinwertungen getrennt festlegen. Standard übernimmt die passende Vorgabe des Vereins. Alternativ eine Wertungsvorlage oder eigene Reihenfolge wählen. Pfeile verschieben Kriterien, die Auswahl „Info“ zeigt sie ohne Wertungswirkung.
6. Unter Organisation nur diejenigen Kontaktdaten freigeben, die öffentlich sichtbar sein sollen.
7. Altersbezug, Sonderpreise, Prioritäten und Preisangaben prüfen.
8. Namensanzeige und Veröffentlichung festlegen. Vor dem Speichern die Zusammenfassung kontrollieren, auch bei einem Start nach Mitternacht.

Im vorhandenen Turnier bleiben Änderungen getrennte Aktionen. Was sich bearbeiten lässt, hängt von Status, Regelprofil und Berechtigungen ab. Beim Wechsel der Turnierart zuerst eigene Eingaben prüfen. Das leere Formular kann dabei neu geladen werden.

## Reproduzierbare Prüfung

- \`tests/rankings.php\` prüft erlaubte und unzulässige Feinwertungen.
- \`tests/rating-service.php\` bindet \`tests/fixtures/rankings.php\` ein und startet Rapid 10+3, Jugendblitz und Monster-DYP 5+0 mit sieben geplanten Runden. Die Eröffnungsprüfung steht in \`tests/fixtures/openings.php\`.
- Auf einer isolierten Joomla-Installation mit synthetischen Konten \`python tests/integration/tournament-browser.py http://127.0.0.1:PORT\` ausführen. Die Umgebungsvariablen \`MM_QA_USER\` und \`MM_QA_PASSWORD\` dienen der Anmeldung. \`MM_QA_SCREENSHOTS\` gibt optional das Ziel für Bildschirmfotos an. Die Browserprüfung erzeugt Entwürfe und liest gespeicherte Werte aus der Bearbeitung. Sie ersetzt keine Abnahme des vollständigen Turnierverlaufs.
