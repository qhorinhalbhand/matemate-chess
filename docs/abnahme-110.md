# Betreibercheck 1.1.0

## Auf dem neuen Testsystem

- [ ] Joomla 6 ab 6.2.2, PHP 8.5, MySQL 8.4 mit InnoDB und Zeitzone kontrollieren. [Installations-ZIP](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip) mit [SHA-256](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip.sha256) vergleichen, installieren und Versionsanzeige prüfen.
- [ ] Nur synthetische Spieler anlegen. Optionen und Rollen mit getrennten Konten für Vorstand, Kasse, Jugendwart und Mannschaftsführung prüfen. Als Gast keinerlei interne Menüs, Kontaktdaten oder Beiträge sichtbar.
- [ ] Erst ohne Kartei Gast und Mitglied testen. Dann Kartei aktivieren. Austritt zum Jahresende und Wiedereintritt eingeben. Auf neue Leerzeile achten. Zusatzbeitrag Ja und Nein anwenden, Anzahl und erlaubte CSV-Spalten vergleichen. Kassenwart darf keine Turniere leiten.
- [ ] Saison mit Teams zu acht, sechs und vier Brettern anlegen. Gegner ohne Ort, mit einer Halle und drei Hallen testen. Neun Termine inklusive Auswärtsspiel speichern. 90+30 ergibt vier Stunden. Eine Dauer überschreiben, erneut öffnen und zu Automatik zurückkehren.
- [ ] Erwachsene und U20 mit demselben Spieler anmelden. Nummern 1–8, 9–14, 15 ff. sowie 1001 und 2001 prüfen. Verfügbaren Spieler besetzen und entfernen. Die Rückmeldung bleibt, die unteren Bretter rücken auf. Fremdzugriff verweigert.
- [ ] Heim- und Auswärtstitel mit U14 prüfen. Für ein öffentliches Spiel Aufstellung zunächst verbergen, dann testweise freigeben. Namen und Jugendgrenzen im Gastfenster prüfen. ICS ohne Aufstellung oder private Hinweise öffnen.
- [ ] Vereinskalender, getrennte Joomla-Menüs, Kategorie und Ausnahmefarbe einer Wiederholung prüfen. In Liste und Archiv blättern. Monat und Abo müssen vollständig bleiben.
- [ ] Turnier über Mitternacht, Anmeldung, Rapid, Monster-DYP, Chess960, Vorgabe und Beamer testen. Eine Ergebniskorrektur vornehmen. Wertungen nach Abschluss prüfen. PDF und TRF mit den erwarteten Listen vergleichen.
- [ ] Sicherung erstellen und auf einer separaten Kopie wiederherstellen. Einen Probelauf mit einer geschützten Kopie von 1.0.7 durchführen. Personen, Verknüpfungen, ACL, Serien, archivierte Tabellen und Wertungshistorien vor und nach dem Update vergleichen.

## Auf dem Produktivsystem durch den Betreiber

- [ ] Wartungsfenster wählen. Eingaben anhalten, laufende Turniere abschließen, konsistente Sicherung von Dateien und Datenbank sowie geprüften Rückweg bereithalten.
- [ ] Unter PHP 8.5 direkt von 1.0.7 aktualisieren. Keine Deinstallation. Stable-Quelle und Version 1.1.0 prüfen. Keine alten RC-Testdaten einspielen.
- [ ] Spielerzahlen, Saison, Serienpunkte, Ergebnisstichproben, Wertungsverläufe, Benutzerrechte und Menüziele mit dem Ausgangszustand vergleichen. Gästeansicht und Zugriffsgrenzen mit getrennten Konten kontrollieren.
- [ ] Erst nach Prüfung benötigte Zusatzfunktionen und Kalenderfreigaben aktivieren. Bei Daten- oder Rechteabweichungen Betrieb anhalten, Befund ohne private Daten dokumentieren und bei Bedarf den gemeinsamen Sicherungsstand wiederherstellen.
- [ ] Ergebnis mit Datum und offenen Punkten unter [#94](https://github.com/qhorinhalbhand/matemate-chess/issues/94) dokumentieren. Sicherheitsmeldungen ausschließlich [vertraulich](https://github.com/qhorinhalbhand/matemate-chess/security/policy) abgeben.
