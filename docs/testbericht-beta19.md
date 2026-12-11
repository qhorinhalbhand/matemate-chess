# MateMate Chess 1.0.0-beta19 – Testbericht

10. Dezember 2026. Grundlage war Beta 18 aus Commit `20fdad821f167b38064da1a5daebc3052bad2ced`. Die Tests liefen lokal unter Windows mit PHP 8.3.20 und MariaDB 11.4.8. Für Spieler- und Turnierdaten wurden künstliche Datensätze verwendet.

## Ausgeführte Prüfungen

| Bereich | Ergebnis |
| --- | --- |
| Regression | Auf der Beta-18-Basis bestanden 20 PHP-Testskripte mit 385 PASS-Zeilen. Auf Beta 19 bestanden alle 22 Testskripte mit 396 PASS-Zeilen. Weitere Skripte fassen ihre Assertions in einer Erfolgsmeldung zusammen. |
| Joomla | Je eine Neuinstallation auf Joomla 5.4.7 und 6.2.2 mit neuen Datenbanken, danach Installation des finalen ZIP auf beiden Testseiten. Zusätzlich erfolgreiche Updates von Beta 18 auf je zwei Bestandsinstallationen beider Joomla-Versionen. |
| Bestandsschutz | Vor und nach jedem der vier Updates stimmten je 22 Prüfsummen überein. Verglichen wurden die bisherigen Spalten in 19 Fachtabellen sowie Komponenten-ACL, Einstellungen und öffentliche Menüeinträge. Ein Testbestand umfasste 14 Spieler, 9 Turniere, 13 alte Historieneinträge, 28 Wertungsstände, 24 Modellhistorien, 3 Prognosen, 8 Serien und einen öffentlichen Menüeintrag. Die beiden kleineren Bestände enthielten verknüpfte Katalogdaten. |
| Externe Kataloge | Je 13 Integrationsprüfungen in Joomla/MariaDB unter anderem für Import beider Quellen, Transaktionsrollback, Übernahme von Stammdaten, wiederholte Übernahme, Bestätigung veralteter Daten, Aktualisierung externer Wertungen und Löschung einer Quelle. Interne Spieler, Verbandszuordnungen und der andere Katalog blieben beim Löschen erhalten. |
| Verbandsdateien | Mit den bisherigen cURL-Einstellungen ließ sich lokal TLS-Fehler 60 reproduzieren. Mit dem von Joomla bereitgestellten CA-Bündel antworteten beide offiziellen ZIP-Adressen über HTTPS mit HTTP 200. DSB-Archivstruktur und Kopfzeile sowie FIDE-Archivstruktur und XML-Feldnamen wurden kontrolliert. [Katalogprüfung](katalog-beta19.md) |
| Spielpläne und Kalender | Je sieben Integrationsprüfungen auf beiden Joomla-Versionen. Fünf Spieler im Doppelrundenturnier mit manuellen Nummern, Rückrunde mit Farbwechsel, spätere Schlussrunde, gesperrtes Teilnehmerfeld, kampflose Ergebnisse und Abschluss. Drei zufällig nummerierte Tandemteams spielten drei Runden mit je einem spielfreien Team. Automatisierte Vergleiche prüfen Farben und Rundenfolge gegen die verlinkte Paarungstabelle. |
| Wertungen und Historie | Je zehn Prüfungen im installierten Joomla mit Datenbank und öffentlichem HTTP-Aufruf. Die Teilnehmerauswahl wurde mit bewusst voneinander abweichenden Profil- und Glicko-2-Werten geprüft. Dazu kamen Setzliste, Anmeldewerte, Preisvergabe, historische Differenz und Veröffentlichung. Für den Gastabruf wurde die Joomla-Komponentenansicht verwendet. |
| Bedienung und Darstellung | Angemeldete Chromium-Prüfung beider Joomla-Versionen für Startzeit 00:00, Art- und Statusfilter, Serienfilter und Versionsanzeige. Bei 1366 und 1920 CSS-Pixeln blieb die Turniertabelle ohne horizontales Scrollen neben dem schmaleren Formular. Weitere Browserregressionen für Hell-/Dunkel-Darstellung und manuelle Teilnehmerauswahl bestanden. |
| Wertungsregression | Das offizielle Glicko-2-Rechenbeispiel und die bestehenden Simulationen liefen in der PHP-Suite. Der zusätzliche Vergleich mit OpenSkill.py 6.2.0 über 512 Begegnungen mit je neun Werten ergab eine maximale absolute Abweichung von 7,11 × 10⁻¹⁵. |
| Paket und Syntax | 68 PHP-Dateien mit php -l und 10 XML-Dateien mit einem XML-Parser geprüft. Deutsche und englische INI-Dateien auf Schlüsselgleichheit und Duplikate geprüft. Alle 72 Dateien des Joomla-ZIP mit den entsprechenden Git-Blobs abgeglichen. |

