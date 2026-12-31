# GitHub und Veröffentlichung

## Freigabe und Kanäle

[Planung und Abnahme](planung-github.md) · [Plattformprüfung](platform.md) · [Installation](updates.md) · [CI](../.github/workflows/ci.yml)

Ein Dokumentations-PR ändert keine Version und startet keinen Release. Für jede Zusammenführung die Freigabe und den geprüften Head-Commit abgleichen. Eine Veröffentlichung braucht ebenfalls einen ausdrücklichen Auftrag. Die praktische Abnahme bleibt von der technischen Prüfung getrennt.

| Version | GitHub | Joomla |
| --- | --- | --- |
| 1.1.0 | Eingefrorene Stable und Latest während der Testreihe | Stable und RC |
| 1.1.1 bis 1.1.7 | Pre-Release trotz rein numerischer Version, niemals Latest | Nur RC, Tag `rc` |
| 1.2.0 | Stable erst nach ausdrücklicher Betreiberabnahme | Dann Stable und RC |

Die Zuordnung steht im [Feed-Generator](../tools/feeds.py) und im [Entwurfsworkflow](../.github/workflows/draft.yml). Bei neuer Versionsstrategie beide zusammen mit [tests/release.py](../tests/release.py) prüfen. Niemals veröffentlichte Versionsmetadaten rückwirkend korrigieren.

## Vom geprüften Commit zum Update

