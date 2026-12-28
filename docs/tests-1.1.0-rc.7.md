# Prüfprotokoll · 1.1.0-rc.7

[PR #107 und Prüfungen](https://github.com/qhorinhalbhand/matemate-chess/pull/107/checks) · [Praktische Abnahme](abnahme-117.md) · [Release-Läufe](https://github.com/qhorinhalbhand/matemate-chess/actions)

## Paket und Umgebungen

MateMate_Chess_1.1.0-rc.7.zip umfasst 2.121.464 Byte. SHA-256 `677754244018d2347a26d7bccbbc5d397e6358010e407bd3443c2a4b12027e84`. Der reproduzierbare Build enthält 207 inventarisierte Dateien und das Prüfsummenverzeichnis. Nach dem Merge prüft der Entwurfsworkflow das Paket erneut. Nur für den RC-Kanal. Stable bleibt 1.0.7.

Alle Joomla-Tests laufen mit synthetischen Konten auf wegwerfbaren Installationen. Keine Betreiberinstallation wurde verändert. Getrennte Prüfbereiche sind PHP 8.4 für die automatisierte Suite, PHP 8.5 für die Joomla-Integration mit MySQL und lokal Joomla 6.2.2, PHP 8.5.14, MySQL 8.4.10, deutschsprachige Oberfläche und Chromium. Keine pauschale Aussage über alle PHP-, Browser- oder Templatekombinationen.

## Befunde und Prüfverfahren

- Der isolierte RC6-Vergleich bestand die lokalen PHP- und Browserprüfungen für Gestaltung und manuelle Auswahl. Die SQLite-Testabbildung erzeugte für den neuen BIGINT-Schlüssel des Protokolls einen ungültigen Ersatztyp. Die Testabbildung verwendet nun den SQLite-Primärschlüsseltyp INTEGER. Das produktive Schema behält BIGINT.
- Die PHP-Suiten prüfen unter anderem Gastaufnahme, Zeiträume und Überlappungen, Wechsel und Wiedereintritt, Spielrechte, Erlass und Folgestatus, Zusatzbeträge, Kontaktdaten, eindeutige Nummern und konkurrierende Änderungen. Die Rechteprüfung umfasst 239 Aufgaben und 16 Rollen. [Tabellen, Stichtage und Dubletten](mitgliederdaten117.md) · [Rechte und Kassenwart](rechte110.md).
- Im Joomla-Browserlauf bestanden die Anmeldung einschließlich DSB/FIDE, fremde Objekte, CSRF, erneute Übermittlung, Rollenwechsel und Entzug bei laufender Sitzung. Zehn zusätzliche Joomla-Identitäten prüfen Rechte direkt am Objekt. Separate Browserkonten prüfen den Zugriff auf die Kartei und die Ablehnung unzulässiger Direktaufrufe. Der Kassenwart bearbeitet eine Akte, versucht einen veralteten Schreibzugriff, bestätigt eine Sammelvorschau und prüft die Spalten einer gefilterten CSV. Nicht jeder einzelne Matrixeintrag wurde manuell durchgeklickt.
- Im ersten vollständigen HTTP-Abschnitt meldete PHP 8.5 einen Nullschlüssel bei einem nicht gesetzten Kalenderfilter. Der leere Schlüssel ist jetzt explizit. Ein zusätzlicher Sprachtest erkannte die Kollision zweier neuer Texte mit bestehenden Registrierungsschlüsseln. Die Aktivitätsanzeige verwendet eigene übersetzte Werte. Der korrigierte Sprachtest bestand in Deutsch und Englisch.
- Lokale Browserläufe bestanden fünf Chess960-Runden, D06 mit 64 Feldern in vier Ansichten, Eröffnungspools, Wiederherstellung der gespeicherten Stellungen, Kalenderliste, Monatsansicht, Terminserien, abweichende Farben, Quellenkontrolle, interne Ablage, Wiederherstellung und Kalenderfeed. Die [Quellenprojektion](kalender117.md) nutzt das Turnierdatum auch bei fehlenden verwertbaren Spieltagen. Das konkrete Betreiberereignis lag nicht vor.
- Im [Integrationslauf](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/52198289773) bestanden Neuinstallation, direkter Umstieg und Reparatur. Danach folgten Sprach- und Layoutkorrekturen. Im deutschen Backend belegte die Kartei mit Joomla-Seitenleiste bei 1280 Pixeln anfänglich 1568 Pixel. Breitenbegrenzung am Karteiabschnitt reduzierte die Gesamtbreite in Chromium auf 1280 Pixel. Der Test misst 375, 768, 1366 und 1920 Pixel. Die Tabelle kann intern scrollen.
- Die vollständige CI in [joomla-ci.sh](../tools/joomla-ci.sh) prüft das erzeugte ZIP, deaktiviertes compat6, Neuinstallation, das per SHA-256 geprüfte und mit Testdaten befüllte Original 1.0.7 mit Schutz laufender Turniere und bestätigtem Update sowie erneute Installation desselben RC7-Pakets. Verglichen werden gespeicherte Daten vor und nach dem Update, Migrationskennung und bei Reparatur der erneut erzeugte Installationsnachweis. [Prüfstatus je Commit](https://github.com/qhorinhalbhand/matemate-chess/pull/107/checks) ist maßgeblich. Eine vollständige Kette aller früheren RCs ist ab RC7 nicht gefordert.

## Grenzen und Freigabe

Mitgliederdaten zweier Profile werden bei Konflikten gesperrt und müssen bewusst abgestimmt werden. Keine automatische Konfliktauflösung, keine Zahlungsverwaltung. Die Diagnose von Menüfiltern simuliert keine fremde Sitzung. Bei Überschreitung der Uploadgrenzen kann schon der Webserver die Anfrage abweisen, bevor MateMate eine Meldung ausgeben kann. [Installationsalternativen](updates.md).

Die praktische Vereinsabnahme einschließlich echter Projektionshardware, individueller Menü- und Gruppenkonfiguration und Rücksicherung auf der Betreiberplattform bleibt unter [#94](https://github.com/qhorinhalbhand/matemate-chess/issues/94) und [#108](https://github.com/qhorinhalbhand/matemate-chess/issues/108) offen. Keine Stable-Freigabe.
