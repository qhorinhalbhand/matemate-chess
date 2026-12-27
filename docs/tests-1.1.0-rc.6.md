# Technisches Prüfprotokoll · MateMate Chess 1.1.0-rc.6

[Änderungen und Prüfläufe von PR 105](https://github.com/qhorinhalbhand/matemate-chess/pull/105/checks) · [Praktische Checkliste](abnahme-116.md) · [Offene Vereinsabnahme](https://github.com/qhorinhalbhand/matemate-chess/issues/94)

## Prüfbasis

Lokale, getrennte Joomla-6.2.2-Installationen mit PHP 8.5.14, MySQL 8.4.10, Atum und Cassiopeia. Synthetische Daten, Chromium über Playwright. Das installierte Paket enthält 203 Dateien einschließlich des Prüfsummeninventars. SHA-256 `be6dfcaf7b8575c7c6e872158e39c496cf9a9eaf779a294485f84c6a38329b8f`. Der deutsche Neutest mit vollständigem ZIP (3a21d27a…) ging der letzten Korrektur im Kategoriedialog voraus. Der vollständige englische Integrationslauf prüft das neu gebaute Paket einschließlich der Kategorieverwaltung. Keine Komponentendateien im installierten System ausgetauscht.

## Befunde und Prüfungen

- Bei gleicher synthetischer Belegung und 1440 × 900 sank die gemessene Höhe der ersten acht Listeneinträge von rund 1783 auf 292 CSS-Pixel, die Januaransicht 2027 von 4305 auf 583. Das sind Vergleichsmessungen am Testbestand. Titel, Details, Mobilansicht, Filter und Tastaturbedienung separat prüfen.
- Der Test mit 52 wöchentlichen Terminen umfasst Jugendtraining und Vereinsabend über Mitternacht. Die Kalendertests prüfen auch Gruppenrechte, Ausnahmen, Monatslücken, zwei getrennte Modulinstanzen und stabile ICS-Kennungen. Die PHP-Tests decken Zeitumstellung und Ende um Mitternacht ab.
- Die Rollenprüfung fand einen Aufruf ohne Farbwert beim Anlegen einer Kategorie. Der Dialog übergibt jetzt den Leerwert für die graue Standardfarbe.
- Die Atum-Überschrift nahm der Poolauswahl durch ein schwebendes legend Platz weg. Nach der lokalen CSS-Korrektur prüft der Browser die tatsächlichen Breiten bei 375, 768, 1366 und 1920 Pixeln in Hell und Dunkel. Die engere Packung des ZIP hält das Paket unter 2 MiB. Serverlimits für POST und Entpacken bleiben zu beachten.
- [ECO](eco.md) mit 3865 Varianten und 8801 Zwischenständen überprüft. D06 mit 1. d4 d5 2. c4 ergibt Schwarz am Zug. Alle 64 Felder stimmen in den vier geprüften Ansichten überein. Beamerprüfung bei 1280 × 720, 1920 × 1080 und 3840 × 2160 am simulierten Bildschirm. Das ersetzt keine Prüfung von Helligkeit und Sitzabstand.
- Im deutschen Neutest fünf verschiedene Chess960-Stellungen (869, 625, 616, 871, 770), Rückzug und Turnierabschluss. Fünf individuelle Eröffnungsvorgaben in der Reihenfolge Italienisch, Damengambit, Englisch, Sizilianisch, Französisch. Unveröffentlichte Runde verborgen, gleiche Vorgabe bei Farbwechsel, manuelle Freigabe und festgeschriebene Stellungen geprüft. Ein früherer Durchlauf mit RC5-Upgrade lieferte 869, 218, 866, 585, 541 vor der letzten Layoutkorrektur.
- Nach kontrollierter Änderung und Wiederherstellung identische Datensätze, alle fünf Eröffnungsschnappschüsse und Chess960-Nummern erhalten, keine doppelten Wertungen oder Prognosen. [Inventar und Transfergrenzen](datenverwaltung-110.md). opening_plan wächst von TEXT auf LONGTEXT. Bestehende Pläne bleiben lesbar. Keine neue Rollengruppe, bestehende [Einzelrechte](rechte110.md) gelten weiterhin.
- Lokale PHP-Regression und gezielte Browserprüfungen. Der verbindliche Endlauf für das ZIP ist in GitHub Actions nach Commit einsehbar. tools/joomla-ci.sh prüft MySQL 8.0, Neuinstallation, direkte Aktualisierung von 1.0.7 sowie RC1 bis RC5 mit Bestandsvergleich, aktives Turnier und eine sequenzielle Aktualisierung. Englische CI und deutsche lokale Stichproben bilden keine vollständige Kreuzprüfung aller Sprachen, Auflösungen und Zustände.

## Grenzen

Keine Installation beim Betreiber. Weitere Joomla-Versionen, Drittanbieter-Templates, andere Browser, echte Touchgeräte, reale Projektoren und Drucker, externe Zielprogramme für Kalender und TRF, unabhängiges Sicherheitsaudit und Last unter realen Vereinsbedingungen sind durch dieses Protokoll nicht nachgewiesen. Keine Aussage über eine offizielle FIDE-Anerkennung. Die endgültige Bewertung erfordert die [Vereinsabnahme](abnahme-116.md). Stable 1.0.7 bleibt bis zu einer eigenen Freigabe bestehen.
