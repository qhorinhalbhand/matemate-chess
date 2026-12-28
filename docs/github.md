# GitHub und Veröffentlichung

## 1.1.0 Stable

[Freigabeprotokoll](tests-1.1.0.md) · [Aktuelle Installation](updates.md). PR, main und Release-Entwurf prüfen dieselbe Version. Erst nach Artefaktvergleich veröffentlichen. Beide Updatequellen anhand des öffentlichen Downloads und der SHA-256-Datei prüfen.

## Plattformfreigabe nach 1.0.2

Der MySQL-Lauf testet mit PHP 8.5 die Mindestversion und die jeweils aktuelle stabile Joomla-6-Version. Ein eigener PHP-8.4-Lauf prüft Kompatibilität und Fachlogik. Bei Gleichheit reicht pro Datenbank ein Durchlauf. Vor Freigabe [Checkliste](platform.md) und Betreiberbestätigung prüfen. Das Aktualisieren des Action-Pins erfordert eine abgestimmte Änderung der GitHub-Freigabeliste. Release-Entwurf erst für eine ausdrücklich gewählte Version mit eigenen Release Notes.

## Releasepflege ab 1.0.1

Für jede Veröffentlichung Roadmap, Status der Issues, Meilenstein und den lokalen Entwicklungsplan in ReleaseInfo samt DE/EN prüfen. Nur abgenommene Funktionen abschließen. Paket und Prüfsumme vor der unveränderlichen Veröffentlichung mit dem freigegebenen Commit abgleichen. Nach Pages-Deployment beide Kanäle von der Vorgängerversion aus kontrollieren. [Prüfprotokoll 1.0.1](tests-1.0.1.md)

## Historischer Status vor RC1

**Lokal umgesetzt** sind Paketbau, Prüfsummen, CI, Entwurfsworkflow, Pages-Quellen, Feed-Generator, leere Startdateien, Issue-Vorlagen, Sicherheitsrichtlinie und Beitragsregeln. **Vom Betreiber als aktiviert gemeldet** sind Issues, Discussions und Immutable Releases. **Vorbereitet** sind die [RC1-Release-Notes](releases/1.0.0-rc.1.md) und die folgenden Einstellungen. Dieses Dokument bestätigt keine Änderung am GitHub-Konto, keine erfolgreiche Cloud-Ausführung und keine öffentliche Freigabe.

## Noch durch den Repository-Administrator zu prüfen oder einzurichten

