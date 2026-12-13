# MateMate Chess 1.0.0-rc.2 · Abnahme vom 13.12.2026

**Empfehlung für den getrennten Vereins-Testserver.** Der Prüfbranch baut auf main 8e97451 auf. Es gab keinen Zugriff auf die Vereinsserver. Getestet wurde mit künstlichen Personen und Veranstaltungen.

Installationsdatei MateMate_Chess_1.0.0-rc.2.zip mit 79 Einträgen. SHA-256 `2b755101ae484f73811cd92bfcd6d99c71a0de21ec109650b3e4f9419fce0b1b`. [GitHub Actions](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/49097339568) hat für beide Joomla-Versionen denselben Hash erzeugt.

## Tatsächlich ausgeführt

| Prüfung | Beobachtung |
| --- | --- |
| Ausgangsstand | Clean-Export des veröffentlichten RC1-Commits 37288ad, PHP-Suite erfolgreich. Der erste parallele Lauf im Arbeitsverzeichnis hatte bereits neue rote Menütests erfasst und wurde deshalb separat wiederholt. |
| PHP und Paket | 27 direkt ausführbare PHP-Skripte, 400 PASS-Zeilen. Lint für 86 PHP-Dateien, XML-Parser, Vergleich DE/EN-Schlüssel, doppelte Schlüssel, ZIP-Inventar, Hash und CRC erfolgreich. Drei Python-Release-Tests mit künstlichen Feeds bestanden. |
| Joomla | Lokale Neuinstallation und Update von RC1 per Joomla-Installer unter 5.4.7 und 6.2.2 mit PHP 8.3.20 und MariaDB 11.4.8. Dieselben Joomla-Versionen in CI unter Ubuntu mit PHP 8.3.6 und MySQL 8.0.46 neu installiert. |
| Daten | Nach Neuinstallation und Update 21 Tabellen mit gleichen Spalten, Typen, NULL-Eigenschaften und Standardwerten. Bei beiden Updates blieben die verglichenen Stammdaten und Termine, Runden, Prüfsummen von Anmeldungen, Partien, Wertungen und Modellhistorie sowie Joomla-Assets gleich. Alle 13 Altprofile hatten die Voreinstellung full. |
| Joomla-Menüs | Die Prüfsumme der gesamten Menütabelle änderte sich. Bei der kontrollierten Probe hatten die fünf neu registrierten Backendziele andere interne IDs als bei Neuinstallation. Die fünf Ziele selbst waren identisch. Individuelle Vereinsmenüs und Overrides vor Ort überprüfen. |
| Update-Sperren | Aktives Testturnier sperrte das erste ZIP-Update. Nach bewusster versionsgebundener Ausnahme Installation erfolgreich. RC-Kanal und manuelle Suche blieben erhalten. Neuinstallation mit Stable und aktivierter Prüfung. Konkurrierende MariaDB-Verbindungen prüften beide Sperren. Kein erzwungenes Update für den Vereinsbetrieb empfohlen. |
| K.-o. | 153 Teilnehmende mit umgekehrter DWZ-Reihenfolge im Rapid. 103 Freilose an die höchsten Setzplätze, 25 Vorrundenbegegnungen, acht Runden, 152 gespielte Begegnungen. Auch manuelle Neusetzung nach Überraschungssieg geprüft. Algorithmustests bis 1025 Personen, gleiche Wertungen mit reproduzierbar verschiedenen Losen, fehlende Werte zuletzt, Farbwechsel, Stichkämpfe und ältere RC1-K.-o.-Logik. |
| Eröffnungen | Einzel- und Doppelpartiepfade, Vorgabe vor Zufall, Erschöpfung ohne Teilauslosung, Erhalt gespeicherter Zugfolge nach Kataloglöschung, Wertungsquelle und öffentlicher Kommentar. |
| Datenschutz und Bedienung | Tests für Verzeichnis, Ranking, Paarungen, gespeicherte Teamnamen, Partnerhistorie, direkte Profile, Serien und K.-o.-Baum. Chromium prüfte getrennte Gast-, Backend- und Turnierleitungssitzungen, Namensschutz, Kommentaranzeige, laufende Serien, Runden und die Freigabe belegter Personen bei Korrekturen. |
| Planung | Veränderte Feldgröße, Vorschau für 153 Personen und sechs im Doppelrundenturnier, Erhaltung vorhandener Daten und Reservefenster, Warnung und Bestätigung bei Lücken. |
| Darstellung | Browserprüfung mit 1920 und 1366 Pixel Breite, zusätzliche CSS-Prüfung bei 940, 760, 550 und 320 Pixel mit zwei Schriftgrößen. Simulierte helle und dunkle Administratorfarben. |
| Wertungen | Referenzvergleich OpenSkill 6.2.0 mit 512 Begegnungen, maximale absolute Abweichung 7,11 × 10⁻¹⁵. Glickman-Beispiel und Simulationen bestanden. Keine Umstellung des Wertungsmodells. |

