# Prüfprotokoll · 1.1.0-rc.5

[PR #103 mit Prüfläufen](https://github.com/qhorinhalbhand/matemate-chess/pull/103/checks) · [Lastmessungen](performance-115.md) · [Vereinsabnahme](abnahme-115.md)

## Befund und Korrektur

RC4 zeigte ein editierbares Feld für eine spätere Runde mit 518 vor der eingeklappten aktuellen Stellung. Eine bestätigte manuelle Änderung konnte eine nicht freigegebene Stellung ersetzen. Ein schreibender Seitenaufruf ließ sich nicht belegen. Ohne den damaligen Datensatz bleibt offen, ob die beobachtete 518 eine Vorschau oder eine bestätigte Änderung war. Die aktuelle Runde hat nun Vorrang. Freigabe und Zufall sind getrennt. Bestehende Pläne bleiben manuell.

F06 war als geplant gesperrt. Die Beamerlogik behandelte außerdem ein Diagramm als Tabelleninhalt. Das Diagramm hat nun einen eigenen Bereich und eine stellungsabhängige Revision. Die allgemeine Linkfarbe der öffentlichen Komponente konkurrierte mit der Schaltflächenfarbe. Die lokale Regel setzt beide Farben zusammen. Die neue Sprachprüfung erkannte im ersten Durchlauf fehlende Statusübersetzungen der Site. Diese sind ergänzt. Die erweiterte Rechteverwaltung prüft 222 Aufgaben einschließlich D13 und D14.

## Automatisierte Nachweise

- Unveränderte RC4-Basis und RC5 unter PHP 8.5.14. Je 69 PHP-Skripte aus tests, dazu python tests/admin-theme.py und python tests/manual-selection.py. CI führt zusätzlich PHP-Lint, Paket- und XML-Prüfung, Referenz- und Browsertests aus. Befehle in .github/workflows/ci.yml und tools/joomla-ci.sh.
- [Integrationslauf](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/52046800061) mit Joomla 6.2.2, kompatibilitätsfrei, MySQL 8.0, frischer Installation und direkten Updates mit synthetischen Daten ab 1.0.7 sowie RC1, RC2, RC3, RC4. Ursprüngliche ZIPs mit SHA-256, Feldvergleich und aktiver RC2-Sonderfall. Separate leere Folge 1.0.7 → RC1 → RC2 → RC3 → RC4 → RC5. Im Anschluss Fünfrundentest mit getrennten Konten. Der jeweils letzte Lauf im PR ist für den Paketstand maßgebend.
- Lokal zusätzlich Joomla 6.2.2 mit PHP 8.5.14 und MySQL 8.4.10. Vor und nach Installation war behaviour/compat6 ausgeschaltet. Auf leerem und befülltem Ziel Sicherungen verglichen. Ohne vorhandene Ziel-UUID wechselt created_by bewusst auf 0. Lokal vorhandene Eigentümer bleiben erhalten.
- Installation des ZIP aus fac4856. Zwanzig Personen, fünf Schweizer Runden 10+3, Nr. 869 vor Freigabe festgelegt, anschließend 123, 303, 740 und 406. Spieler nach Runde zwei zurückgezogen. Browser für Turnierleitung, Beamer, Gast und Administration getrennt. Automatische Aktualisierung, verdeckte Stellung vor Freigabe, Abschluss, alle fünf Stellungen und exakte Wiederherstellung geprüft. Zusätzliche Testläufe können andere Nummern enthalten.
- Anmeldung mit regulärer Turnierleitung und synthetischen Katalogen. [Ergebnisse und Grenzen](registration115.md). Einzeltests für Dubletten und Transaktionsabbruch. 15 getrennte lokale Joomla-Anmeldungen für die Beamerzugriffsprobe. Das Konto für Profil 1 war nur Registered und erhielt keine Joomla-Administrationsrechte. Der echte Administrator wurde separat verwendet. Die Probe ersetzt keine Vollprüfung aller Aufgaben mit jedem Konto.
- Installiertes Joomla mit vier Mannschaften, 55 zusätzlichen synthetischen Spielern, 8/8/4/4 Brettern, Ersatz, Verfügbarkeit, geschützten Plätzen, Kalenderänderung und Absage. Die CI prüft die eingefrorenen Ränge inklusive 1002, 15, 27 und 34. Separate Tests für Widerruf, fremde Objekte, CSRF, konkurrierende Schreibvorgänge und unveränderte Historien.

## Browser und Sichtprüfung

Chromium mit Atum und Cassiopeia. Stichproben auf 375, 768, 1366 und 1920 Pixeln, Hell/Dunkel. Beamer 1280 × 720, 1920 × 1080 und 3840 × 2160. DOM- und Geometrieprüfungen einschließlich der SVG-Figuren, Kontrasttest des Beamerlinks und Vergleich der Stellungen. Sichtproben der Erstellung, Leitung, öffentlichen Stellung, kombinierten Ansicht, Einzelstellung, Schaltfläche, Anmeldung, Rechte, Ranglistenplanung und Druckansicht. Die frühen Aufnahmen stammen aus Arbeitsfassungen, spätere Aufnahmen aus der ZIP-Installation. PDF-Druck für Teilnehmer, Setzung, Paarungen, Endstand, Preise, Zettel, Ausschreibung, Chess960 und Notfallmappe. Bei fünf Diagrammen je 160 SVG-Figuren geprüft. Zwischenstand im automatisierten Turniertest.

Separater deutscher Durchlauf mit vorher eingerichtetem Sprachpaket und Update RC4 → RC5 über den Joomla-Installer. Die fünf Runden mit 869, 807, 655, 786 und 950 sowie die neun PDF-Ausgaben bestanden. Sichtprobe der deutschen Beamer-Schaltflächen.

## Grenzen

Keine Prüfung öffentlicher Vereinsserver. Kein externer Sicherheitstest und keine Bescheinigung vollständiger WCAG- oder FIDE-Konformität. Nicht jede Rechteausnahme, jeder besuchte Link, jeder Drucker oder jede Sprachkombination wurde praktisch erprobt. Keine vollständige simultane Zwei-Saison-Simulation aller Funktionsträger. Keine Lastmessung über hunderte historische Turniere, große Kalender oder alle parallelen Speicherpfade. Bei der lokalen Rechteansicht nach nachträglicher Sprachumstellung waren englische Fallbacks sichtbar. Joomla-Sprachen vor Komponenteninstallation einrichten. Vollständiges externes Joomla-Backup bleibt erforderlich.
