# Spielerprofile und Ranglisten ab 1.0.1

## Welche Zahlen stehen im Profil?

DWZ und externe Elo-Werte stehen in einem eigenen Abschnitt. Die interne Vergleichstabelle zeigt Tandem (OpenSkill) und Chess960 (Glicko-2). Ein Fragezeichen kennzeichnet eine vorläufige Wertung. Eine Anfangswertung ist auch ohne gespielte Partien möglich.

- Die interne Bilanz berücksichtigt gewertete Begegnungen aus abgeschlossenen Turnieren einschließlich nicht veröffentlichter Veranstaltungen. Tandem zählt Teambegegnungen, Chess960 einzelne Partien nach denselben Wertungskriterien wie beim Turnierabschluss. Die Höchstwertung berücksichtigt auch frühere und manuell korrigierte Modellstände.
- Die öffentliche Partienstatistik zählt gespielte Partien aus abgeschlossenen veröffentlichten Turnieren einschließlich ungewerteter Partien. Im Backend berücksichtigt sie auch unveröffentlichte Turniere. Remis zählen bei der Ausbeute einen halben Punkt. Freilose, kampflose Ergebnisse und manuelle Punktekorrekturen bleiben in beiden Bilanzen außen vor.
- Nach einer administrativen Löschung entfällt die Begegnung aus der Ergebnisbilanz. Gespeicherte Wertungen und die Erfahrung des Modells bleiben erhalten. Bei Abweichung erscheint die im Modell gespeicherte Zahl separat.

Das Diagramm verwendet die Zeitpunkte und Endwerte öffentlich sichtbarer Wertungsänderungen. Die Kontrollkästchen blenden Linien einzeln aus. Bei identischen Zeitstempeln können sich Punkte überlagern. Beide Tabellen bleiben vollständig zugänglich. Nur öffentliche Turniere erscheinen mit Titel. Im Backend bleiben gesicherte Titel gelöschter Veranstaltungen ohne Link sichtbar.

## Verzeichnis und Ranglisten bedienen

Das öffentliche Verzeichnis sortiert absteigend nach DWZ, Tandem, Chess960, Klassik, Rapid und Blitz. Danach entscheiden Nachname, Vorname und Spieler-ID. Ein Klick auf eine Spaltenüberschrift sortiert den gesamten Bestand, ein zweiter kehrt die Richtung um. Fehlende externe Werte erscheinen als Gedankenstrich und bleiben hinten. Der Link oberhalb der Tabelle stellt die Standardsortierung wieder her. Die Verwaltung bleibt alphabetisch.

Beide Ranglisten verwenden zuerst die angezeigte ganzzahlige interne Wertung, dann DWZ und anschließend den Namen und die ID. Das Fragezeichen hat keinen Einfluss auf die Reihenfolge. Die Option für etablierte Wertungen wirkt je Disziplin. Vereins-, Geschlechts- und Altersfilter berücksichtigen nur vollständige öffentliche Profile mit passenden Angaben. Die frühere Aufteilung U18, 18–59 und 60+ wurde mit [1.0.4](guide.md) auf inklusive Grenzjahrgänge und eine mittlere Gruppe von 19 bis 59 umgestellt. Geburtsdaten werden nicht ausgegeben.
