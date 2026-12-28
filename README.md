# MateMate Chess

## 1.1.0-rc.8 · Vereinsmannschaften und Terminplanung

[Meine Mannschaften](docs/mannschaften118.md) ermöglicht die Erfassung eines Saisonspielplans direkt im Frontend. Der [Vereinskalender](docs/kalender118.md) trennt den allgemeinen Kalender von gefilterten Joomla-Menüs und blättert standardmäßig nach zwölf Terminen. Die [Planungshilfe](docs/spielplan118.md) unterstützt Runden über Mitternacht.

[Installation](docs/updates.md) · [Praktische Prüfung](docs/abnahme-118.md) · [Prüfprotokoll](docs/tests-1.1.0-rc.8.md) · [Rechte](docs/rechte110.md). Ausschließlich Vorabversion. Produktiv bleibt 1.0.7.

Erweiterte Verbands- und Ligafunktionen sind zurückgestellt. Frühere Versionsbeschreibungen geben den damaligen Stand wieder. Die Daten bleiben gespeichert. Keine neue Tabelle erforderlich. Das Rechteprofil umfasst sieben weitere Kennungen O29 bis O35.

## 1.1.0-rc.7 · Bisheriger Stand

[Mitgliederkartei](docs/mitgliederdaten117.md) mit zeitbezogener Spielberechtigung, [Kassenwart und P01–P17](docs/rechte110.md), [Kalenderfilter, Farben und Quellenprüfung](docs/kalender117.md) sowie überarbeitete Turniererstellung. [Abnahme](docs/abnahme-117.md) und [Prüfprotokoll](docs/tests-1.1.0-rc.7.md) gehören zu #94 und #108. Die praktische Freigabe steht aus. Produktiv bleibt 1.0.7.

[Installationshinweise](docs/updates.md) · Joomla 6 ab 6.2.2, PHP 8.4 oder 8.5, MySQL mit InnoDB, bevorzugt 8.4 LTS. Für die bisherige Stable-Version 1.0.7 weiter PHP 8.5 verwenden.

## [1.1.0-rc.6](docs/releases/1.1.0-rc.6.md) · Testversion

[Kalender](docs/kalender116.md) mit kompakten Monats- und Listenansichten, Kurzbezeichnungen und Terminen über Mitternacht. [Eröffnungsvorgaben](docs/eroeffnungsplan-rc6.md) mit [3.865 lokalen ECO-Varianten](docs/eco.md), gespeicherten Stellungen und Beamerfreigabe. [Installation und Vereinsabnahme](docs/abnahme-116.md) · [Prüfprotokoll](docs/tests-1.1.0-rc.6.md). Stable bleibt 1.0.7.

## [1.1.0-rc.5](docs/releases/1.1.0-rc.5.md) · Release Candidate

- Automatische oder manuelle Freigabe der Chess960-Stellung, Wiederholungsschutz, Beamer mit Paarungen und Diagramm, lokale SVG-Figuren und kontrastreiche Bedienung.
- Gemeinsame [Anmeldung](docs/registration115.md) mit lokaler DSB- und FIDE-Suche, Gastprofilen und getrennten Rechten D13 und D14.
- Schnellere erste Schweizer Runde und zusätzliche Browser-, Wiederherstellungs- und Upgradeprüfungen. Keine neuen Tabellen. Stable bleibt 1.0.7.
- [Update und Abnahme](docs/abnahme-115.md) · [Prüfprotokoll](docs/tests-1.1.0-rc.5.md) · [Messwerte](docs/performance-115.md)

## [1.1.0-rc.4](docs/releases/1.1.0-rc.4.md) · Teststand

