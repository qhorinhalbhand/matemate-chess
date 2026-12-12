# MateMate Chess

![MateMate Chess – Tournament Manager](com_matemate/media/images/branding/matemate-chess-wordmark.png)

**Good games. Great mates.** Open-Source-Schachturnierverwaltung für Vereine und Veranstalter · Open Source Chess Tournament Manager.

## 1.0.0-rc.1

Prüfstand für eine Neuinstallation. Keine Übernahme oder Aktualisierung von Beta-Installationen. Neue technische Kennung **com_matemate**. Bitte vor einem Einsatz den [Testbericht](docs/tests-rc1.md) und die [Betriebsanleitung](docs/guide.md) lesen.

### Turnierbetrieb

- Klassik, Rapid, Blitz und Chess960 im Schweizer Vereinsmodus, Rundenturnier und KO, auch mit den vorhandenen Doppelpartie-Varianten. Tandem mit festen oder ausgelosten Teams und Monster-DYP mit wechselnden Partnern. Keine FIDE-Zertifizierung des Schweizer Vereinsmodus.
- [Turnierserien](docs/superpowers/specs/2026-12-07-beta16-series.md) mit Teilnahmebonus, Streichresultaten, Ranglisten und Archiv. Spielerstatistiken, Ergebnisfreigabe und getrennte Rollen für die Turnierleitung.
- [Turnierangaben](docs/turnierangaben.md) mit Datum, optionaler Ortszeit, disziplinabhängigen Bedenkzeitvorschlägen, mehrstufiger Freitexteingabe, öffentlichen Preiskategorien und optionalen Geld- oder Sachpreisen. Interne Prioritäten bleiben verborgen.
- [Externe Wertungskataloge](docs/katalog.md) für DSB und FIDE. Admins können getrennte Kataloge einlesen, Personen suchen, IDs bestätigen und positive Werte gezielt übernehmen. Manuelle Spieler ohne Verbands-ID bleiben möglich.
- [Tandem-ELO mit OpenSkill Bradley-Terry Full und Chess960-ELO mit Glicko-2](docs/wertungsmodelle.md). Veröffentlichung beim Turnierabschluss mit Prognosen für Tandem und getrennten Wertungsverläufen. Klassische ELO, Rapid-ELO, Blitz-ELO und DWZ bleiben extern oder manuell gepflegt. Bei Neuanlage kann die Chess960-ELO einmalig aus Rapid, klassischer ELO, DWZ oder Blitz in dieser Reihenfolge geschätzt werden. Fehlen diese Werte, gilt der Eintrag im Chess960-Feld, standardmäßig 1500. Importe ändern bestehende interne Wertungen nicht.


### Installation

Joomla 5.4.7 oder getestetes Joomla 6.x, PHP ab 8.3, MariaDB ab 10.6 oder MySQL ab 8.0.13 mit InnoDB. Das Installationspaket MateMate_Chess_1.0.0-rc.1.zip anhand der separaten SHA-256-Datei prüfen. In Joomla unter System → Installieren → Erweiterungen hochladen. Für öffentliche Seiten einen Menüeintrag anlegen. Der Quellcode-Download von GitHub ist kein Joomla-Paket.

[User guide / Anleitung](docs/guide.md) · [Kataloge](docs/katalog.md) · [Updates](docs/updates.md) · [Architektur und Schema](docs/technical.md) · [Roadmap](docs/roadmap.md) · [GitHub und Freigabe](docs/github.md) · [Changelog](CHANGELOG.md) · [Mitwirken](CONTRIBUTING.md) · [Sicherheitsmeldungen](SECURITY.md)

### Herkunft und Lizenz

Developed at Chess department of PSV Duisburg 1920 e.V. · Built by chess players, for chess players.

Aus der Vereinssoftware „Power Chess and Tandem Tournament-Companion“ entstand MateMate Chess. Die Beta-Historie bleibt im Git-Verlauf erhalten. [GPL-2.0-or-later](LICENSE.txt), [MIT-Hinweis zur OpenSkill-Portierung](com_matemate/LICENSE-OpenSkill.txt).