1. Versionsnummer in `matemate.xml`, `admin/mod_matemate_calendar/mod_matemate_calendar.xml`, `ReleaseInfo`, `release.json` und Dokumentation synchronisieren. Die [Release-Checkliste](planung-github.md#dauerhafte-release-checkliste) einschließlich der lokalen DE/EN-Vorschau durchgehen. Für jede Version docs/releases/VERSION.md schreiben. In release.json die Kompatibilität, eine kurze Klartextbeschreibung und die Joomla-Sicherheitsstufe pflegen. Die Werte 0 bis 4 stehen für keine, geringe, mittlere, hohe und kritische Sicherheitsrelevanz. Joomla 6.2 unterstützt die Stufen, ältere Installationen benötigen die Release Notes. Datenbankänderungen gemäß [Technik](technical.md) für Neuinstallation und Direktupdate abbilden.
2. [Lokale Tests](../CONTRIBUTING.md) ausführen. `python3 tools/build.py dist` packt ausschließlich den Komponenteninhalt mit Manifest im Wurzelverzeichnis, Einzeldatei-Prüfsummen und release.json. SHA-256 der ZIP steht daneben in .zip.sha256. Für eine separate Quellkopie `git archive --format=zip -o source.zip HEAD` außerhalb des Build-Ordners verwenden. Nur die MateMate_Chess-ZIP ist installierbar.
3. PR prüfen lassen. Die CI prüft PHP, XML, Paketstruktur, ausgewählte riskante Funktionen, Browserdarstellung, OpenSkill, SQL-Neuinstallation und synthetische Integrationsfälle mit Joomla 6.2.2 auf MySQL einschließlich öffentlicher Profilseite. Versions- und Prüfsummenchecks ersetzen keine echten Migrations-, Berechtigungs- und Wiederherstellungstests. Bei Fehlern abbrechen. Nach grünen Prüfungen und Freigabe den geprüften Stand mergen. Vor Veröffentlichung auch die CI auf `main` und die Übereinstimmung des Merge-Stands prüfen.
4. Unter [Actions](https://github.com/qhorinhalbhand/matemate-chess/actions) **Prepare draft** auf main mit exakt der Version ohne v starten. Der Workflow wiederholt die Pflichtprüfungen, baut denselben Commit und legt einen Entwurf für vVERSION an. Vorabmarkierung und Ziel-Commit kontrollieren. Für die numerische Testreihe auch beim Veröffentlichen `--prerelease=true --latest=false` beibehalten. Beide Assets werden erneut heruntergeladen und byteweise verglichen. Bei Fehlern einen unvollständigen Entwurf keinesfalls veröffentlichen. Nach Prüfung des Fehlers gegebenenfalls ausschließlich den unfertigen Entwurf verwerfen und neu beginnen.
5. Verantwortlicher prüft im [Entwurf](https://github.com/qhorinhalbhand/matemate-chess/releases) Commit, Versionsnummer, Notes, RC-Markierung, Paket und Prüfsumme, testet die ZIP auf separatem Joomla und entscheidet ausdrücklich über **Publish release**. Danach keine Änderungen an Tag oder Assets. Korrekturen erhalten eine neue Version.
6. Das manuelle Veröffentlichen startet **Publish verified feeds**. Der Ablauf verlässt sich auf kein Folgeereignis eines durch GITHUB_TOKEN veröffentlichten Releases. Bei fehlendem Ereignis oder verzögerter Verfügbarkeit denselben Workflow manuell auf main starten. Der Generator lädt alle öffentlichen Releases ab RC1, prüft Unveränderlichkeit, Status, versionsgebundene URLs, Asset-Digests, Prüfsummendatei, Manifest und Inventar. Kompatibilitätsangaben stammen aus jedem geprüften Paket. Bei Fehlern stoppt er vor dem Deployment.
7. [Website](https://qhorinhalbhand.github.io/matemate-chess/), [Stable](https://qhorinhalbhand.github.io/matemate-chess/updates/stable.xml), [RC](https://qhorinhalbhand.github.io/matemate-chess/updates/rc.xml) und [Changelog](https://qhorinhalbhand.github.io/matemate-chess/updates/changelog.xml) ohne Anmeldung prüfen. Seit 1.0.0 enthält Stable ausschließlich stabile Versionen. RC enthält auch stabile Versionen. Download aus dem Feed mit SHA-256 abgleichen. Auf der Testinstallation Joomla-Updatecache leeren, Kanal und Mindeststabilität prüfen, auf beiden Kanälen suchen und Ergebnis dokumentieren. Bei Testversionen zusätzlich Stable-XML vor und nach Veröffentlichung vergleichen und GitHub Latest kontrollieren. Eine XML-Prüfung allein belegt kein Angebot im Joomla-Backend.

## Vertrauensgrenzen

Eine Prüfsumme erkennt beschädigte Downloads. Wer Paket und Prüfsumme kontrolliert, kann beide ersetzen. Auch das interne Inventar allein beweist keine Herkunft. Deshalb Releases und Tags schützen und nur offizielle Downloads nutzen. Für eine spätere zusätzliche Absicherung kommen signierte Prüfsummen mit getrennt verwaltetem Schlüssel und dokumentiertem Schlüsselwechsel oder verifizierbare Build-Attestierungen infrage. Bei Fehlern Installationen aussetzen, Betreiber informieren und das [Wiederherstellungsverfahren](guide.md) anwenden.

Grundlagen sind [GitHub Releases](https://docs.github.com/en/repositories/releasing-projects-on-github/managing-releases-in-a-repository), [Workflow-Auslöser](https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/trigger-a-workflow) und [GitHub Pages](https://docs.github.com/en/pages/getting-started-with-github-pages/using-custom-workflows-with-github-pages).

## Repository-Schutz

- [Sicherheitsmeldungen](../SECURITY.md) vertraulich behandeln. Schutzregeln für `main`, Tags und die Umgebungen `release-draft` und `github-pages` beibehalten. Bei blockierten Prüfungen die Ursache klären, keine Regeln umgehen.
- Schreibrechte auf die benötigten Jobs beschränken. Neben GitHub-eigenen Actions ist nur der geprüfte Commit von `shivammathur/setup-php` vorgesehen. Pin und GitHub-Freigabeliste abgestimmt ändern. Änderungen an Workflows, Paketbau und Release-Metadaten gesondert prüfen.