1. Unter [General](https://github.com/qhorinhalbhand/matemate-chess/settings) Issues, Discussions und Immutable Releases prüfen. Unter [Security](https://github.com/qhorinhalbhand/matemate-chess/settings/security_analysis) Private vulnerability reporting, Dependency graph und Dependabot alerts einschalten. Über [Security Advisories](https://github.com/qhorinhalbhand/matemate-chess/security/advisories) den vertraulichen Meldeweg prüfen.
2. Unter [Actions](https://github.com/qhorinhalbhand/matemate-chess/settings/actions) GitHub-eigene Actions und ausschließlich den geprüften Commit von shivammathur/setup-php gemäß ci.yml zulassen. Standard-Token auf Lesen begrenzen, automatische PR-Freigaben ausschalten und externe Beiträge vor Ausführung prüfen. Nur der Draft-Job erhält Schreibrechte für Inhalte. Änderungen an Workflows, Release-Metadaten und Build-Skripten immer gesondert prüfen.
3. Unter [Rulesets](https://github.com/qhorinhalbhand/matemate-chess/settings/rules) für main PR-Pflicht, Pflichtprüfung tests (6.2.2, mysql), Review durch eine weitere Person soweit verfügbar, Schutz vor Löschung und Force-Push einrichten. Für Tags v* Erstellung auf Freigabeverantwortliche beschränken, Änderungen und Löschung sperren. Tag-Erstellung beim manuellen Veröffentlichen zulassen.
4. Unter [Pages](https://github.com/qhorinhalbhand/matemate-chess/settings/pages) GitHub Actions als Quelle und HTTPS einstellen. In [Environments](https://github.com/qhorinhalbhand/matemate-chess/settings/environments) release-draft nur für main, github-pages für main und Tags v* erlauben. Falls verfügbar Freigabe durch den Projektverantwortlichen verlangen. Keine persönlichen Tokens oder GitHub Packages nötig.
5. [Discussions](https://github.com/qhorinhalbhand/matemate-chess/discussions) öffnen, Kategorien bearbeiten, bestehende Kategorien weiterverwenden und den Begrüßungstext nach Prüfung anheften.

| Kategorie | Format | Beschreibung |
| --- | --- | --- |
| Announcements | Announcement | Official releases and maintenance notices |
| General | Open-ended | Community news and general exchange |
| Q&A | Question / Answer | Setup and tournament questions with accepted answers |
| Ideas | Open-ended | Explore proposals before opening issues |
| Tournament Experiences | Open-ended | Lessons from events with anonymised examples |
| Show and Tell | Open-ended | Share workflows and club branding |
| Testing & Release Candidates | Open-ended | Test plans, environments and RC feedback |

> Welcome to MateMate Chess! Tell us how your club runs tournaments. Ask for help in Q&A, discuss ideas here and use Issues for reproducible bugs. Include software versions and synthetic examples. Never post player details, login data, private settings or vulnerability details. Report security issues privately through the Security tab. Good games. Great mates.

## Vom geprüften Commit zum Update

1. Versionsnummer in matemate.xml, ReleaseInfo, release.json und Dokumentation synchronisieren. Für jede Version docs/releases/VERSION.md schreiben. In release.json die Kompatibilität, eine kurze Klartextbeschreibung und die Joomla-Sicherheitsstufe pflegen. Die Werte 0 bis 4 stehen für keine, geringe, mittlere, hohe und kritische Sicherheitsrelevanz. Joomla 6.2 unterstützt die Stufen, ältere Installationen benötigen die Release Notes. Datenbankänderungen gemäß [Technik](technical.md) im Installationsschema und als neue SQL-Migration abbilden.
2. [Lokale Tests](../CONTRIBUTING.md) ausführen. `python3 tools/build.py dist` packt ausschließlich den Komponenteninhalt mit Manifest im Wurzelverzeichnis, Einzeldatei-Prüfsummen und release.json. SHA-256 der ZIP steht daneben in .zip.sha256. Für eine separate Quellkopie `git archive --format=zip -o source.zip HEAD` außerhalb des Build-Ordners verwenden. Nur die MateMate_Chess-ZIP ist installierbar.
3. PR prüfen lassen. Die CI prüft PHP, XML, Paketstruktur, ausgewählte riskante Funktionen, Browserdarstellung, OpenSkill, SQL-Neuinstallation und synthetische Integrationsfälle mit Joomla 6.2.2 auf MySQL einschließlich öffentlicher Profilseite. Versions- und Prüfsummenchecks ersetzen keine echten Migrations-, Berechtigungs- und Wiederherstellungstests. Bei Fehlern abbrechen. Erst nach Freigabe main aktualisieren.
4. Unter [Actions](https://github.com/qhorinhalbhand/matemate-chess/actions) **Prepare draft** auf main mit exakt der Version ohne v starten. Der Workflow wiederholt die Pflichtprüfungen, baut denselben Commit und legt einen Entwurf für vVERSION an. RCs erhalten die Vorabmarkierung. Beide Assets werden erneut heruntergeladen und byteweise verglichen. Bei Fehlern einen unvollständigen Entwurf keinesfalls veröffentlichen. Nach Prüfung des Fehlers gegebenenfalls ausschließlich den unfertigen Entwurf verwerfen und neu beginnen.
5. Verantwortlicher prüft im [Entwurf](https://github.com/qhorinhalbhand/matemate-chess/releases) Commit, Versionsnummer, Notes, RC-Markierung, Paket und Prüfsumme, testet die ZIP auf separatem Joomla und entscheidet ausdrücklich über **Publish release**. Danach keine Änderungen an Tag oder Assets. Korrekturen erhalten eine neue Version.
6. Das manuelle Veröffentlichen startet **Publish verified feeds**. Der Ablauf verlässt sich auf kein Folgeereignis eines durch GITHUB_TOKEN veröffentlichten Releases. Bei fehlendem Ereignis oder verzögerter Verfügbarkeit denselben Workflow manuell auf main starten. Der Generator lädt alle öffentlichen Releases ab RC1, prüft Unveränderlichkeit, Status, versionsgebundene URLs, Asset-Digests, Prüfsummendatei, Manifest und Inventar. Kompatibilitätsangaben stammen aus jedem geprüften Paket. Bei Fehlern stoppt er vor dem Deployment.
7. [Website](https://qhorinhalbhand.github.io/matemate-chess/), [Stable](https://qhorinhalbhand.github.io/matemate-chess/updates/stable.xml), [RC](https://qhorinhalbhand.github.io/matemate-chess/updates/rc.xml) und [Changelog](https://qhorinhalbhand.github.io/matemate-chess/updates/changelog.xml) ohne Anmeldung prüfen. Seit 1.0.0 enthält Stable ausschließlich stabile Versionen. RC enthält auch stabile Versionen. Download aus dem Feed mit SHA-256 abgleichen. Auf der Testinstallation Joomla-Updatecache leeren, Kanal und Mindeststabilität prüfen, auf beiden Kanälen suchen und Ergebnis dokumentieren. Keine Testversionen öffentlich verteilen.

## Vertrauensgrenzen

Eine Prüfsumme erkennt beschädigte Downloads. Wer Paket und Prüfsumme kontrolliert, kann beide ersetzen. Auch das interne Inventar allein beweist keine Herkunft. Deshalb Releases und Tags schützen und nur offizielle Downloads nutzen. Für eine spätere zusätzliche Absicherung kommen signierte Prüfsummen mit getrennt verwaltetem Schlüssel und dokumentiertem Schlüsselwechsel oder verifizierbare Build-Attestierungen infrage. RC1 bringt keine eigene Signaturprüfung mit. Bei Fehlern Installationen aussetzen, Betreiber informieren und das [Wiederherstellungsverfahren](guide.md) anwenden.

Grundlagen sind [GitHub Releases](https://docs.github.com/en/repositories/releasing-projects-on-github/managing-releases-in-a-repository), [Workflow-Auslöser](https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/trigger-a-workflow) und [GitHub Pages](https://docs.github.com/en/pages/getting-started-with-github-pages/using-custom-workflows-with-github-pages).


## Übergabe RC1

Der Sicherungstag v1.0.0-beta19 wurde lokal auf 0f1fa3e38d568cddfec696d9be2bbab7b0f32501 gesetzt. Im authentifizierten Checkout mit git show v1.0.0-beta19 prüfen und mit git push origin refs/tags/v1.0.0-beta19 übertragen. Bei Konflikt nicht überschreiben. Dieser historische Tag startet keinen RC-Release.

Der Entwicklungsbranch und [PR 14](https://github.com/qhorinhalbhand/matemate-chess/pull/14) wurden angelegt. CI lief auf GitHub. Der Release-Workflow arbeitet erst nach Review und Integration auf main. Nach Prüfung des freigegebenen Commits „Prepare draft“ mit 1.0.0-rc.1 ausführen. Die Freigabe des Entwurfs bleibt eine separate Entscheidung. Ohne Zugang zu den Repository-Einstellungen konnten Schutzregeln, Pages und Kategorien nicht abschließend bestätigt werden.
