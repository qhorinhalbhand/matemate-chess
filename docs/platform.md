# Plattform ab MateMate Chess 1.0.6

[1.0.6 Stable](releases/1.0.6.md) beendet die Unterstützung für MariaDB dauerhaft. Ausschließlich MySQL mit InnoDB wird entwickelt, getestet und über die Updatequellen unterstützt. Keine automatische Datenbankumstellung und keine zusätzliche Herstellersperre bei manueller Installation. Frühere Pakete behalten ihre ursprünglichen Anforderungen.

| Komponente | Untergrenze | Teststrategie |
| --- | --- | --- |
| Joomla | 6.2.2 innerhalb 6.x | Minimum und neueste stabile 6.x, identische Version nur einmal |
| PHP ab 1.1.0-rc.7 | 8.4.0 | PHP 8.4 und 8.5.  Aktueller stabiler 8.5-Patch, alle Warnungen auswerten |
| MySQL | 8.0.13 | InnoDB, bevorzugt 8.4 LTS |

[Joomla 6.2](https://manual.joomla.org/docs/get-started/technical-requirements/) nennt PHP 8.3 als Untergrenze und empfiehlt 8.4. Für 1.0.7 und bis RC6 gilt weiter PHP 8.5.0. Wer von dort aktualisiert, bleibt auf PHP 8.5. [PHP-Support](https://www.php.net/supported-versions.php) und [Änderungen in 8.5](https://www.php.net/manual/en/migration85.deprecated.php) vor jeder Freigabe prüfen. Eine Untergrenze ist keine Zusicherung für noch ungeprüfte spätere PHP-Zweige. Joomla 7 bleibt ausgeschlossen.

## Sicher umsteigen

1. Der Betreiber prüft vor der Freigabe Test- und Produktivserver getrennt. In Joomla unter System → Systeminformationen PHP des Webservers, Datenbankversion und Joomla-Version feststellen. CLI, Cron, Erweiterungen, Templates, PHP-Module und InnoDB zusätzlich prüfen.
2. Laufende Turniere abschließen. Dateien und Datenbank zusammen sichern und getrennt wiederherstellen. Keine Produktionsdaten für automatisierte Tests verwenden. Vorgängerversionen behalten ihre eigenen Mindeststände, insbesondere PHP 8.3 für 1.0.2.
3. Auf der Kopie zunächst die von Joomla und allen Erweiterungen unterstützten Zwischenschritte durchführen. Die Web- und CLI-Laufzeiten auf einen gepflegten PHP-8.5-Patch bringen. PHP-Module und Datentabellen prüfen. Die Komponente konvertiert keine fremden oder vorhandenen Nicht-InnoDB-Tabellen. Bei Abweichungen vor dem Update den Betreiber einbeziehen.
4. Nur isoliert das Plugin Verhalten – Abwärtskompatibilität 6 deaktivieren und auch andere Erweiterungen prüfen. MateMate verändert den Pluginstatus nicht. Keine Pluginänderung im Produktivsystem erforderlich.
5. Updatesuche in Joomla aktualisieren. Erst nach Freigabe das angebotene Paket manuell installieren. Rollen, Menüs, Konfiguration, Spieler, Serien, Ergebnisse, Profilverläufe, Prognosen und Vereinszuordnungen prüfen. Erst nach Abnahme den Wechsel im Wartungsfenster wiederholen. Bei Problemen Dateien, Datenbank und vorherige Laufzeit gemeinsam wiederherstellen.

## Architektur und Wartung

- Der Installer liest die Metadaten direkt aus dem neuen Paket. Einstieg und platform-check.php müssen auf den vorherigen Joomla-6-Laufzeiten syntaktisch lesbar bleiben. InnoDB-Verfügbarkeit und vorhandene Komponententabellen werden vor Schreibzugriffen geprüft. SQL-Migrationen, Berechtigungen, Update-Sperren und Integritätsprüfungen bleiben bestehen.
- 44 Aufrufe von getQuery(true) in MateMateService und TeamKnockout verwenden jetzt createQuery(). Beide Backend-Stylesheets laufen wie das Frontend und die JS-Module über den Web Asset Manager. Die alte Document-Methode entfällt laut Joomla-Quellcode mit 7.0. Offene Ergebnisse verwenden beim Nachschlagen keinen null-Arrayindex mehr.
- Der DI-Provider registriert die MVC- und Dispatcher-Fabriken. Der Controller verwendet Joomla-Identitäten, ACL, POST-Token, Sitzung und ein Ereignis für den Cache-Ausschluss. Die Fehlerbehandlung des Installers trennt interne Protokolle von übersetzten Meldungen. Bei fachlichen Änderungen verbleibende statische Factory-Zugriffe schrittweise reduzieren und Ereignisverträge, Asset-Ladereihenfolge und Exception-Grenzen prüfen (#33). Keine vollständige MVC-Neuentwicklung.
- Releaseüberprüfung und Wartung in #66 und #68. PHP 8.6 und spätere Stände nach bestätigter Joomla-Eignung isoliert testen. Erst nach Abnahme Unterstützung zusagen. Joomla 7 separat unter #65 verfolgen. Keine eigenständige Änderung der Mindeststände.

## Prüfverfahren

[Lokale Befehle](../CONTRIBUTING.md) · [CI-Matrix](../.github/workflows/ci.yml) · [Installationsablauf](../tools/joomla-ci.sh) · [Plattformtests](../tests/integration/platform-ci.php) · [Stable-Prüfbericht](tests-1.1.0.md)

PHP 8.4 führt Syntax- und Fachtests aus. Der PHP-8.5-Lauf prüft zusätzlich Browser, Referenzmodelle und echte Joomla-Installationen auf MySQL. Er ermittelt die neueste stabile 6.x samt SHA-256 aus den offiziellen Releases. Fehlende Prüfsummen und PHP-Diagnosen sind Fehler. Bei Änderungen an `script.php` oder `platform-check.php` prüft der PR deren frühe Ablehnung zusätzlich auf PHP-8.3-Syntax. Das ist keine Laufzeitfreigabe.

Für 1.1.1 bis einschließlich 1.2.0 gelten auf isolierten Instanzen diese Prüfungen.

1. Neuinstallation mit künstlichen Daten und deaktiviertem `behaviour/compat6`. Pluginstatus vor und nach der Installation sowie nach Updates kontrollieren.
2. Direktupdate einer befüllten Kopie des veröffentlichten Pakets 1.1.0. Sperre bei laufendem Turnier, bewusst bestätigte Ausnahme, Updatekanal und Datenbestand vergleichen. Bei Schemaänderungen spezifische Vergleichsfälle hinzufügen.
3. Identisches Kandidatenpaket erneut installieren und erneuten Installer-Durchlauf belegen. Auf einem Wegwerfsystem zusätzlich den Datenerhalt nach Deinstallation prüfen.

Die früheren Upgrades und Versionsgrenzen sind im jeweiligen Prüfbericht dokumentiert. Keine Garantie für Migrationen zwischen Testpaketen. Die tatsächlich geprüften PHP-, Joomla- und MySQL-Versionen, fehlende Prüfungen und die gesonderte Serverbestätigung im Freigabebericht nennen.