## Sicherheitsprüfung der Änderungen

Geprüft wurden die vorhandenen Joomla-Berechtigungen und POST-Tokens an den neuen schreibenden Aktionen, einschließlich der zusätzlichen Erstellberechtigung für die Spielerübernahme. Die Übernahme bestätigt den ausgewählten Datensatz. Zuordnungen und Importänderungen werden transaktional geschrieben. Katalogdownloads verwenden feste HTTPS-Ziele und aktivierte Zertifikatsprüfung. Der Parser begrenzt Eingabe- und Archivgrößen und liest XML ohne Netzwerkzugriff. Die Integrationstests prüfen die Teilnehmersperre nach der Auslosung und die Trennung von internen Wertungen und externen Katalogen.

## Fachliche Entscheidungen und Grenzen

- Eine Serie ist abgeschlossen, wenn alle geplanten Turniere zugeordnet und beendet sind, oder wenn die Turnierleitung sie archiviert. Öffentliche Übersichten berücksichtigen nur veröffentlichte Veranstaltungen. Bei mehreren Spieltagen entscheidet der nächste Spieltag über die zeitliche Reihenfolge.
- Die Zufallsvergabe verwendet Spieler bei Einzelturnieren und Teams bei Tandem. Der bereits festgelegte Plan eines vor dem Update begonnenen Rundenturniers bleibt erhalten.
- Bei einer mehrstufigen Freitext-Bedenkzeit gibt die Turnierleitung die Grundminuten der ersten Zeitkontrolle an. Je Spieltag wird die Anzahl aufeinanderfolgender Runden eingetragen.
- Der vollständige Import sämtlicher realer Verbandsdatensätze und die Laufzeit unter den Hostinglimits des meldenden Vereinsservers sind offen. Die offiziellen Dateien wurden strukturell geprüft. Die vollständigen Import- und Löschabläufe wurden mit synthetischen Daten ausgeführt.
- Geprüft wurden Chromium, zwei Joomla-Versionen und die Bildschirmbreite in CSS-Pixeln. Ein physisches Notebook, weitere Browser, alle Drittanbieter-Templates, ein vollständiger Barrierefreiheitsaudit und ein produktiver Lasttest waren nicht Teil dieses Durchlaufs.

## Reproduktion

Aus dem Projektverzeichnis mit PHP, Python, Chromium/Playwright und OpenSkill.py 6.2.0 im Suchpfad. Die Joomla-Integrationstests legen Daten an und gehören ausschließlich auf isolierte lokale Testinstallationen. Zuerst den Katalogtest auf leerem Bestand ausführen. Für den Browsertest die Zugangsdaten des lokalen Testadministrators als MM_QA_USER und MM_QA_PASSWORD in der Umgebung setzen.

```powershell
foreach ($f in Get-ChildItem tests/*.php) { php $f.FullName; if ($LASTEXITCODE) { throw $f.Name } }
python tests/admin-theme.py
python tests/manual-selection.py
python tests/openskill-reference.py (Get-Command php).Source
python tools/build.py dist
php "$joomla/cli/joomla.php" extension:install "--path=$zip"
php tests/integration/joomla-matemate.php $joomla --synthetic-local-test
php tests/integration/joomla-rounds.php $joomla --synthetic-local-test
php tests/integration/joomla-registration.php $joomla --synthetic-local-test $loopbackUrl
python tests/integration/overview-browser.py $loopbackUrl
```

SHA-256 des ausgelieferten Installationspakets `0d4e6b9c42b8a914ef73426dbf79f1d056504dfe65875145d970ac8a6e890e47`.
