# MateMate Chess 1.0.6 · Stable-Abnahme

Ausgangspunkt ist der praktisch freigegebene [RC](tests-1.0.6-rc.1.md). Die automatisierte Prüfung verwendet ausschließlich synthetische Daten. Verbindlich für die Veröffentlichung ist der erfolgreiche letzte Lauf am [PR #92](https://github.com/qhorinhalbhand/matemate-chess/pull/92/checks) und auf main. Das vollständige Laufprotokoll einschließlich der Versionen und Einzelprüfungen steht in [GitHub Actions](https://github.com/qhorinhalbhand/matemate-chess/actions/workflows/ci.yml).

## Ergebnisse

[Erfolgreicher Integrationslauf](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/50562064207) mit Joomla 6.2.2, PHP 8.5 und MySQL 8.0.46. Alle folgenden PHP-, Browser-, Referenz- und Joomla-Prüfungen bestanden. Lokal bestanden zusätzlich der PHP-Gesamtlauf und die Releaseprüfungen. Kein Test auf MariaDB vorgesehen.

Die erste Prüfung des RC-Updates scheiterte am Versionsvergleich. Beide Upgrade-Sites haben nun eigene Ports und prüfen den aktiven Turnierstatus und die genaue Version vor dem ersten Upload. Der isolierte PHP-Test der Verwaltung erhielt ein Testobjekt für das neue Joomla-Medienformular. Die eigentliche Updatesperre wurde nicht abgeschwächt.

## Prüfumfang und Freigabekriterien

- PHP-Syntax, alle 44 PHP-Testprogramme, fünf Releaseprüfungen, OpenSkill-Vergleich, Paket und Prüfsummen. Erfasst werden auch Rundenrücknahme, Besetzungen, Brettvergabe, Punkte, Korrekturen, Feinwertungen, Setzung, Berechtigungen und unveränderte Wertungsmodelle.
- Manuelle Anlage, Katalog- und Vereinsimporte, Einzelquellen, gemischte Werte, niedrige oder fehlende Werte, abweichende Optionen, wiederholte Übernahme, Herkunft, vorläufiger Status und Historie. Die SQL-Migration 1.0.6 ändert ausschließlich zwei Spaltenvorgaben. Beim Sprung von 1.0.5 kommen die Felder des RC hinzu.
- Playwright Chromium für Layout, Spielerauswahl, Ranglisten, Duelle und Planung. 13 Zeitvorgaben, mehrstufige Kontrollen, Tageswechsel, manuelle Eingaben, Mehrtagespläne und Preisvalidierung. Beamer mit synthetischen HTTP-Antworten, Hell/Dunkel, Farbkontrast, Logos, Rangliste mit und ohne Preise, Seitenwechsel, zwei Tabs und Verlust der Berechtigung.
- Joomla 6.2.2, PHP 8.5 und MySQL mit InnoDB ohne Kompatibilitätsplugin. Frische Installation, elf Integrationsprogramme, öffentliche Profilseite mit beiden Historien und Diagrammen sowie Filter im Browser. Beide Updatewege verwenden getrennte Joomla-Installationen. Prüfen der Ausgangsversion und der Sperre bei laufendem Turnier, gezielte Freigabe, Erhalt von Kanal und Daten. Tabellenprüfsummen oder geordnete Vergleiche der vorhandenen Spalten vor und nach dem Update.
- Der Entwurfsworkflow prüft Paket und SHA-256-Datei nach erneutem Download. Erst nach Vergleich mit dem lokalen Build und Installationsprüfung veröffentlichen. Danach beide öffentlichen XML-Quellen auf Version, Plattform, Download und Prüfsumme prüfen.

## Grenzen

Keine Installation auf Vereinsservern, kein Test mit echten Mitgliederdaten. Keine Abnahme an einem physischen Beamer oder mit allen Drittanbieter-Templates. Die genaue MySQL-Untergrenze 8.0.13 ist keine separat getestete Serverversion. Die browserlokale Beamersteuerung benötigt dasselbe Profil und denselben Ursprung. Nach einem Update auf der Testkopie bitte Logoauswahl mit den tatsächlichen Medienrechten, Projektion im Saal und individuelle Zeitkontrollen prüfen.