## Im Verlauf behoben und erneut geprüft

Die anfänglichen Tests für Menü, Eröffnungen und Schema erkannten fehlende Funktionen. Ein Datenschutztest fand einen personenbezogenen Namen in einem Begründungstext, der für eingeschränkte Profile nun öffentlich unterdrückt wird. Das erste Browser-Skript hatte die Admin-Anmeldung mit der separaten Joomla-Frontend-Sitzung gleichgesetzt. Mit eigener Anmeldung der Test-Turnierleitung bestand der Durchlauf. Nach der Entscheidung für den Losentscheid wurden die Setztests sowie Neuinstallation und RC1-Update mit dem endgültigen Paket wiederholt.

## Sicherheitsprüfung und Einschränkungen

Geprüft wurden bestehende Rollen- und Tokenprüfungen, getrennte Frontendaufgaben, Direktzugriffe auf eingeschränkte Profile, Ausgabemaskierung, verbotene Doppelpaarungen, Abschluss- und Updatesperren. Prüfumfang war die geänderte Komponente. Kein unabhängiges Audit oder vollständiger Test sämtlicher Joomla-Plugins und Caches. Nach dem Update Joomla- und Proxy-Caches leeren. Frei eingegebene Turniernamen, Kommentare und Eröffnungsvorgaben bleiben für die Eingebenden zu prüfen. Initialen allein garantieren keine Anonymität.

Nicht durchgeführt wurden eine Aktualisierung über einen veröffentlichten RC2-Feed, Ausfallversuche mitten in der Schemaänderung, ein kompletter Restore von RC2 mitsamt Website, reale Verbandsimporte, alle mobilen Endgeräte, reale Vereinsrollen und Tests auf Vereinsservern. Die serverseitige Joomla-Aktualisierung wurde lokal mit ZIP geprüft. Erst nach Freigabe den echten RC-Feed prüfen. Stable darf RC2 nicht anbieten.

## Wiederholung

1. Im Repository PHP 8.3 CLI und Python im Suchpfad bereitstellen. Alle tests/*.php einzeln mit php starten, bei Fehler abbrechen. Für PHP-Lint php -l pro PHP-Datei ausführen.
2. Python-Abhängigkeiten aus tools/requirements.txt installieren und Chromium bereitstellen. Mit Python nacheinander tests/admin-theme.py, tests/manual-selection.py, tests/privacy-layout.py, tests/openskill-reference.py und tests/release.py starten. Paket mit python tools/build.py erstellen.
3. Auf leeren lokalen Wegwerfsystemen php tests/integration/joomla-NAME.php JOOMLA_ROOT --synthetic-local-test ausführen. Reihenfolge matemate, rounds, registration, ratings, update-lock, knockout, openings. Ausgaben der letzten Prüfung für die Ereignis-ID verwenden.
4. Für den Browsertest MM_QA_USER und MM_QA_PASSWORD temporär setzen. Für die erweiterte Prüfung MM_QA_OPENING_ID auf die ausgegebene Turnier-ID setzen. python tests/integration/overview-browser.py LOOPBACK_URL ausführen.
5. Separates RC1-Testsystem mit RC1-Testdaten und dem zusätzlichen Argument --prepare-upgrade bei joomla-rounds.php einrichten. Vorher sichern. python tests/integration/upgrade-browser.py LOOPBACK_URL RC2_ZIP --synthetic-local-test ausführen. Dieses Skript aktualisiert die Testinstallation wirklich. Anschließend Daten und Schema vergleichen.
