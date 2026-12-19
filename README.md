# MateMate Chess

![MateMate Chess – Tournament Manager](com_matemate/media/images/branding/matemate-chess-wordmark.png)

**Good games. Great mates.** Open-Source-Schachturnierverwaltung für Vereine und Veranstalter · Open Source Chess Tournament Manager.

## 1.0.6-rc.1 · Nur zum Testen / Test only

[Rundenverwaltung](docs/rounds106.md) · [Bretter und Punkte](docs/boards106.md) · [Beamer](docs/screen106.md) · [Setzwertungen](docs/seed106.md) · [Abnahme](docs/tests-1.0.6-rc.1.md) · [Vorabversion](https://github.com/qhorinhalbhand/matemate-chess/releases/tag/v1.0.6-rc.1)

Aktualisierung nur auf einer gesicherten Testkopie. Der Stable-Kanal bleibt unverändert. Test on a separate copy with a full backup.

## 1.0.5 Stable

[Installationspaket herunterladen](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.0.5/MateMate_Chess_1.0.5.zip) · [SHA-256](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.0.5/MateMate_Chess_1.0.5.zip.sha256)

**Neu** · Die Teilnehmerfilter nutzen die verfügbare Breite und brechen in schmalen Bereichen automatisch um. [Anleitung und Beispiele](docs/guide.md)

**PHP 8.5.0 oder neuer ist erforderlich.** Die native Joomla-6-Integration läuft mit deaktiviertem Kompatibilitäts-Plugin. Vor dem [Update von 1.0.4](docs/updates.md) die [Plattform prüfen](docs/platform.md) und Dateien sowie Datenbank gemeinsam sichern.

MateMate Chess bietet [Partnerwechsel](docs/rotation-rc4.md), acht Monster-Feinwertungen, Ranglistenvorlagen, phasenbezogene Duelle und ein [begrenztes Berger-Profil](docs/strict-rc4.md). Strenges FIDE-Dutch bleibt deaktiviert. **DYP-Turniere aus der Zeit vor RC4 einschließlich einmalig zugeloster Teams sperren die Aktualisierung.** Bitte [Abnahme und Migration](docs/tests-rc4.md) vor Installation lesen.

Weitere Funktionen umfassen [K.-o.-Duelle](docs/duels-rc3.md), [Qualifikation, Team-K.-o. und Doppel-K.-o.](docs/knockout.md), [Trostrunden](docs/trostrunden.md), [konfigurierbare Tabellenwertungen](docs/rankings-rc3.md) und einen [grafischen Spielplan](docs/schedule-rc3.md).

**Vor dem Update von RC2** Dateien und Datenbank zusammen sichern und die Wiederherstellung testen. Vorhandene K.-o.-Turniere aus früheren Versionen können nicht übernommen werden und sperren das Update auch bei einer Ausnahmegenehmigung. Der Installer löscht keine Turniere. Zuerst eine getrennte Testinstallation verwenden.

[Prüfprotokoll](docs/tests-1.0.5.md) · [Funktionsumfang und Grenzen](docs/tests-rc4.md) · [Anleitung](docs/guide.md) · [Release Notes](docs/releases/1.0.5.md)

### Turnierbetrieb

- Klassik, Rapid, Blitz und Chess960 im Schweizer Vereinsmodus, Rundenturnier und KO, auch mit den vorhandenen Doppelpartie-Varianten. Tandem mit festen oder ausgelosten Teams und Monster-DYP mit wechselnden Partnern. Keine FIDE-Zertifizierung des Schweizer Vereinsmodus.
- [Turnierserien](docs/superpowers/specs/2026-12-07-beta16-series.md) mit Teilnahmebonus, Streichresultaten, Ranglisten und Archiv. Spielerstatistiken, Ergebnisfreigabe und getrennte Rollen für die Turnierleitung.
- [Turnierangaben](docs/turnierangaben.md) mit Datum, optionaler Ortszeit, disziplinabhängigen Bedenkzeitvorschlägen, mehrstufiger Freitexteingabe, öffentlichen Preiskategorien und optionalen Geld- oder Sachpreisen. Interne Prioritäten bleiben verborgen.
- [Externe Wertungskataloge](docs/katalog.md) für DSB und FIDE. Admins können getrennte Kataloge einlesen, Personen suchen, IDs bestätigen und positive Werte gezielt übernehmen. Manuelle Spieler ohne Verbands-ID bleiben möglich.
- [Tandem-ELO mit OpenSkill Bradley-Terry Full und Chess960-ELO mit Glicko-2](docs/wertungsmodelle.md). Veröffentlichung beim Turnierabschluss mit Prognosen für Tandem und getrennten Wertungsverläufen. Klassische ELO, Rapid-ELO, Blitz-ELO und DWZ bleiben extern oder manuell gepflegt. Bei Neuanlage kann die Chess960-ELO einmalig aus Rapid, klassischer ELO, DWZ oder Blitz in dieser Reihenfolge geschätzt werden. Fehlen diese Werte, gilt der Eintrag im Chess960-Feld, standardmäßig 1500. Importe ändern bestehende interne Wertungen nicht.


### Installation

Für 1.0.5 gelten Joomla 6 ab 6.2.2, PHP ab 8.5.0, MariaDB ab 10.6 oder MySQL ab 8.0.13 mit InnoDB. Das Installationspaket MateMate_Chess_1.0.5.zip anhand der separaten SHA-256-Datei prüfen. In Joomla unter System → Installieren → Erweiterungen hochladen. Für öffentliche Seiten einen Menüeintrag anlegen. Der Quellcode-Download von GitHub ist kein Joomla-Paket.

[User guide / Anleitung](docs/guide.md) · [Kataloge](docs/katalog.md) · [Updates](docs/updates.md) · [Architektur und Schema](docs/technical.md) · [Roadmap](docs/roadmap.md) · [GitHub und Freigabe](docs/github.md) · [Changelog](CHANGELOG.md) · [Mitwirken](CONTRIBUTING.md) · [Sicherheitsmeldungen](SECURITY.md)

### Herkunft und Lizenz

Developed at Chess department of PSV Duisburg 1920 e.V. · Built by chess players, for chess players.

Aus der Vereinssoftware „Power Chess and Tandem Tournament-Companion“ entstand MateMate Chess. Die Beta-Historie bleibt im Git-Verlauf erhalten. [GPL-2.0-or-later](LICENSE.txt), [MIT-Hinweis zur OpenSkill-Portierung](com_matemate/LICENSE-OpenSkill.txt).
