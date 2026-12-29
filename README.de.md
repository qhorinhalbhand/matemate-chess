![MateMate Chess](com_matemate/media/images/branding/matemate-chess-wordmark.png)

[![Stable](https://img.shields.io/github/v/release/qhorinhalbhand/matemate-chess)](https://github.com/qhorinhalbhand/matemate-chess/releases/latest) [![CI](https://github.com/qhorinhalbhand/matemate-chess/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/qhorinhalbhand/matemate-chess/actions/workflows/ci.yml) [![GPL 2+](https://img.shields.io/badge/license-GPL--2.0%2B-blue)](LICENSE.txt)

# MateMate Chess

**[English](README.md) · [1.1.0 Stable herunterladen](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip) · [SHA-256](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip.sha256) · [Anleitung](docs/guide.md) · [Neuerungen](docs/releases/1.1.0.de.md)**

MateMate Chess ist eine quelloffene Joomla-Erweiterung für Schachvereine, Jugendabteilungen und Turnierveranstalter. Die Daten bleiben auf eurem Server. Mit den vorhandenen Joomla-Konten könnt ihr Turniere direkt auf der Website leiten, Begegnungen am Beamer zeigen und die Saison eurer Mannschaften planen.

**Testreihe.** [1.1.1 Pre-Release](docs/releases/1.1.1.md) ergänzt automatische Turniertermine und getrennte Freigaben für Spielerverzeichnis und Wertungslisten. Nur auf isolierten Testsystemen verwenden. Stable bleibt 1.1.0. [Entwicklungsplan](docs/planung-1.2.0.md).

## Turniere und Wertungen

- **Turnierformen.** Einzel, Tandem mit festen Partnern und Monster-DYP mit wechselnden Partnern. Schweizer System im Vereinsmodus, Rundenturniere, Doppelrunden und unterstützte K.-o.-Formate. Spieltage auch über Mitternacht planen. Turnierserien mit Gesamtwertung, Teilnahmebonus und Streichresultaten bilden.
- **Turnierleitung.** Teilnehmer anmelden, Paarungen erstellen, Ergebnisse korrigieren und Zwischenstände veröffentlichen. Chess960-Stellungen und vorgegebene Eröffnungen anzeigen. Feinwertungen und verfügbare Regelprüfungen wählen. Strenges FIDE-Dutch bleibt deaktiviert.
- **Ausgabe.** Listen mit Vereinslogo drucken, über den Browser als PDF speichern oder geeignete Einzelturniere als TRF ausgeben. Keine automatische offizielle Wertung.
- **Spielerbestand.** DSB- und FIDE-Kataloge importieren und durchsuchen. DWZ und Elo getrennt von den Vereinswertungen OpenSkill für Tandem und Glicko-2 für Chess960 führen. Ranglisten, Profile und Wertungsverläufe mit abgestufter Namensanzeige nutzen.

## Vereinsbetrieb

- **[Mitglieder](docs/mitgliederdaten117.md).** Optionale Kartei mit Mitgliedschaftsarten und Verläufen, Spielberechtigung, Beitragsstatus, freiwilligen Zusatzbeiträgen, Adressen und Kontakten für Minderjährige. Kassenwart mit eigenen Rechten. Keine Buchhaltung oder Bankdaten.
- **[Vereinsmannschaften](docs/mannschaften118.md).** Saison, Mannschaftsführer und Stellvertretung festlegen. Heim- und Auswärtsspiele mit gegnerischen Vereinen und Spielorten planen. Ranglisten, Verfügbarkeiten und Aufstellungen für Erwachsene und Jugend pflegen. Die Prüfung der Verbandsspielberechtigung bleibt beim Verein.
- **[Kalender](docs/kalender118.md).** Listen, Monatsansicht und Archiv mit Terminserien, Kategorien, Filtern und Farben. Mannschaftsspiele und Turniere integrieren. Öffentliche Termine als ICS herunterladen oder abonnieren.
- **[Rollen](docs/rechte110.md).** Joomla-Benutzer und Gruppen gezielt zuordnen, etwa für Vorstand, Spielleitung, Turnierleitung, Mannschaftsführung, Jugendwart, Trainer und Kassenwart. Mit getrennten Konten prüfen.

## Installation und Aktualisierung

Joomla 6 ab 6.2.2, PHP 8.4 oder 8.5 und MySQL ab 8.0.13 mit InnoDB. Empfohlen wird MySQL 8.4 LTS. Beim direkten Update von 1.0.7 PHP 8.5 beibehalten.

1. Dateien und Datenbank zusammen sichern und die Wiederherstellung auf einer Kopie testen. Laufende Turniere vorher abschließen.
2. [Installationspaket](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip) anhand der [Prüfsumme](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip.sha256) kontrollieren. Unter **System → Installieren → Erweiterungen** hochladen. Für bestehende Installationen den Stable-Kanal oder den ZIP-Upload ohne Deinstallation verwenden.
3. Optionen, Berechtigungen, Kalenderfreigabe und Menüs prüfen. Mitgliederkartei nur bei Bedarf aktivieren. [Abnahme](docs/abnahme-110.md) · [Sicherung und Datenaustausch](docs/datenverwaltung-110.md) · [Plattform](docs/platform.md)

## Bildschirmansichten mit Testdaten

[Turniere](docs/screenshots/tournaments.png) · [Rangliste](docs/screenshots/ranking.png) · [Mannschaftsspiele im Dunkelmodus](docs/screenshots/matches-768-dark.png)

## Entwicklung

[Roadmap](docs/roadmap.md) · [Fehler melden](https://github.com/qhorinhalbhand/matemate-chess/issues) · [Diskussionen](https://github.com/qhorinhalbhand/matemate-chess/discussions) · [Mitwirken](CONTRIBUTING.md) · [Sicherheitsmeldungen](SECURITY.md) · [Versionen](https://github.com/qhorinhalbhand/matemate-chess/releases)

Entwickelt bei der Schachabteilung des PSV Duisburg 1920 e.V. MateMate Chess entstand aus dem Power Chess and Tandem Tournament-Companion. [GPL-2.0-or-later](LICENSE.txt) · [OpenSkill-Lizenzhinweis](com_matemate/LICENSE-OpenSkill.txt)

*Good games. Great mates.*
