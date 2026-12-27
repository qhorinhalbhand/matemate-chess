# Eröffnungsvorgaben in RC6

## Einrichten

Ein Einzelturnier mit der Disziplin Eröffnungsvorgabe und Schweizer System anlegen. Bei Doppelpartien gilt dieselbe Vorgabe für Hin- und Rückpartie. Die Auswahl „Eine Eröffnung für das gesamte Turnier“ bindet alle Runden an eine einzige Stellung. Bei einer Eröffnung je Runde ist der Wiederholungsschutz zuerst aktiv.

Als Quelle stehen die gültigen Vereinseröffnungen, eine persönliche Auswahl daraus und ECO-Bereiche aus Verein oder mitgeliefertem Katalog zur Wahl. Mehrere Bereiche mit Komma trennen, beispielsweise `B20-B99, C00-C19, D06`. Die Suche filtert die Liste. Bereits gesetzte Häkchen bleiben auch außerhalb der Treffer erhalten. Ein Klick auf eine Zeile öffnet die Vorschau. Die erste Zahl zählt die ausgewählten Varianten, die zweite die verschiedenen Zielstellungen.

Die Obergrenze in Halbzügen gilt zunächst für alle Zeilen. Null übernimmt die vollständige Zugfolge. Die Pfeilschritte in der Vorschau verändern die Vorgabe der angezeigten Variante. „Vollständig“ setzt nur diese Variante auf die ganze Zugfolge. Eine Änderung der gemeinsamen Obergrenze löscht alle individuellen Kürzungen. Nach drei Halbzügen wie 1. d4 d5 2. c4 ist Schwarz am Zug, nach zwölf Halbzügen sind sechs volle Züge gespielt.

Bei manueller Auswahl jede Runde über „Vorschau zuweisen“ belegen. Im gemischten Verfahren bleiben die gewünschten Zufallsrunden leer. Manuell belegte spätere Runden sind bei aktivem Wiederholungsschutz reserviert. Zugumstellungen, unterschiedliche Schreibweisen und gekürzte Linien mit derselben Stellung ergeben ein Los. Gezählt werden Figuren, Zugrecht, Rochaderechte und tatsächlich nutzbare En-passant-Rechte. Die Zugzähler bleiben bei diesem Vergleich außer Betracht. Verschiedene Stellungen mit gleichem ECO-Code sind zulässig. Reichen die Stellungen nicht aus, den Pool erweitern, die Zahl der Runden reduzieren oder Wiederholungen zulassen.

## Während des Turniers

Mit E19, J01 und J05 im jeweiligen Turnier kann die Turnierleitung einen noch nicht gestarteten Plan ersetzen. Für unveröffentlichte Turniere gilt zusätzlich C01. Bei automatischer Veröffentlichung zunächst einen Paarungsentwurf erzeugen, wenn die Stellung vorab geprüft oder geändert werden soll. Bei manueller Freigabe bleiben die Eröffnungen auch nach Veröffentlichung der Paarungen verborgen, bis die Turnierleitung die jeweilige Stellung freigibt. Eine feste Vorgabe wird einmal für das Turnier freigegeben. Bei laufendem Spiel ist ein Austausch gesperrt.

Der Plan enthält eine lokale Kopie der zur Auswahl stehenden Vorgaben. Änderungen am Katalog und den Stammdaten haben danach keinen Einfluss. Nach dem Zurücksetzen der Paarungen bleibt die bereits veröffentlichte Vorgabe gebunden. Die RC5-Freitextpläne werden im bisherigen Format weitergeführt. Ohne auswertbare Zugfolge bleibt der historische Text erhalten. Chess960 verwendet sein eigenes Planformat.

## Reproduzierbare Prüfung

- `php tests/plan116.php` prüft Auswahl, Reservierungen, Kürzungen, Transpositionen, Freigabe, Wiederholungsschutz und Altformat.
- `python tests/plan116.py` prüft die deutschsprachige Auswahl mit den echten PHP-Formularen und Chromium. Optional den Pfad zur PHP-Datei als erstes Argument übergeben. Die Antworten der lokalen Vorschau sind Testdaten.
- `php tests/integration/plan116.php <Joomla-Testverzeichnis> --synthetic-local-test` erzeugt synthetische Spieler und zwei Turniere in einer isolierten lokalen Testinstallation. Das Skript protokolliert die gezogenen Stellungen und ihre FEN für den Sicherungsvergleich. Es darf nur auf einer entbehrlichen Testinstallation ausgeführt werden.