- Separate Turniererstellung, korrigierte Sprachressourcen und rollenabhängige Rechteverwaltung.
- [Mannschaften](docs/mannschaften-113.md) mit Saisonplanung, geschützten Plätzen, Verfügbarkeiten und befristeten Aufträgen.
- [Chess960](docs/chess960-114.md), protokollierter Rücktritt, PDF über Browserdruck und TRF16 für geeignete Einzelturniere.
- [Anleitung und Grenzen](docs/praxis-114.md) · [Testprotokoll](docs/tests-1.1.0-rc.4.md) · [Abnahme](docs/abnahme-114.md). Stable bleibt 1.0.7.

![MateMate Chess – Tournament Manager](com_matemate/media/images/branding/matemate-chess-wordmark.png)

**Good games. Great mates.** Open-Source-Schachturnierverwaltung für Vereine und Veranstalter · Open Source Chess Tournament Manager.

## 1.1.0-rc.3 · Testserver

[Releasehinweise](docs/releases/1.1.0-rc.3.md) · [Rechte einrichten](docs/rechte110.md) · [Daten sichern und übertragen](docs/datenverwaltung-110.md) · [Testprotokoll und Grenzen](docs/tests-1.1.0-rc.3.md)

[Kalender, Vorlagen und Modul](docs/guide.md) · [Mannschaften](docs/mannschaften-113.md) · [Testserver-Checkliste](docs/abnahme-113.md)

Vor dem Upgrade von 1.0.7, 1.1.0-rc.1 oder 1.1.0-rc.2 Joomla-Dateien und Datenbank getrennt sichern. Die neuen Sicherungspunkte sind erst nach der Migration verfügbar. Ausschließlich isoliert mit synthetischen Datensätzen erproben.

## 1.0.7 Stable

[Turnierkorrekturen](docs/edit107.md) · [Veranstaltungsorte und Serienvorgaben](docs/venues107.md) · [Beamerlayout und Brettbedarf](docs/screen106.md)

[Rundenverwaltung](docs/rounds106.md) · [Bretter und Punkte](docs/boards106.md) · [Beamer und Siegerehrung](docs/screen106.md) · [Setzwertungen](docs/seed106.md) · [Anfangswertungen](docs/initial106.md) · [Planung](docs/planner106.md) · [Abnahme](docs/tests-1.0.7.md) · [Release](docs/releases/1.0.7.md)

[Installationspaket herunterladen](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.0.7/MateMate_Chess_1.0.7.zip) · [SHA-256](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.0.7/MateMate_Chess_1.0.7.zip.sha256)

**Ab 1.0.6 wird ausschließlich MySQL unterstützt.** Die Unterstützung für MariaDB endet dauerhaft. MySQL with InnoDB is the only supported database. [Anleitung und Beispiele](docs/guide.md)

**PHP 8.5.0 oder neuer ist erforderlich.** Die native Joomla-6-Integration läuft mit deaktiviertem Kompatibilitäts-Plugin. Vor dem [Update von 1.0.5 oder 1.0.6](docs/updates.md) die [Plattform prüfen](docs/platform.md) und Dateien sowie Datenbank gemeinsam sichern.

MateMate Chess bietet [Partnerwechsel](docs/rotation-rc4.md), acht Monster-Feinwertungen, Ranglistenvorlagen, phasenbezogene Duelle und ein [begrenztes Berger-Profil](docs/strict-rc4.md). Strenges FIDE-Dutch bleibt deaktiviert. **DYP-Turniere aus der Zeit vor RC4 einschließlich einmalig zugeloster Teams sperren die Aktualisierung.** Bitte [Abnahme und Migration](docs/tests-rc4.md) vor Installation lesen.

Weitere Funktionen umfassen [K.-o.-Duelle](docs/duels-rc3.md), [Qualifikation, Team-K.-o. und Doppel-K.-o.](docs/knockout.md), [Trostrunden](docs/trostrunden.md), [konfigurierbare Tabellenwertungen](docs/rankings-rc3.md) und einen [grafischen Spielplan](docs/schedule-rc3.md).

