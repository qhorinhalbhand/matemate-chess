# MateMate Chess 1.0.0-rc.1 · Prüfung vom 12.12.2026

## Einsatzentscheidung

**Für eine Generalprobe geeignet. Noch keine uneingeschränkte Freigabe für den ersten Vereinswettkampf.** Die geprüften lokalen Kernabläufe funktionieren. Die entscheidenden offenen Punkte sind eine Generalprobe auf dem Vereinsserver mit der vorgesehenen Rollenverteilung, eine dort nachgewiesene vollständige Wiederherstellung und ein belastbarer Ausweichplan. Kataloge vor dem Turniertag prüfen oder manuell arbeiten. Keine Updates während einer Veranstaltung einplanen.

## Erfolgreich ausgeführt

Alle Daten waren künstlich. Keine Vereinsinstallation verändert. Grundlage war der vollständige Beta-19-Dateistand auf main, Commit 0f1fa3e. Vor Beginn lag keine weitere offene PR vor.

| Bereich | Ergebnis |
| --- | --- |
| Lokale PHP-Suite | Alle 23 Skripte in tests/*.php erfolgreich. Die vollständige Runde vor der letzten Testergänzung lieferte 387 PASS-Zeilen. SQLite prüft die Services, keine InnoDB-Sperren. |
| Statische Prüfung | PHP-Syntax in Komponente und Tests, XML, gleiche deutsche und englische Sprachschlüssel ohne Dubletten, Prüfung auf alte technische Kennungen, ZIP-CRC und Dateiinventar bestanden. Die vier Bilddateien sind bytegleich mit den Originalen. |
| Modelle | Python OpenSkill 6.2.0 mit 512 Begegnungen und je neun Werten, maximale absolute Abweichung 7,11 × 10⁻¹⁵. Glickman-Beispiel mit 1464,05, RD 151,52 und Volatilität rund 0,059996 innerhalb der vorgegebenen Toleranz. |
| Simulation | Nach 400 Runden Korrelation bei Monster-DYP 0,9875, Chess960 0,9877, festen Partnern 0,4125. Feste Partner lassen sich über reine Mannschaftsergebnisse schlecht unterscheiden. [Versuchsaufbau und Grenzen](wertungsmodelle.md). |
| Künstliche Verbandsdaten | Parser, Größen- und Formatgrenzen, Länderfilter, Zuordnung, Übernahme, Mehrfachaufruf, Sammelaktualisierung und Rollback. [Details](katalog.md). |
| Lokale Joomla-Tests | Joomla 5.4.7 und 6.2.2, PHP 8.3.20 und MariaDB 11.4.8, vier frische Installationen in zwei Durchgängen. Katalog, Anmeldewerte, Chess960-Preise und Historien, Berger-Plan, Freilos, Rückfarben, kurze Bedenkzeit mit mehrtägigem Zeitplan, Tandem, kampflose Ergebnisse, Abschluss, Schutz vor doppelter Veröffentlichung. |
| Browser | Chromium mit echtem Administrator auf beiden Versionen. Komponentenübersicht, Startzeit 00:00, Zahl der Vorschläge je Einzeldisziplin, Filter, Layout 1920 und 1366 Pixel Breite, Serien und öffentliche Navigation. Separat simulierte helle und dunkle Administratorfarben sowie manuelle Paarungsauswahl. |
| Sperren und Updates | Zwei MariaDB-Verbindungen auf beiden Joomla-Versionen. Konflikte für Schreib- und Updatezugriff blockiert und nach Freigabe aufgelöst. Joomla-Backend per Chromium von Stable auf RC mit manueller Suche umgestellt. Künstliches Folge-ZIP bei aktivem Turnier mit ACTIVE abgewiesen, nach ausdrücklicher Freigabe installiert und protokolliert. Kanal und manuelle Suche erhalten. Neue Testspalte für 13 Profile, acht Historieneinträge, ein laufendes Turnier und 20 Tabellen nachgewiesen. Anschließender Anmelde- und Historientest erfolgreich. Kein Test-Release veröffentlicht. |
| Deinstallation und Sicherung | In zwei weiteren Testläufen Komponente deregistriert, jeweils 15 Profile erhalten. Erneute Installation, Testturnier, konsistenter Dump mit mariadb-dump --single-transaction und Wiederherstellung in zwei neue Datenbanken. CHECKSUM TABLE für Spieler, Turniere und Modellhistorie jeweils identisch. |
| GitHub | [CI auf Ubuntu 24.04](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/48919994258) für 5.4.7 und 6.2.2 erfolgreich. MySQL 8.0, PHP 8.3, Neuinstallation, Regression und Integration. Lokales ZIP mit LF-Zeilenenden entspricht dem GitHub-Build. Drei Release-Tests einschließlich synthetischer Feed-Daten, defekter Prüfsumme und fehlgeschlagener Abrufe bestanden. |

## Fehler im Verlauf

Die ersten Tests erkannten das alte Datumsformat, fehlende Zeitvorschläge und eine überholte Beta-Migrationsannahme. Die RC-Schemaprüfung unterscheidet nun löschende Anweisungen von Fremdschlüsseln mit ON DELETE. Lokale Browserläufe mit weitergeleiteter Anmeldung überschritten zunächst das Zeitlimit. Explizite Loopback-Adresse und getrennter Aufruf der Zielseite funktionierten. Der erste PR-Lauf unter Joomla 6 scheiterte beim Aktualisieren eines fremden Microsoft-Paketarchivs mit HTTP 403. Nach Beschränkung auf Ubuntu-Paketquellen bestanden beide Jobs. Unterschiedliche Zeilenenden in drei lokalen Dateien wurden vor dem abschließenden Build vereinheitlicht. Die lokale Browserprüfung des künstlichen Updates lief vor dieser reinen EOL-Normalisierung.

## Sicherheitsprüfung und verbleibende Grenzen

Geprüft wurden Controller und Rechtezuordnung, POST-Token, getrennte Korrekturrechte, abgeschlossene Turniere, ausgeblendete Historien, Behandlung von Namen und Preisen, Katalogdateien und Zuordnungen, lokale Medienpfade, Transaktionsgrenzen, konkurrierende Datenbankzugriffe, Freigabebindung und Prüfsummen. Kein bestätigter offener kritischer Fehler in diesen Abläufen. Dies ist eine gezielte Quellcode- und Regressionprüfung, keine unabhängige Sicherheitszertifizierung. Joomla selbst und installierte Fremderweiterungen gehören zum Vertrauensbereich. Ein manipuliertes Installationsskript kann schon vor einer komponenteneigenen Prüfung laufen. Nur vertrauenswürdige Pakete verwenden.

**Nicht durchgeführt** wurden vollständige Importe realer Verbandsbestände, ein Audit aller Abhängigkeiten und jeder Rechtekombination, ein vollständiger Barrierefreiheitstest, reale Mobilgeräte und physische Bildschirmtests. Die Browseransichten sind keine vollständige Prüfung aller Templates und Branding-Kombinationen. Keine Live-Veröffentlichung, kein Abruf eines veröffentlichten RC über Joomla, keine vollständige Prüfung der zeitgesteuerten Abfragen, kein absichtlich abgebrochener echter Download, kein absichtlich fehlschlagendes produktionsgleiches DDL, keine zwei gleichzeitigen vollständigen Installerläufe. Sperr- und Feedtests decken Teilaspekte ab. Auch der Betrieb bei vollständig unterbrochener Netzwerkverbindung wurde nicht durchgängig simuliert.

**Vor Ort erforderlich** sind HTTPS und PHP-Limits, Medien- und Logrechte, Zeitzone, Caching, tatsächliche Rollen mit Testkonten, anonyme Direktaufrufe und Datenschutz, Auslosung bis Abschluss mit realistischer Größe, Unterbrechung und Wiederanlauf, vollständiger Restore einschließlich Dateien auf getrenntem Ziel, Backup-Zeitpunkt und Ersatzverfahren bei Ausfall. Die erste offizielle Aktualisierung auf dem Testserver mit RC-Kanal prüfen. Produktiv bei Stable bleiben.

## Wiederholung

Im Repository jedes PHP-Skript direkt unter tests mit PHP CLI ausführen. Für rating-service muss Python im Suchpfad sein. Python-Abhängigkeiten aus tools/requirements.txt installieren und Chromium bereitstellen. tests/admin-theme.py, tests/manual-selection.py, tests/openskill-reference.py und tests/release.py mit Python ausführen. Paket über python tools/build.py erstellen. Der CI-Ablauf in tools/joomla-ci.sh verwendet nur frische Testsysteme.

Lokal php tests/integration/joomla-NAME.php JOOMLA_ROOT --synthetic-local-test für matemate zuerst, danach rounds, registration, ratings und update-lock. Für den künstlichen Updatetest nur bei rounds zusätzlich --prepare-upgrade angeben. MM_QA_USER und MM_QA_PASSWORD temporär für ein lokales Testkonto setzen. Mit Python tests/integration/overview-browser.py LOOPBACK_URL und anschließend tests/integration/upgrade-browser.py LOOPBACK_URL ZIP --synthetic-local-test ausführen. Letzteres verändert ausschließlich die dafür vorgesehene Testinstallation. Die zusätzliche Version ist kein Release.
