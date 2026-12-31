# MateMate Chess aktualisieren

## Installation und Direktupdate 1.1.0 Stable

Vorausgesetzt sind Joomla 6.x ab 6.2.2, PHP 8.4 oder 8.5 und MySQL ab 8.0.13 mit InnoDB. MySQL 8.4 LTS wird empfohlen. Für ein direktes Update von 1.0.7 PHP 8.5 beibehalten. Die beiden unterstützten Wege sind Neuinstallation und Direktupdate von 1.0.7. Zwischenstände sind weder erforderlich noch als Migrationsbasis geprüft.

1. Vor dem Update die folgenden Sicherungsschritte durchführen. Das [Installationspaket und die SHA-256-Datei](https://github.com/qhorinhalbhand/matemate-chess/releases/tag/v1.1.0) laden. Unter Windows Get-FileHash mit SHA256 verwenden, unter Linux sha256sum. Bei Abweichung abbrechen.
2. Unter System → Installieren → Erweiterungen das Installer-ZIP hochladen. Bei vorhandener 1.0.7 alternativ den Stable-Kanal verwenden. Kein Quellarchiv, keine vorherige Deinstallation.
3. Unter Komponenten → MateMate Chess die Version 1.1.0 prüfen. Joomla- und Proxy-Cache leeren. Benutzergruppen und Rollen prüfen, Menü einrichten, [Abnahme durchführen](abnahme-110.md).

Für den Installer werden 16 MiB Upload und 32 MiB POST empfohlen. Große DSB- und FIDE-Archive können mehr benötigen. Die POST-Grenze muss Platz für die gesamte Anfrage lassen. PHP, Proxy und Webserver getrennt prüfen. Der direkte Abruf des offiziellen ZIP umgeht den Browser-Upload. Zum Schutz vor übermäßiger Entpacklast bleiben die Grenzen von 80 MiB für Katalog-ZIPs, 64 MiB für DSB-Spieler-CSV und 1536 MiB für FIDE-XML bestehen. Keine globale Serverkonfiguration wird geändert.

## Vor jedem Update

- Ein Wartungsfenster außerhalb des Spielbetriebs wählen. Änderungen anhalten, Dateien und vollständige Datenbank gemeinsam sichern, etwa mit der vorhandenen Joomla-Backup-Lösung des Vereins. Wiederherstellung vorab auf einem getrennten Testsystem prüfen. Datenbankzugang und Sicherungen geschützt aufbewahren.
- [Systemvoraussetzungen](platform.md) und [Neuerungen](releases/1.1.0.de.md) prüfen.
- Im Joomla-Backend mit Verwaltungsrecht für MateMate, Konfigurationsrecht `core.admin` für MateMate und `core.manage` für den Joomla-Installer anmelden. Für den ZIP-Upload verlangt Joomla Super-User-Rechte. Eine Rolle für die Turnierleitung allein genügt nicht.

## Kanal, Suche und Installation

Unter **Komponenten → MateMate Chess → Softwareupdates** zeigt das Dashboard den lokalen Joomla-Cache und die letzte Prüfung in UTC. Ein leerer Cache belegt keine erfolgreiche Verbindung. Fehler der manuellen Suche sind in der aktuellen Sitzung und in Joomla-Meldungen sichtbar. Ab Joomla 6.2 erscheint die von Joomla übernommene Sicherheitsstufe. Bei älteren Versionen die Release Notes lesen.

Jede Neuinstallation verwendet zunächst den Stable-Kanal. Release Candidate enthält zusätzlich veröffentlichte RCs. Bei Bedarf unter **System → Verwalten → Erweiterungen → Optionen** die Mindeststabilität für Erweiterungen auf Release Candidate setzen. Das betrifft alle Erweiterungen und erfordert eine bewusste Entscheidung. MateMate verändert diese Einstellung nie. Nach einem Kanalwechsel speichern und **Nach Updates suchen** wählen. Dabei wird nur die zugehörige Joomla-Updatequelle umgestellt und ihr Cache verworfen. Nach dem Neuaufbau der Updatequellen in Joomla Kanal und Prüfmodus kontrollieren.

Die regelmäßige Prüfung erfolgt über Joomla und dessen Cache-Intervall. Für rein manuelle Prüfungen das Häkchen entfernen und speichern. Die Quelle bleibt dann bis auf die ausdrückliche Suche deaktiviert. Bei abgebrochenen PHP-Prozessen den Zustand unter **System → Update-Quellen** überprüfen. Die manuelle Suche kann bis zum Joomla-Netzwerktimeout dauern. Sie hält keine Sperre für den Turnierbetrieb.

1. Sicherung wie oben beschrieben durchführen. **Joomla-Updateverwaltung öffnen**, MateMate auswählen und ausdrücklich aktualisieren. Es gibt keine automatische Installation durch MateMate. Updates über CLI oder Hintergrundjobs werden vom Installer-Skript abgewiesen.
2. Alternativ ein offizielles Installations-ZIP von [GitHub Releases](https://github.com/qhorinhalbhand/matemate-chess/releases) beziehen. SHA-256 mit der veröffentlichten Prüfsumme vergleichen, etwa mit `Get-FileHash -Algorithm SHA256 <Datei>` oder `sha256sum <Datei>`. Bei Abweichung abbrechen. Über **System → Installieren → Erweiterungen** hochladen. Niemals ein Quellarchiv oder einen Entwicklungsbranch installieren. Die Komponente vor einem Update installiert lassen.
3. Bei laufenden Turnieren bricht der Installer standardmäßig ab. Nur bei zwingendem Bedarf im Dashboard die betroffenen Turniere prüfen, exakte Zielversion eintragen, Warnung bestätigen und die einmalige Freigabe erteilen. Danach innerhalb von fünf Minuten im selben Browser als derselbe Benutzer installieren. Die Freigabe ist an Ausgangsversion, Zielversion und aktive Turnier-IDs gebunden und wird beim autorisierten Updateversuch verbraucht. Neue aktive Turniere erfordern eine erneute Bestätigung. Sie umgeht weder Integritäts- noch Plattform- oder Sperrprüfungen.
4. Version, Turniere, Spielerdaten, Wertungen und Rollen prüfen. Unter dem Joomla-Protokollpfad enthält `matemate-updates.php` Beginn, Abweisung, Freigabenutzung und Abschluss der Installer-Skriptphase mit Benutzer-ID, Version und gegebenenfalls Turnier-IDs. Zugriff und Aufbewahrung nach Vereinsvorgaben begrenzen. Fehler vor Aufruf des Skripts, etwa beim Download oder Entpacken, sowie Fehler nach dem Skript anhand der Joomla-Meldungen und Serverprotokolle prüfen.

## Schutz und Grenzen

Während der Installation schützen verbindungsgebundene MySQL-Sperren die Schreibzugriffe beider MateMate-Controller einschließlich Wertungsberechnungen und die Updateverwaltung. Bei Konflikten den laufenden Vorgang beenden lassen und erneut versuchen. Direkte SQL-Zugriffe und externe Werkzeuge müssen separat angehalten werden. Gleiche oder ältere Versionen werden beim Update zurückgewiesen.

Der [Joomla-Updateserver](https://manual.joomla.org/docs/building-extensions/install-update/update-server/) liefert Metadaten über HTTPS. Joomla prüft den Paket-Hash des Feeds. Das Installationsskript prüft beim Update außerdem alle entpackten Dateien anhand der eingebetteten SHA-256-Liste. Diese Liste schützt gegen Beschädigung. Wer das Paket manipulieren kann, kann auch die Liste und das Installer-Skript ersetzen. Gleiches gilt für gemeinsam kompromittierte Downloads und veröffentlichte Prüfsummen. Eine spätere Verbesserung wäre ein separat verankerter öffentlicher Schlüssel mit Signaturprüfung vor Ausführung des Pakets, Schlüsselwechsel und Widerrufsverfahren. MateMate enthält keine solche Signaturprüfung.

## Wiederherstellung

Bei einem Fehler die Website in Wartung lassen, Dateistand und Datenbank für die Diagnose sichern und Protokolle prüfen. SQL-Schemaänderungen können implizit Transaktionen abschließen. Es gibt keinen verlässlichen automatischen Rollback. Die vollständigen Joomla-Dateien einschließlich PHP, Medien, Erweiterungen und Konfiguration sowie den passenden Datenbankdump aus derselben Sicherung auf einer leeren, isolierten Umgebung wiederherstellen. Datenbankverbindung und Pfade prüfen, Joomla- und PHP-Cache leeren, Version und Datenbankstruktur vergleichen und die oben genannten Funktionstests ausführen. Erst danach die geprüfte Kombination zurück in Betrieb nehmen. Eine Deinstallation behält die MateMate-Tabellen, ersetzt jedoch keine Sicherung.

## Datenschutz und Offlinebetrieb

Die Joomla-Prüfung ruft abhängig vom Kanal [stable.xml](https://qhorinhalbhand.github.io/matemate-chess/updates/stable.xml) oder [rc.xml](https://qhorinhalbhand.github.io/matemate-chess/updates/rc.xml) über GitHub Pages ab. Änderungen, Dokumentation und Downloads können weitere HTTPS-Anfragen an GitHub und dessen Auslieferungsdienste auslösen. Dabei fallen technisch übliche Daten wie IP-Adresse, Zeitpunkt, angeforderter Pfad und HTTP-Header an. Externe Links im Browser können zusätzlich Referrer übertragen. MateMate fügt keine Vereins-, Spieler-, Turnier- oder Wertungsdaten hinzu. Der Turnierbetrieb benötigt keine Verbindung zum Updateserver, Registrierung, Lizenzaktivierung, Telemetrie oder Token.

## Testreihe ab 1.1.1

1.1.1 bis 1.1.7 sind trotz numerischer Kennung ausschließlich Testversionen. Sie erscheinen nur im RC-Kanal. Stable bleibt 1.1.0. Jede Stufe frisch oder direkt auf einer gesicherten Testkopie von 1.1.0 prüfen. Keine Garantie für Migrationen zwischen Testversionen. [Kalender und Sichtbarkeit](abnahme-111.md) · [Gruppen und K.-o.](abnahme-1.1.2.md).
