# Prüfprotokoll 1.1.0-rc.8

## Nachweise und Grenzen

Nur isolierte Joomla-Installationen und künstliche Daten. Keine Eingriffe beim Betreiber. Die [Prüfläufe zum Pull Request](https://github.com/qhorinhalbhand/matemate-chess/pull/109/checks) enthalten die Ergebnisse je Commit. Maßgeblich für die Freigabe ist der letzte vollständig erfolgreiche Lauf am geprüften Stand. Für die Veröffentlichung muss der Paketbau auf main denselben Inhalt ergeben wie der geprüfte Build.

- Lokal mit PHP 8.5 und MySQL 8.4 LTS unter Joomla 6.2.2 getestet. Die PHP-Prüfungen decken unter anderem Berechtigungen, Gültigkeit alter Zuweisungen, veraltete Bearbeitungsstände, Spielpläne, Datumsgrenzen und Kalenderexport ab.
- Chromium mit echter Joomla-Installation. Fünf Chess960-Runden, Eröffnungsdiagramme in vier Ansichten und Wiederherstellung der gespeicherten Stellungen bestanden. Kalender mit Wiederholungen, Ausnahmen, Absage, Archiv, Modulinstanzen, Mobilansicht, Filtern und Abos bestanden. Die getrennten Menükontexte wurden mit und ohne SEF sowie nach Menüänderung, Deaktivierung und Löschung geprüft. Der Mengentest trennt 271 sichtbare, 13 geschützte und 17 archivierte Testeinträge.
- Mannschaftsführer ohne Backend-Zugang. Browserablauf mit neun Spieltagen, vier Auswärtsspielen, neuem Spielort, Spielerauswahl, Verfügbarkeit, Saisonkopie und Fremdzugriff. Ergänzende Prüfungen für Terminänderung und Wiederherstellung im finalen Lauf. Siehe [Mannschaften](mannschaften118.md).
- Planungsformular mit 360, 768 und 1100 Pixeln, abweichender Browserzeitzone und [Übernachtfall](spielplan118.md). Die CI prüft die komplette Turnierübersicht mit sechs Freitagen.
- Freigabekriterien in tools/joomla-ci.sh umfassen Neuinstallation, direkten Umstieg mit Daten von 1.0.7, Reparatur mit demselben Paket und Datenerhalt nach Deinstallation im isolierten Test. Weitere Prüfungen betreffen PHP 8.4, PHP 8.5, Rollen, konkurrierende Änderungen und Wiederherstellung. Keine Aussage über beliebige Hosting-Konfigurationen oder alle Zwischenversionen.

## Befunde

Fehlende Übersetzungen im Backend ergänzt. Zwei Browserprüfungen trafen durch den neuen Generator zusätzlich eine zweite Schaltfläche. Die Tests wählen gezielt die absendende Schaltfläche. Kalender-Modulprüfungen laufen vor dem Anlegen früherer Mannschaftstermine, damit die Testdaten des nächsten Szenarios die Reihenfolge nicht beeinflussen. Ein separater lokaler Durchlauf mit den großen Kalender-Testdaten vor der Mannschaftssicherung wurde vom Identitätsabgleich abgewiesen. Die Testdaten verwiesen auf die nicht vorhandene Benutzer-ID 1. Mit einem vorhandenen synthetischen Konto bestanden der Neun-Spieltage-Ablauf und der vollständige Datenvergleich nach der Wiederherstellung. Der Identitätsschutz bleibt aktiv. Der Rollentest setzt die interne Sichtbarkeit nach dem Jugendtest zurück. Die Protokollkontrolle unter PHP 8.5 fand Zugriffe mit null als Schlüssel bei fehlender Mannschaftsauswahl und manuell erfassten Terminen im Mannschaftsfilter. Beide Fälle werden nun explizit behandelt. Bei alten Zuweisungen und bisher nicht veröffentlichten Spielterminen wurden zusätzliche Schutzprüfungen ergänzt.

## Abnahme vor Stable

[Praktische Checkliste](abnahme-118.md) und [Sammelissue #94](https://github.com/qhorinhalbhand/matemate-chess/issues/94). Eine erfolgreiche Automatisierung belegt weder die Erfassungszeit ohne Einweisung noch das Verhalten mit dem Vereinstemplate und der realen Rollenverteilung. Diese Abnahme steht aus. Fehler bei Zugriffsschutz, Datenintegrität, Upgrade oder Kernabläufen blockieren Stable. Bei erfolgreicher Abnahme ohne relevante Korrekturen ist kein weiterer RC allein wegen der Versionsfolge erforderlich. Der Ligabetrieb bleibt zurückgestellt.
