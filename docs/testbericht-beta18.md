# MateMate Chess 1.0.0-beta18 – Testbericht

9. Dezember 2026 · Gemeinsame Beta 17 und 18 · Ausgangspunkt 8097c48 (Beta 16.3)

## Ergebnis

Die lokalen Prüfungen der Beta waren erfolgreich. Die Freigabe für den Produktivbetrieb bleibt offen. Alle Joomla-Tests liefen lokal mit künstlichen Daten unter Windows, PHP 8.3.20 und MariaDB 11.4.8. Es wurden keine produktiven Spielerbestände importiert.

| Prüfung | Beobachtung |
| --- | --- |
| Regression | Vorher 16 PHP-Skripte mit 369 PASS-Zeilen, danach 20 Skripte mit 385 PASS-Zeilen. Einige Skripte fassen mehrere Prüfungen zu einer Erfolgsmeldung zusammen. |
| Wertungen und Turniere | Bestehende Tests für Paarungen, Spielmodi, Preise, Turnierserien, Migration, Berechtigungen und Wertungen ausgeführt. OpenSkill.py 6.2.0 mit 512 Begegnungen und je neun Werten verglichen. Größte absolute Abweichung 7,11 × 10⁻¹⁵. |
| Joomla 5.4.7 und 6.2.2 | Je eine Neuinstallation der Beta und ein Update von 16.3. Abschließendes ZIP nach Darstellungsänderungen auf allen vier Instanzen erneut installiert. Alle vier PNG-Dateien je Installation bytegleich mit den Originalen. |
| Bestandsschutz | Vorher und nachher je 20 Prüfsummen verglichen. Alle bisherigen Spalten in 17 Fachtabellen sowie Komponenten-ACL, Parameter und öffentliche Menüzuordnungen unverändert. Je 14 Spieler, 9 Turniere, 13 alte Historieneinträge, 28 Wertungsstände und 24 Modellhistorien. Auf Joomla 6 war ein öffentlicher Menüeintrag vorhanden, auf Joomla 5 keiner. |
| Kataloge | Je acht Integrationsprüfungen im frischen Joomla. Getrennte Datenquellen, Verknüpfen ohne Übernahme, Übernahme positiver Werte, unveränderte interne Wertungen und Anmeldedaten, Rollback bei doppelter ID, Ablehnung veralteter Bestätigung und Aufheben einer Zuordnung. |
| Darstellung | Chromium mit Joomla-Frontend und Backend auf beiden Versionen. Öffentliche Übersichten, Archive, Rangliste, Spieler und Turnierdetails, angemeldetes Dashboard, Spieler, Turniere und Optionen geöffnet. Zeit, Bedenkzeit, Preise und Wechsel der Vorschläge geprüft. PNG-Antworten und Bildabmessungen kontrolliert. |
| Bildschirmgrößen | Dashboard und öffentliche Ansicht in Hell und Dunkel bei 1920 × 1080, 1366 × 768 und 390 × 844 CSS-Pixeln ohne horizontales Überlaufen. Die Tests simulierten Farbschema und Bootstrap-Theme. Die mobile Wortmarke lässt Platz für die Joomla-Bedienung. |
| Branding | 24 Kombinationen aus Logo, Position, Hinweis und Veranstalter im PHP-Renderer. Vollständiges Ausblenden, lokales Vereinsbild, Medienfragment, Maskierung und ungültige Pfade getestet. Deutsche und englische Sprachdateien geprüft. |
| Paket | 60 PHP-Dateien mit php -l, 10 XML-Dateien mit ElementTree und INI-Schlüssel auf Duplikate geprüft. Alle 68 Dateien im ZIP inklusive tandem.xml an der Wurzel mit dem Komponentenbaum abgeglichen und CRC geprüft. |

## Sicherheitsprüfung der Änderungen

Geprüft wurden die serverseitigen Rechte und die Joomla-Tokenprüfung für Änderungen, die Trennung von internen und externen Wertungen, die Ausgabe der öffentlichen Freitextfelder und die Beschränkung der Vereinsbilder auf lokale Rasterbilder. Tests enthalten ungültige Pfade, externe URLs, HTML-Sonderzeichen, unzulässige Rollen und beschädigte Katalogdaten. Die Kataloge sind nur im administrativen Bereich zugänglich. Feste HTTPS-Ziele, Größenlimits und Transaktionen begrenzen Risiken beim Import. Die Veranstalter müssen vor einer Übernahme die Nutzungsbedingungen und datenschutzrechtliche Grundlage prüfen.

## Reproduktion

Aus dem Projektverzeichnis mit PHP, Python, Playwright samt Chromium und openskill 6.2.0 im Suchpfad. Die Integrationsprüfung ausschließlich auf einer leeren lokalen Testinstallation mit synthetischen Daten ausführen. Sie legt Testdaten an.

```powershell
foreach ($f in Get-ChildItem tests/*.php) { php $f.FullName; if ($LASTEXITCODE) { throw $f.Name } }
python tests/admin-theme.py
python tests/manual-selection.py
python tests/openskill-reference.py (Get-Command php).Source
python tools/build.py ../artifacts
php "$joomla/cli/joomla.php" extension:install "--path=$zip"
php tests/integration/joomla-matemate.php $joomla --synthetic-local-test
```

Für die lokale Prüfung waren $joomla und $zip die absoluten Pfade der jeweiligen Installation und des Installationspakets. Zusätzliche lokale Hilfsskripte für Bestandsvergleich und Browseranmeldung gehören nicht zum Komponentenpaket. Beim PHP-Entwicklungsserver musste die lokale Joomla-Basis-URL berichtigt werden, da der Router zunächst HTML für eine Bildadresse lieferte. Danach lieferten die geprüften Bildadressen PNG mit HTTP 200.

## Grenzen und offene Prüfungen

- DSB-Archiv und CSV-Kopf geprüft. Der direkte FIDE-Download scheiterte am Timeout. Die Parser wurden mit künstlichen Daten geprüft. Vollimport, Laufzeit, Speicherbedarf und Serverlimits bei aktuellen Originalbeständen sind offen. Siehe [Kataloghinweise](katalog.md).
- Kein physisches 14-Zoll-Gerät, kein vollständiger Test mit Screenreader, anderen Browsern, individuellen Templates oder allen Joomla-6-Versionen. Die Optionskombinationen wurden im Renderer geprüft, nicht alle einzeln über die Joomla-Medienverwaltung gespeichert. Ältere Oberflächen enthalten auch bei englischer Installation deutsche Texte.
- Keine gesonderte PDF- oder Exportvorlage für das Branding gefunden. Die Beta erzeugt keine neuen Exportformate.
- Keine vollständige Penetrationsprüfung, kein produktiver Lasttest und keine vollständige Wiederholung aller Turnierszenarien im Browser. Die [RC1-Abnahme](rc1-anforderungen.md) steht separat aus. Vor einem Update Dateien und Datenbank sichern und die Installation zunächst auf einer Kopie prüfen.

SHA-256 des Installationspakets `MateMate_Chess_1.0.0-beta18.zip`

`7cc3337ef96c25e420a384ac9d248b7089e9690643bc24052b0667f1922179f1`