**Vor dem Update von RC2** Dateien und Datenbank zusammen sichern und die Wiederherstellung testen. Vorhandene K.-o.-Turniere aus früheren Versionen können nicht übernommen werden und sperren das Update auch bei einer Ausnahmegenehmigung. Der Installer löscht keine Turniere. Zuerst eine getrennte Testinstallation verwenden.

[Prüfprotokoll](docs/tests-1.0.7.md) · [Funktionsumfang und Grenzen](docs/tests-rc4.md) · [Anleitung](docs/guide.md) · [Release Notes](docs/releases/1.0.7.md)

### Turnierbetrieb

- Klassik, Rapid, Blitz und Chess960 im Schweizer Vereinsmodus, Rundenturnier und KO, auch mit den vorhandenen Doppelpartie-Varianten. Tandem mit festen oder ausgelosten Teams und Monster-DYP mit wechselnden Partnern. Keine FIDE-Zertifizierung des Schweizer Vereinsmodus.
- [Turnierserien](docs/superpowers/specs/2026-12-07-beta16-series.md) mit Teilnahmebonus, Streichresultaten, Ranglisten und Archiv. Spielerstatistiken, Ergebnisfreigabe und getrennte Rollen für die Turnierleitung.
- [Turnierangaben](docs/turnierangaben.md) mit Datum, optionaler Ortszeit, disziplinabhängigen Bedenkzeitvorschlägen, mehrstufiger Freitexteingabe, öffentlichen Preiskategorien und optionalen Geld- oder Sachpreisen. Interne Prioritäten bleiben verborgen.
- [Externe Wertungskataloge](docs/katalog.md) für DSB und FIDE. Admins können getrennte Kataloge einlesen, Personen suchen, IDs bestätigen und positive Werte gezielt übernehmen. Manuelle Spieler ohne Verbands-ID bleiben möglich.
- [Tandem-ELO mit OpenSkill Bradley-Terry Full und Chess960-ELO mit Glicko-2](docs/wertungsmodelle.md). Veröffentlichung beim Turnierabschluss mit Prognosen für Tandem und getrennten Wertungsverläufen. Klassische ELO, Rapid-ELO, Blitz-ELO und DWZ bleiben extern oder manuell gepflegt. Bei leerem Chess960-Feld gelten standardmäßig 80 % DWZ und 20 % Klassik-ELO, ersatzweise eine Einzelquelle, Rapid, Blitz oder 1200. Importe ändern bestehende interne Wertungen nicht.


### Installation

Für 1.0.7 gelten Joomla 6 ab 6.2.2, PHP ab 8.5.0, MySQL ab 8.0.13 mit InnoDB. Das Installationspaket MateMate_Chess_1.0.7.zip anhand der separaten SHA-256-Datei prüfen. In Joomla unter System → Installieren → Erweiterungen hochladen. Für öffentliche Seiten einen Menüeintrag anlegen. Der Quellcode-Download von GitHub ist kein Joomla-Paket.

[User guide / Anleitung](docs/guide.md) · [Kataloge](docs/katalog.md) · [Updates](docs/updates.md) · [Architektur und Schema](docs/technical.md) · [Roadmap](docs/roadmap.md) · [GitHub und Freigabe](docs/github.md) · [Changelog](CHANGELOG.md) · [Mitwirken](CONTRIBUTING.md) · [Sicherheitsmeldungen](SECURITY.md)

### Herkunft und Lizenz

Developed at Chess department of PSV Duisburg 1920 e.V. · Built by chess players, for chess players.

Aus der Vereinssoftware „Power Chess and Tandem Tournament-Companion“ entstand MateMate Chess. Die Beta-Historie bleibt im Git-Verlauf erhalten. [GPL-2.0-or-later](LICENSE.txt), [MIT-Hinweis zur OpenSkill-Portierung](com_matemate/LICENSE-OpenSkill.txt).

[RC4 · Datenmodell und Übertragung](docs/praxis-114.md) · [Vereinsabnahme](docs/abnahme-114.md)
