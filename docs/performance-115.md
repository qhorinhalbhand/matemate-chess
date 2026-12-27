# RC5 · Lokaler Last- und Wiederherstellungstest

Am 27.12.2026 auf Windows mit PHP 8.5.14 CLI, Joomla 6.2.2 und MySQL 8.4.10. Isolierte Neuinstallation auf Loopback mit eigener Datenbank und synthetischen Daten. Das Joomla-Paket hatte die SHA-256-Prüfsumme `1866010a481cd5c089ab14c839849dcc345427343f0b372ad402a92a23ef6263`. Vor und nach der Installation des Komponenten-ZIP per Joomla-CLI war behaviour/compat6 auf 0. Das lokale Zwischenpaket hatte die SHA-256-Prüfsumme `c0bb9c7fdc7ca114bd07bdb77831737697217861dc5e3720867bb0347f4d8ce8`. Die zweite Paarungsmessung erfolgte auf derselben Installation nach Austausch ausschließlich von SingleEngine.php. Die Prüfung des endgültigen Release-ZIP ist separat nachzuweisen.

## Messverfahren

`tests/integration/load115.php` mit einer **leeren Wegwerf-Installation** und eigener MySQL-Datenbank sowie gleichnamigem Benutzer mmci115load, Präfix ci_, 127.0.0.1:43335 und Joomla-Administratorkonto ciuser verwenden. Der Test verändert synthetische Turniere und stellt alle gesicherten Komponententabellen wieder her. Aufruf für einen vollständigen Lauf mit dem jeweiligen Installationspfad über `php -d memory_limit=512M tests/integration/load115.php /pfad/zur/installation --synthetic-local-test`. Für die Messung wurden auch einzelne Phasen separat gestartet.

Einzelmessungen über hrtime in Millisekunden. SQL bezeichnet die Differenz des Joomla-Datenbankzählers. MiB ist der PHP-Speicherhöchststand des Prozesses während des Schritts einschließlich bereits geladener Daten. Parallel liefen weitere Tests auf dem Rechner. Die Systemlast schwankte. Die Werte sind keine garantierten Antwortzeiten.

## Schweizer Vereinsmodus mit Chess960

Jeweils die erste Runde mit gleich bewerteten Teilnehmern, sofortiger Veröffentlichung und anschließendem Tabellenabruf. Außer den beiden Paarungsspalten beziehen sich die Messungen auf den zweiten Lauf.

| Teilnehmer | Aufnahme ms / SQL | Paarung vorher ms | Paarung danach ms / SQL / MiB | Tabelle ms / SQL |
|---:|---:|---:|---:|---:|
| 16 | 98,19 / 69 | 192,96 | 59,31 / 35 / 12,80 | 5,31 / 4 |
| 32 | 218,66 / 132 | 409,80 | 106,48 / 51 / 13,03 | 5,89 / 4 |
| 64 | 386,31 / 260 | 2.093,60 | 160,58 / 83 / 13,87 | 10,53 / 4 |
| 128 | 819,72 / 516 | 6.028,83 | 286,74 / 147 / 17,23 | 11,40 / 4 |
| 256 | 1.339,41 / 1.028 | 29.563,37 | 688,72 / 275 / 30,71 | 28,80 / 4 |

Ohne vorangegangene Partien hat jeder Spieler dieselbe Zahl zulässiger Gegner und eine leere Farbhistorie. Die Suche spart in diesem Fall das wiederholte Zählen sämtlicher Gegner. Für jeden ausgewählten Spieler wird die Punktgruppe einmal bestimmt. Die übrigen Regeln, Suchgrenzen und Farbentscheidungen bleiben erhalten. Die fünf Tests in `tests/single-pairing.php` bestanden einschließlich Setzfolge, alternierender Farben und Freilos für 256 und 257 Teilnehmer. Die frühere Implementierung verbrauchte bei 256 Teilnehmern 275 SQL-Abfragen und 30,91 MiB. Die Aufnahme benötigt weiterhin viele Abfragen. Folgerunden mit umfangreicher Gegnerhistorie sind gesondert zu messen.

## Weitere Messungen

| Aufgabe | ms | SQL | MiB |
|---|---:|---:|---:|
| 100 Spieler lesen | 9,03 | 1 | 12,67 |
| 500 Spieler lesen | 52,41 | 1 | 13,44 |
| 2.000 Spieler lesen | 168,41 | 1 | 16,38 |
| Gemeinsame Suche Test1999 | 199,07 | 10 | 13,23 |
| Gemeinsame Suche Sample1999 | 182,45 | 7 | 13,24 |
| Gemeinsame Suche 9199925 | 485,65 | 7 | 13,26 |
| Beamer-Paarungen mit Stellung, 256 Spieler, JSON | 566,82 | 9 | 13,51 |
| Beamerabruf ohne Änderung | 15,61 | 2 | 12,97 |
| 960 Diagramme für Druck-HTML erzeugen | 84,64 | 0 | 12,90 |
| Blitz, 3 Runden | 2.202,12 | 388 | 12,97 |
| Rapid, 3 Runden | 2.140,34 | 388 | 12,97 |
| Chess960, 5 Runden | 3.545,06 | 631 | 13,02 |
| Öffentliche Serienwertung | 92,03 | 23 | 12,99 |
| Serienexport aus geladenen Daten | 27,40 | 0 | 17,38 |
| Historienimport mit Sicherung | 505,82 | 140 | 38,44 |
| Sicherung | 295,71 | 68 | 43,20 |
| Sicherung prüfen | 130,60 | 28 | 43,29 |
| Wiederherstellung einschließlich Sicherheitssicherung | 13.131,48 | 6.079 | 54,92 |

Die kombinierten Suchläufe verwendeten 2.000 interne Spieler sowie je 50.000 lokale synthetische DSB- und FIDE-Einträge. Die Kataloge gehören gemäß Sicherungskonzept nicht zur Vollsicherung.

Im PSV-Triathlon spielten dieselben 20 Personen Blitz 3+2, Rapid 15+5 und Chess960 10+3. Die Zeiten umfassen Auslosungen, Ergebnismeldungen, Korrekturen am ersten Brett und Abschluss. In der zweiten Chess960-Runde wurde ein dauerhafter Rücktritt erfasst. Alle 20 Serienwertungen enthalten jeweils zwei gewertete Turniere bei einem Streichresultat. Die erste Position war ausdrücklich auf 869 gesetzt. Danach folgten 415, 421, 38 und 244.

Der Serienexport wurde als Historie in derselben isolierten Datenbank importiert. Nach der Sicherung von 50.002 Byte wurde der Chess960-Plan im Testbestand gezielt geleert. Nach der Wiederherstellung stimmten sämtliche von Archive::rows gelieferten Daten exakt überein. Alle fünf Stellungen waren wieder freigegeben und die Serie enthielt weiterhin 20 Spieler.

## Grenzen

Diese Messreihe erfasst die installierten PHP-Dienste. Sie misst weder Browseraufbau noch PDF-Konvertierung. Große Kalender, Mannschaftsbestände, Serien mit vielen Einzelturnieren, mehrere hundert historische Turniere, parallele Benutzer und Übertragung auf einen zweiten Server wurden in dieser Messreihe nicht geprüft. Auch Preisvergabe, visuelle Diagrammqualität und Rechte einzelner Rollen sind keine Aussagen dieses Lasttests.
