# MateMate Chess 1.0.1 · Prüfung vom 17.12.2026

## Lokale Ergebnisse

Ausschließlich künstliche Daten. PHP 8.3.20, MariaDB 11.4.8, Joomla 5.4.7 und 6.2.2. Die Standorte des Vereins wurden nicht verändert.

| Prüfung | Beobachtung |
| --- | --- |
| Alle 38 Dateien direkt in tests/*.php jeweils mit php ausgeführt | Erfolgreich, einschließlich Profile, Rundung, Datenschutz, Katalog, Wertungen und Terminplanung. Der zunächst fehlgeschlagene Gleichstandstest bestand einzeln und im vollständigen Wiederholungslauf. |
| php -l auf 125 Dateien, XML-Parser, Schlüssel der DE/EN-Sprachpaare | Erfolgreich, keine doppelten COM-Schlüssel |
| Python in tests/*.py | Acht Programme einschließlich Releaseprüfung, OpenSkill-Referenz, Browser-, Layout- und Planungstests bestanden |
| Neuinstallation per cli/joomla.php extension:install | Beide Joomla-Versionen, elf Integrationsskripte aus tools/joomla-ci.sh bestanden. Erstlauf Joomla 5 vor abschließender Normalisierung der Zeilenenden. |
| upgrade-browser.py mit Installationspaket über com_installer | Bei laufendem Turnier zunächst blockiert, nach Zielbestätigung auf 1.0.1 aktualisiert. Kanal RC erhalten. Keine automatische Installation. |
| Datenvergleich über den Versionswechsel | Prüfsummen von Spielern, Ratings, Anmeldungen, Prognosen und Kataloglinks sowie ausgewählte Felder von Turnieren, Partien, Modellhistorien und Katalogen verglichen. Joomla 5 gleich. Erster Lauf Joomla 6 mit nicht aufgeschlüsselter Abweichung. Unabhängige Neuinstallation 1.0.0 und Wiederholung mit protokollierten Werten gleich. Ursache des ersten Signals ungeklärt. Keine rückdatierten Prognosen oder zusätzlichen Anmeldezeiten in den Altbeständen. |
| overview-browser.py | Dashboard, Turnierzeiten einschließlich Mitternacht, Filter, Listenbreiten 1366 und 1920 und öffentliche Navigation bestanden. Joomla 6 zusätzlich mit Spielleiteransicht, Korrekturauswahl, Tastaturbedienung der lokalen Roadmap offline in Hell/Dunkel bei 390, 768 und 1366 Pixeln |
| joomla-stable101.php auf beiden aktualisierten Systemen | Unabhängige PHP-Prozesse auf derselben Paarung, genau eine von zwei widersprüchlichen Meldungen angenommen. Korrektur und Abschluss erhalten ursprüngliche Prognose. Nur das gewertete Turnier ändert Modellstände. |
| Notfalllöschung | Gastzugriff, falscher Vorschauwert und fehlende Zusatzbestätigung abgelehnt. Beide Serienoptionen, geteiltes Turnier, Einzellöschung, fortbestehende Historie und Wertungen geprüft. |

## Nachstellen

Nur auf isolierten lokalen Testinstallationen mit künstlichen Daten. Je Integrationsskript etwa `php tests/integration/joomla-stable101.php SITE --synthetic-local-test`. Für Chromium MM_QA_USER und MM_QA_PASSWORD lokal setzen, dann `python tests/integration/upgrade-browser.py http://127.0.0.1:19005 dist/MateMate_Chess_1.0.1.zip --synthetic-local-test` auf der vorbereiteten 1.0.0 mit laufendem Turnier. Anschließend MM_QA_CHANNEL auf rc und `python tests/integration/overview-browser.py http://127.0.0.1:19005`. Paketbau mit `python tools/build.py`. Die CI führt zusätzlich die Joomla-Suiten mit MySQL aus.

## Sicherheitsprüfung und verbleibende Abnahme

Geprüft wurden insbesondere die neuen Backend-Aufrufe, Token- und Rechteprüfungen, Bestätigungen, Kontaktfreigaben, Identitätskonflikte im Import und Schutz vor veralteten Ergebnissen. Die Tests ersetzen kein externes Audit. Der Konkurrenztest prüft den Dienst über zwei Datenbankverbindungen, keine zwei angemeldeten Browserkonten.

Weitere Abnahme in #24, #26 und #28–33. Ausstehend sind insbesondere Rückmeldungen der Weihnachtsfeier, lückenlose Varianten- und Rollenmatrix, Cache- und Lastverhalten, konkurrierende Installationen, unterbrochene Migrationen, historische Altlasten und die standortbezogene Generalprobe. Browsergrößen sind simuliert. Keine Aussage über alle physischen Geräte oder Hostingkonfigurationen. Vor dem Vereinsbetrieb Dateien und Datenbank sichern und die Rücksicherung vor Ort prüfen.
