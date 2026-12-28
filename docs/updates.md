# MateMate Chess aktualisieren

## Vorabversion 1.1.0-rc.8

Auf einer getrennten Installation mit Joomla 6 ab 6.2.2, MySQL/InnoDB (bevorzugt 8.4 LTS), PHP 8.4 oder 8.5 testen. Für ein direktes Update von 1.0.7 PHP 8.5 beibehalten. Dateien und Datenbank zusammen sichern und getrennt wiederherstellen. Laufende Turniere vorher abschließen. [ZIP und SHA-256](https://github.com/qhorinhalbhand/matemate-chess/releases/tag/v1.1.0-rc.8) abgleichen. Für Web-PHP mindestens 16 MiB Upload und 32 MiB POST empfohlen. Alternativ das geprüfte ZIP in ein privates temporäres Verzeichnis entpacken und über Joomla aus Verzeichnis installieren.

Nur der RC-Kanal mit entsprechend erlaubter Mindeststabilität soll RC8 anbieten. Keine Deinstallation zum Update. Für 1.1.0 ist der direkte Umstieg von 1.0.7 maßgeblich. Eine Kette aller RC-Zwischenstände ist nicht garantiert. Bei Deinstallation bleiben die Komponentendaten einschließlich vertraulicher Mitgliederdaten erhalten. Das ist keine Datenlöschung. Aufbewahrung, Zugriffsrechte und kontrollierte Löschung separat prüfen. [Abnahme](abnahme-118.md).

## 1.1.0-rc.7 · Nur für isolierte Tests

Vorher Dateien und Datenbank zusammen sichern und Rückweg prüfen. Auf Joomla 6 ab 6.2.2 mit MySQL/InnoDB und PHP 8.5 direkt aus 1.0.7 aktualisieren. Für eine neue RC7-Installation ist auch PHP 8.4 möglich. Laufende Turniere vorher abschließen. Keine Zwischen-RCs und keine Deinstallation nötig.

Das [Release](https://github.com/qhorinhalbhand/matemate-chess/releases/tag/v1.1.0-rc.7) enthält das Installations-ZIP und SHA-256. Im Web-PHP upload_max_filesize und post_max_size prüfen, empfohlen 16M und 32M. Auch Proxy und Webserver beachten. Bei zu kleiner Grenze das geprüfte Paket in einen privaten temporären Ordner auf dem Testserver entpacken und in Joomla aus Verzeichnis installieren, danach den temporären Inhalt entfernen. MateMate ändert keine Serverlimits. Für eine Reparatur exakt dasselbe Paket verwenden. [Prüfschritte](abnahme-117.md).

## 1.1.0-rc.6

[Installation, Sicherung und Abnahme](abnahme-116.md) · [Kalender und Wiederholungen](kalender116.md) · [ECO-Suche und eigene Varianten](eco.md) · [Eröffnungspools und Doppelpartien](eroeffnungsplan-rc6.md) · [Beamer](screen106.md). Die Vereinsprüfung läuft unter #94. Produktiv bleibt 1.0.7.

## Testkanal 1.1.0-rc.2

[Installationshinweise](releases/1.1.0-rc.2.md) vor dem direkten Update von 1.0.7 oder RC1 beachten. Gewünschte Joomla-Sprachpakete vor der Komponente installieren, damit Joomla auch die entsprechenden Übersetzungen kopiert. Das Modul wird mit der Komponente installiert. Sichtbarkeit und Menüzuordnung entscheidet die Administration. Stable bleibt bei 1.0.7.

## Update auf 1.0.7

Laufende Turniere abschließen. Joomla-Dateien und MySQL-Datenbank zusammen sichern und getrennt wiederherstellen. Auf der Kopie über die Erweiterungsverwaltung nach Updates suchen oder das geprüfte [Installationspaket](releases/1.0.7.md) hochladen. Beide Kanäle enthalten Stable.

Die Installation ergänzt ein Ortsverzeichnis, optionale Adresskopien in Turnieren und Serien und ein Migrationsprotokoll. Die [einmalige Chess960-Anpassung](initial106.md) schreibt nur belegte automatische Startwerte und ergänzt fehlende Modelle ohne historische Konflikte. Nach dem Update ausgewählte Profile, Tandem-Werte, Spielpläne und historische Adressen prüfen. Alte Turniere erhalten keinen Ort. Bei einem Fehler Dateien und Datenbank gemeinsam aus der Sicherung wiederherstellen.

## Update auf 1.0.6 Stable von 1.0.5 oder 1.0.6-rc.1

1. [Plattform prüfen](platform.md). Ab jetzt ausschließlich MySQL mit InnoDB. Turniere zuerst abschließen, Sicherung von Dateien und Datenbank getrennt wiederherstellen und auf dieser Kopie testen.
2. In Joomla den Update-Cache leeren und erneut suchen. Beide Kanäle bieten Stable an. Alternativ das Installationspaket aus dem [Release](releases/1.0.6.md) gegen die separate SHA-256-Datei prüfen und über Erweiterungen installieren.
3. Bestehende Wertungen und Historien vergleichen. Die Datenbankstandards für neue Spieler ändern sich auf 1200. Von 1.0.5 kommen auch die RC-Erweiterungen hinzu. Runden, Spielpläne, Berechtigungen und Beamer prüfen. Bei Problemen die vollständige Sicherung wiederherstellen.

## Update von 1.0.4 auf 1.0.5

Dateien und Datenbank zusammen sichern. Nach Freigabe über Joomla aktualisieren oder das geprüfte ZIP installieren. Das Update enthält keine Schemaänderung. Im Browser prüfen, ob die Teilnehmerfilter unterhalb der Überschrift erscheinen. Falls ein Template oder Proxy CSS bündelt, dessen Cache bei Bedarf neu aufbauen. Ohne Bündelung lautet der Dateiname im Netzwerkprotokoll picker.css?1.0.5.

## Update von 1.0.3 auf 1.0.4 Stable

Dateien und Datenbank zusammen sichern und die Wiederherstellung auf einer Kopie prüfen. Den laufenden Spielbetrieb vor dem Update beenden. Im Joomla-Backend die Erweiterungsupdates neu suchen oder das geprüfte [Installationspaket](../README.md) hochladen. Die Voraussetzungen aus 1.0.3 gelten weiter. Keine Deinstallation.

Neue Turnierfelder übernehmen standardmäßig das Startjahr (age_year = 0) und die globale Gruppierung (age_group = -1). Nach dem Update eine alte Preisliste und den neuen Spielerfilter kontrollieren. Für die Saison bei Bedarf ein Bezugsjahr hinterlegen. Bei Problemen den zusammengehörigen Sicherungsstand wiederherstellen.

## Update auf 1.0.3 Stable

Zuerst den [Plattformwechsel](platform.md) auf einer getrennten Kopie prüfen. PHP 8.5.0 ist die neue Untergrenze. Bestehende MateMate-Daten und Migrationen bleiben erhalten. Anschließend die freigegebene Version in Joomla manuell installieren. Keine Deinstallation, keine manuelle Datenkonvertierung. Die folgenden Anleitungen beschreiben frühere Versionen.

## Hotfix 1.0.2 für Joomla 6 ab 6.2.2

Vorher wie üblich Dateien und Datenbank sichern und laufende Turniere möglichst abschließen. In Joomla unter **System → Aktualisieren → Erweiterungen** die Updatesuche starten und MateMate Chess 1.0.2 manuell installieren. Alternativ das geprüfte ZIP über die Erweiterungsinstallation hochladen. Komponente installiert lassen. Es gibt keine neue Datenbankmigration. Anschließend ein öffentliches Spielerprofil mit Tandem- und Chess960-Historie öffnen.

Unter älteren Joomla-Versionen wird der Hotfix nicht angeboten. Zuerst Joomla selbst auf einer getrennten Kopie mit den vorhandenen Erweiterungen auf Kompatibilität prüfen und auf eine unterstützte Version bringen. Frühere Release-Angaben beziehen sich nur auf die damaligen Pakete.

## Von 1.0.0 auf 1.0.1

Dateien und Datenbank zusammen sichern und getrennt probeweise wiederherstellen. Laufende Turniere möglichst abschließen. Unter System → Aktualisieren → Erweiterungen nach Updates suchen, MateMate Chess auswählen und die Aktualisierung manuell starten. Beide Kanäle führen Stable. Alternativ das anhand der SHA-256-Datei geprüfte MateMate_Chess_1.0.1.zip in Joomla installieren. Nicht deinstallieren. Die einmalige Ausnahme bei laufenden Turnieren nur nach Sicherung für die genaue Zielversion bestätigen.

Dashboard, Termine, Serien, Rollen, Wertungshistorien und Kanal prüfen. Bestehende Turniere erhalten 0 Minuten Voranmeldung und keine neuen Kontaktfreigaben. Alte Paarungen erhalten keine nachträgliche Prognose. Für weitere Vereinszuordnungen den DSB-Katalog erneut laden. Im Fehlerfall die zusammengehörige Sicherung einspielen. [Technische Änderungen](technical.md)

## Umstieg auf 1.0.0 Stable

1. Laufende Turniere möglichst abschließen. Dateien und Datenbank zusammen sichern und die Wiederherstellung auf einem getrennten System prüfen. Keine Deinstallation durchführen.
2. Unter MateMate Chess den Kanal Stable auswählen, die Updatequelle aktivieren und nach Updates suchen. Die Joomla-Mindeststabilität kann auf Stable bleiben. Auch der RC-Kanal enthält die stabile Veröffentlichung. Für den dauerhaften Vereinsbetrieb Stable wählen.
3. Das angebotene Update 1.0.0 installieren. Alternativ das geprüfte Installations-ZIP über Joomla hochladen. Im Dashboard die Version, die Rollen, Termine und eine abgeschlossene Tabelle prüfen. Der Updatekanal bleibt erhalten.
4. Bei alten DYP-Daten vor RC4 oder K.-o.-Daten aus RC1/2 greift die bisherige Sperre. Keine Bestandsdaten zur Umgehung löschen. RC4-Turniere sind davon nicht betroffen. Bei Problemen Dateien und Datenbank gemeinsam zurückspielen.

## Historischer Wechsel von RC1 auf RC2

Das Upgrade zuerst auf einem separaten Testsystem mit synthetischen Daten durchführen. Vor offizieller Veröffentlichung steht RC2 nur als manuell geprüftes Testpaket zur Verfügung. Beim Wechsel von RC1 keine Deinstallation durchführen. Profilrechte und gespeicherte Spielstände vor und nach dem Update vergleichen. Joomla-Seitencache und vorgeschaltete Caches leeren. Danach öffentliche Verzeichnisse, Serien und Turniere als Gast prüfen und die gewünschte Sichtbarkeit pro Person setzen.

## Vor jedem Update

- Ein Wartungsfenster außerhalb des Spielbetriebs wählen. Änderungen anhalten, Dateien und vollständige Datenbank gemeinsam sichern, etwa mit der vorhandenen Joomla-Backup-Lösung des Vereins. Wiederherstellung vorab auf einem getrennten Testsystem prüfen. Datenbankzugang und Sicherungen geschützt aufbewahren.
- Release Notes und Systemvoraussetzungen prüfen. RC1 benötigt PHP ab 8.3, Joomla ab 5.4.7 innerhalb der Reihen 5 und 6, MySQL ab 8.0.13 oder MariaDB ab 10.6. Zusätzlich gelten die Anforderungen der installierten Joomla-Version.
- Im Joomla-Backend mit Verwaltungsrecht für MateMate, Konfigurationsrecht `core.admin` für MateMate und `core.manage` für den Joomla-Installer anmelden. Für den ZIP-Upload verlangt Joomla Super-User-Rechte. Eine Rolle für die Turnierleitung allein genügt nicht.

## Kanal, Suche und Installation

Unter **Komponenten → MateMate Chess → Softwareupdates** zeigt das Dashboard den lokalen Joomla-Cache und die letzte Prüfung in UTC. Ein leerer Cache belegt keine erfolgreiche Verbindung. Fehler der manuellen Suche sind in der aktuellen Sitzung und in Joomla-Meldungen sichtbar. Ab Joomla 6.2 erscheint die von Joomla übernommene Sicherheitsstufe. Bei älteren Versionen die Release Notes lesen.

Jede Neuinstallation einschließlich RC1 verwendet Stable. Dieser Kanal führt von RC1 zu 1.0.0 und späteren stabilen Versionen. Release Candidate enthält zusätzlich veröffentlichte RCs. Bei Bedarf unter **System → Verwalten → Erweiterungen → Optionen** die Mindeststabilität für Erweiterungen auf Release Candidate setzen. Das betrifft alle Erweiterungen und erfordert eine bewusste Entscheidung. MateMate verändert diese Einstellung nie. Nach einem Kanalwechsel speichern und **Nach Updates suchen** wählen. Dabei wird nur die zugehörige Joomla-Updatequelle umgestellt und ihr Cache verworfen. Nach dem Neuaufbau der Updatequellen in Joomla Kanal und Prüfmodus kontrollieren.

Die regelmäßige Prüfung erfolgt über Joomla und dessen Cache-Intervall. Für rein manuelle Prüfungen das Häkchen entfernen und speichern. Die Quelle bleibt dann bis auf die ausdrückliche Suche deaktiviert. Bei abgebrochenen PHP-Prozessen den Zustand unter **System → Update-Quellen** überprüfen. Die manuelle Suche kann bis zum Joomla-Netzwerktimeout dauern. Sie hält keine Sperre für den Turnierbetrieb.

1. Sicherung wie oben beschrieben durchführen. **Joomla-Updateverwaltung öffnen**, MateMate auswählen und ausdrücklich aktualisieren. Es gibt keine automatische Installation durch MateMate. Updates über CLI oder Hintergrundjobs werden vom Installer-Skript abgewiesen.
2. Alternativ ein offizielles Installations-ZIP von [GitHub Releases](https://github.com/qhorinhalbhand/matemate-chess/releases) beziehen. SHA-256 mit der veröffentlichten Prüfsumme vergleichen, etwa mit `Get-FileHash -Algorithm SHA256 <Datei>` oder `sha256sum <Datei>`. Bei Abweichung abbrechen. Über **System → Installieren → Erweiterungen** hochladen. Niemals ein Quellarchiv oder einen Entwicklungsbranch installieren. Die Komponente vor einem Update installiert lassen.
3. Bei laufenden Turnieren bricht der Installer standardmäßig ab. Nur bei zwingendem Bedarf im Dashboard die betroffenen Turniere prüfen, exakte Zielversion eintragen, Warnung bestätigen und die einmalige Freigabe erteilen. Danach innerhalb von fünf Minuten im selben Browser als derselbe Benutzer installieren. Die Freigabe ist an Ausgangsversion, Zielversion und aktive Turnier-IDs gebunden und wird beim autorisierten Updateversuch verbraucht. Neue aktive Turniere erfordern eine erneute Bestätigung. Sie umgeht weder Integritäts- noch Plattform- oder Sperrprüfungen.
4. Version, Turniere, Spielerdaten, Wertungen und Rollen prüfen. Unter dem Joomla-Protokollpfad enthält `matemate-updates.php` Beginn, Abweisung, Freigabenutzung und Abschluss der Installer-Skriptphase mit Benutzer-ID, Version und gegebenenfalls Turnier-IDs. Zugriff und Aufbewahrung nach Vereinsvorgaben begrenzen. Fehler vor Aufruf des Skripts, etwa beim Download oder Entpacken, sowie Fehler nach dem Skript anhand der Joomla-Meldungen und Serverprotokolle prüfen.

## Schutz und Grenzen

Während der Installation schützen verbindungsgebundene MySQL-Sperren die Schreibzugriffe beider MateMate-Controller einschließlich Wertungsberechnungen und die Updateverwaltung. Bei Konflikten den laufenden Vorgang beenden lassen und erneut versuchen. Direkte SQL-Zugriffe und externe Werkzeuge müssen separat angehalten werden. Gleiche oder ältere Versionen werden beim Update zurückgewiesen.

Der [Joomla-Updateserver](https://manual.joomla.org/docs/building-extensions/install-update/update-server/) liefert Metadaten über HTTPS. Joomla prüft den Paket-Hash des Feeds. Das Installationsskript prüft beim Update außerdem alle entpackten Dateien anhand der eingebetteten SHA-256-Liste. Diese Liste schützt gegen Beschädigung. Wer das Paket manipulieren kann, kann auch die Liste und das Installer-Skript ersetzen. Gleiches gilt für gemeinsam kompromittierte Downloads und veröffentlichte Prüfsummen. Eine spätere Verbesserung wäre ein separat verankerter öffentlicher Schlüssel mit Signaturprüfung vor Ausführung des Pakets, Schlüsselwechsel und Widerrufsverfahren. RC1 enthält keine solche Signaturprüfung.

## Wiederherstellung

Bei einem Fehler die Website in Wartung lassen, Dateistand und Datenbank für die Diagnose sichern und Protokolle prüfen. SQL-Schemaänderungen können implizit Transaktionen abschließen. Es gibt keinen verlässlichen automatischen Rollback. Die vollständigen Joomla-Dateien einschließlich PHP, Medien, Erweiterungen und Konfiguration sowie den passenden Datenbankdump aus derselben Sicherung auf einer leeren, isolierten Umgebung wiederherstellen. Datenbankverbindung und Pfade prüfen, Joomla- und PHP-Cache leeren, Version und Datenbankstruktur vergleichen und die oben genannten Funktionstests ausführen. Erst danach die geprüfte Kombination zurück in Betrieb nehmen. Eine Deinstallation behält die MateMate-Tabellen, ersetzt jedoch keine Sicherung.

## Datenschutz und Offlinebetrieb

Die Joomla-Prüfung ruft abhängig vom Kanal [stable.xml](https://qhorinhalbhand.github.io/matemate-chess/updates/stable.xml) oder [rc.xml](https://qhorinhalbhand.github.io/matemate-chess/updates/rc.xml) über GitHub Pages ab. Änderungen, Dokumentation und Downloads können weitere HTTPS-Anfragen an GitHub und dessen Auslieferungsdienste auslösen. Dabei fallen technisch übliche Daten wie IP-Adresse, Zeitpunkt, angeforderter Pfad und HTTP-Header an. Externe Links im Browser können zusätzlich Referrer übertragen. MateMate fügt keine Vereins-, Spieler-, Turnier- oder Wertungsdaten hinzu. Der Turnierbetrieb benötigt keine Verbindung zum Updateserver, Registrierung, Lizenzaktivierung, Telemetrie oder Token.
