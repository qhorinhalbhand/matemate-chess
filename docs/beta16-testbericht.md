# Testbericht für 1.0.0-beta16

Stand 9. Dezember 2026. Entwicklung auf dem Handoff-Stand `5726b1e` über Beta 15.2 (`fbb6f63`). Alle Live-Daten wurden für den Test synthetisch erzeugt.

## Regression und Build

| Prüfung | Ergebnis |
| --- | --- |
| Beta-15.2-Baseline | 13 PHP-Testdateien, 343 PASS-Ausgaben, Exitcode 0. |
| Beta 16 | 14 PHP-Testdateien, 348 PASS-Ausgaben plus eigener Wertungstest mit 14 Prüfungen, Exitcode 0. |
| Testgetriebene Entwicklung | Fehlende Wertungsklasse, fehlendes SEF-Roundtrip, fehlende Serien-ACL und gemeldete Abwesende führten vor der jeweiligen Implementierung zu fehlgeschlagenen Tests. |
| Browser-Regression | `tests/admin-theme.py` in Hell und Dunkel sowie `tests/manual-selection.py` erfolgreich mit Playwright 1.65.3 und Chromium Headless Shell. |
| Statische Prüfung | 42 PHP-Dateien mit `php -l`, 10 XML-Dateien mit XML-Parser, 6 INI-Dateien auf doppelte Serien-Schlüssel und Git-Diff mit `git diff --check` geprüft. |

## Joomla und MariaDB

PHP 8.3.20, MariaDB 11.4.8 mit InnoDB. Beide Joomla-Instanzen und MariaDB waren ausschließlich über Loopback erreichbar.

| Prüfung | Ergebnis |
| --- | --- |
| Joomla 5.4.7 | Beta 16 frisch aus dem Komponenten-ZIP installiert. Synthetische Daten erzeugt und Beta 16 zweimal erneut eingespielt. |
| Joomla 6.2.2 | Original-ZIP Beta 15.2 installiert, synthetische Spieler, Einzelturniere mit Partien und Wertungshistorie angelegt, anschließend mit dem Beta-16-ZIP aktualisiert und dieses erneut eingespielt. |
| Datenbestand | Auf beiden Joomla-Versionen waren die serialisierten Inhalts-Hashes aller zehn bisherigen Komponententabellen vor und nach Upgrade bzw. Wiederholungsinstallation identisch. |
| Laufende Wertung | Verknüpfungen, Beste-Punkte-Berechnung, öffentliche Filter und Kampfnamen in echter MariaDB geprüft. Auf beiden Joomla-Versionen öffentliche SEF-Serienseite mit HTTP 200 und verborgene Serie mit HTTP 404 im Browser geprüft. |
| Rollen und CSRF | Auf Joomla 6.2.2 durfte ein Spielleiter die Serie im Backend öffnen und speichern. POST ohne Token änderte den Titel nicht. Ein Turnierleiter erreichte die geschützte Einzelturnierleitung im Frontend, die Serienverwaltung blieb für ihn gesperrt. |
| Nativer Menüeintrag | Auf Joomla 6.2.2 über den echten Joomla-Menüeditor die gewünschte Serie ausgewählt. Eine unveröffentlichte Serie fehlte in der Auswahl. Der gespeicherte Menüeintrag lieferte seine öffentliche SEF-Adresse mit der erwarteten Gesamtwertung. |
| Gleichzeitige Verknüpfung | Sechs Durchläufe mit je zwei parallelen InnoDB-Verbindungen auf eine Serie mit Kapazität eins. Pro Durchlauf wurde genau eine Zuordnung gespeichert und der zweite Versuch wegen des Limits abgelehnt. |

## Sicherheitsprüfung

- Unabhängiger Code-Review und gezielte Prüfung der neuen Schreibpfade. Die Verwaltung benötigt `core.manage` und `tandem.organize`, Mutationen laufen über Backend-POST mit Joomla-CSRF-Token. Die bestehenden Frontend-Schreibpfade bleiben in ihrer bisherigen Aufgabenliste.
- Direktaufrufe und manipulierte POSTs wurden in den Controller-Tests mit Organisator-, Turnierleiter- und Gastrechten geprüft. SQL-Werte in direkten Abfragen sind ganzzahlige IDs, Titel und Wertungsparameter werden über den DB-Treiber geschrieben. Dynamische Ausgabe wird als HTML maskiert.
- Unveröffentlichte Serien, unveröffentlichte oder offene Turniere und private Geburtsdaten wurden in der öffentlichen Wertung geprüft. Nur veröffentlichte Endergebnisse gehen in die Summe ein. Der Review erkannte einen Fehler mit angemeldeten Abwesenden. Die korrigierte Wertung und der Regressionstest berücksichtigen nun die tatsächliche Teilnahme.
- Die Migration legt bei Neuinstallation und Upgrade ausschließlich zusätzliche Serientabellen an. Schreibvorgänge zur Serienverwaltung betreffen diese Tabellen. Fremdschlüssel schützen vor verwaisten Links, ein zusammengesetzter Primärschlüssel verhindert Duplikate.

## Reproduktion

Im Projektverzeichnis, mit PHP 8.3, `python3` und optional Playwright mit installiertem Chromium.

```bash
for t in tests/*.php; do php "$t" || exit 1; done
python3 tests/admin-theme.py
python3 tests/manual-selection.py
find com_tandem tests -name '*.php' -print0 | xargs -0 -n1 php -l
git diff --check
```

In einer separaten Joomla-Testinstanz dasselbe Komponenten-ZIP installieren und eine zweite Instanz mit dem Originalpaket Beta 15.2 befüllen. Synthetische Spieler, Wertungshistorie und abgeschlossene und geplante Turniere vor dem Upgrade anlegen. Den Datenbestand vor und nach der Installation vergleichen. Für die komponierte Wertung in beiden Instanzen eine Serie anlegen, Turniere verknüpfen, veröffentlichen und die Gastansicht aufrufen.

```bash
php installation/joomla.php install --help
php cli/joomla.php extension:install --path=/path/to/com_tandem-1.0.0-beta16.zip
```

Joomla-ZIP SHA-256 `6845c2a0f33b712d4f9dc81059979c53a15d294e520830ddc5215e73d7de7bd5`.

## Grenzen und Entscheidungen

MySQL separat von MariaDB, weitere Joomla-Unterversionen, externe Erweiterungen und Produktionsdaten wurden nicht getestet. Die Lastprüfung deckt den Konflikt beim letzten Verknüpfungsplatz ab. Browser-Regressionen für das Backend-Theme verwenden eine simulierte Farbpalette. Die Beta enthält keine Freigabe zur Produktion.

Offene fachliche Regeln, insbesondere Teilnahmebonus bei Streichresultaten und endgültiger Serienabschluss, stehen in [Beta 16 – Fachliche Entscheidungen](beta16-entscheidungen.md). [Joomla-Dokumentation zur additiven Schema-Migration](https://manual.joomla.org/docs/building-extensions/install-update/installation/manifest/)
