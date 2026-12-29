![MateMate Chess](com_matemate/media/images/branding/matemate-chess-wordmark.png)

[![Stable](https://img.shields.io/github/v/release/qhorinhalbhand/matemate-chess)](https://github.com/qhorinhalbhand/matemate-chess/releases/latest) [![CI](https://github.com/qhorinhalbhand/matemate-chess/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/qhorinhalbhand/matemate-chess/actions/workflows/ci.yml) [![GPL 2+](https://img.shields.io/badge/license-GPL--2.0%2B-blue)](LICENSE.txt)

# MateMate Chess

**[Deutsch](README.de.md) · [Download 1.1.0 Stable](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip) · [SHA-256](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip.sha256) · [Guide](docs/guide.md) · [What's new](docs/releases/1.1.0.md)**

MateMate Chess is a self-hosted, open-source extension for chess clubs and tournament organizers running Joomla 6. Run a club night from the frontend, publish pairings and standings on a projector, or plan a season of home and away matches. Your club controls its data and uses its existing Joomla accounts.

**Test track.** [1.1.1 preview](docs/releases/1.1.1.md) adds automatic tournament dates and independent player directory and rating list settings. For isolated tests only. Stable remains 1.1.0. [Planned stages](docs/planung-1.2.0.md).

## Tournaments

- **Formats.** Individual chess, fixed Bughouse teams and changing partners in Monster-DYP. Choose club Swiss, round robin, double rounds or supported knockout formats. Plan individual playing days across midnight. Combine tournaments into a series with participation bonuses and dropped results.
- **At the board.** Register participants, create pairings, correct results and publish live standings. Display Chess960 positions or prescribed openings. Use configurable tie-breaks and the available rule checks. Strict FIDE Dutch pairing remains disabled.
- **Results.** Print lists with club branding, save as PDF through the browser or export supported individual events to TRF. The software does not submit official ratings.
- **Players.** Search the local player database and imported DSB and FIDE catalogs. Manage DWZ and Elo independently of internal OpenSkill ratings for Bughouse and Glicko-2 for Chess960. Profiles include ranking history and privacy controls.

## Club organization

- **[Members](docs/mitgliederdaten117.md).** Optional register with membership history, playing eligibility, contribution status, voluntary supplements, contacts, addresses and youth contacts. Give treasurers scoped access. No banking or accounting.
- **[Teams](docs/mannschaften118.md).** Appoint captains and deputies, set season ranks, track availability and fill boards. Schedule opponents and venues for adult and youth teams. These are club planning tools. Check federation eligibility separately.
- **[Calendar](docs/kalender118.md).** List, month and archive views, recurring events, category filters, colours, match and tournament dates, public ICS downloads and subscriptions.
- **[Access](docs/rechte110.md).** Assign users and groups to roles including club board, competition manager, tournament director, captain, youth officer, trainer and treasurer. Test permissions using separate accounts.

## Install and update

Use Joomla 6.2.2 or newer in the 6.x series, PHP 8.4 or 8.5 and MySQL 8.0.13+ with InnoDB. MySQL 8.4 LTS is preferred. Keep PHP 8.5 for the direct upgrade from 1.0.7.

1. Back up files and database together and test the restore on a separate site. Finish running tournaments first.
2. Verify the [installer ZIP](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip) against its [checksum](https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.1.0/MateMate_Chess_1.1.0.zip.sha256). In Joomla choose **System → Install → Extensions**. Upload the installer, not a source archive. For an existing installation use the Stable channel or upload the ZIP without uninstalling.
3. Review component options, permissions, calendar visibility and menu items. Enable the membership register only when needed. [Operator checklist](docs/abnahme-110.md) · [Backups and data transfer](docs/datenverwaltung-110.md) · [Platform](docs/platform.md)

## Screenshots · synthetic data

[Tournaments](docs/screenshots/tournaments.png) · [Rating list](docs/screenshots/ranking.png) · [Team matches in dark mode](docs/screenshots/matches-768-dark.png)

## Project

[Roadmap](docs/roadmap.md) · [Issues](https://github.com/qhorinhalbhand/matemate-chess/issues) · [Discussions](https://github.com/qhorinhalbhand/matemate-chess/discussions) · [Contributing](CONTRIBUTING.md) · [Report security issues privately](SECURITY.md) · [Release history](https://github.com/qhorinhalbhand/matemate-chess/releases)

Developed at the chess department of PSV Duisburg 1920 e.V. MateMate Chess grew out of the Power Chess and Tandem Tournament-Companion. [GPL-2.0-or-later](LICENSE.txt) · [OpenSkill notice](com_matemate/LICENSE-OpenSkill.txt)

*Good games. Great mates.*
