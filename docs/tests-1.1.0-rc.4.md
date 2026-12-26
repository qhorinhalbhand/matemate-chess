# Prüfprotokoll 1.1.0-rc.4

[PR und verbindliche Prüfergebnisse je Commit](https://github.com/qhorinhalbhand/matemate-chess/pull/102/checks) · [Praxis](praxis-114.md) · [Vereinsabnahme](abnahme-114.md)

## Lokal durchgeführt

- PHP 8.5.14, 69 PHP-Skripte in Teilläufen, Theme- und manuelle Auswahltests sowie Release-Tests. Nach Korrektur der Moduswahl im Rücktrittstest und der deutschen Versionsübersicht bestanden. Zusätzlicher isolierter Test für die gemeinsame Abmeldung fester Partner und die Einzelabmeldung bei DYP. Der Schweizer Test umfasst Rapid und Chess960, unveränderte Auslosung, veraltete Bearbeitung und gesperrte Rücknahme nach erneuter Auslosung.
- Alle 960 Positionen, Rückrichtung und Grundstellung 518. TRF16 mit fester Byteposition, Umlauten, FIDE-ID, Remis, kampflosem Spiel, fehlender Begegnung, Freilos und gesperrtem DYP. Kein Nachweis einer offiziellen Anerkennung.
- Isoliertes Joomla 6.2.2, MySQL 8.4.10, PHP 8.5.14, Atum und Cassiopeia mit Entwicklungsständen. Browserkontrollen an 375, 768, 1366 und 1920 Pixeln, hell und dunkel, visuelle Stichproben. Deutsche Turnier- und Mannschaftsmasken, englische Stichproben im Turnierbereich. Chess960-Freigabe, Nr. 0, Bearbeitung und Druck per Chromium. Acht Druckansichten als PDF erzeugt. Deutsche Mannschaftsplanung mit künstlichen Spielern, vier Mannschaften, 8/8/4/4 Brettern, 45 Listenplätzen, Schutz, Tastatur, Ziehen, Verfügbarkeit, Ersatz, Nominierung, Kalender und Rücksicherung. Fehler beim Speichern der Planung korrigiert. Aktive Navigation im geprüften Farbpaar Weiß auf #123b73 mit 11,06 zu 1.
- Rechte und Gültigkeitszeiträume zusätzlich mit synthetischen Berechtigungstests. Keine Arbeit auf Vereinsservern.

## Verbindlicher CI-Umfang

Das Freigabekriterium ist der erfolgreiche Lauf auf dem jeweiligen Stand. Frühere Fehlversuche bleiben sichtbar. Die Tests bauen das Paket, prüfen Neuinstallation, direkte Aktualisierung von 1.0.7, RC1, RC2 und RC3, vergleichen Daten und kontrollieren die Kalenderplatzierung ab RC2. Browser- und Rollenprüfungen, parallele Schreibvorgänge, Sicherung, Wiederherstellung und Paketintegrität gehören zum Ablauf. Das Release wird vor Veröffentlichung aus dem Merge-Commit erneut geprüft.

## Grenzen

Die einzelnen Tests bilden keine lückenlose Kombination aller Sprachen, Auflösungen, Geräte, Rollen und Turnierformen. Der lokale Mannschaftsdurchlauf verwendete ein synthetisches Administratorkonto. Getrennte Konten, Zeitgrenzen und Widerruf werden ergänzend geprüft. Eine komplette Vereinssimulation über zwei Saisons mit allen Funktionsträgern gleichzeitig, echte konkurrierende Nominierungen unter Last, die Kontrolle aller Drucker und Seitenumbrüche und der Import in ein Verbandsprogramm bleiben praktische Prüfungen. Spezielle Spielpläne sind beim automatischen Rücktritt gesperrt. Keine Freigabe für Stable. RC5 umfasst die Gesamtprüfung einschließlich Last, Sicherheit und Migration.
