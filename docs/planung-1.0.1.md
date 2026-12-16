# 1.0.1 · Stabilisierung und Entwicklungsplan im Backend

[Roadmap](roadmap.md) · [Abnahme und Restarbeiten](restarbeiten.md)

**Planungsstand, kein Entwicklungsauftrag.** Der Start setzt den Abschluss der Weihnachtsveranstaltungen einschließlich der Feier am 18. Dezember 2026 und eine anschließende ausdrückliche Freigabe voraus. Die folgenden Beispiele beschreiben künftiges Verhalten.

## Praxis und Regressionen

1. Rückmeldungen von Turnierleitung und Teilnehmern anonymisiert sammeln. Je Befund Turnierformat, Teilnehmerzahl, Rolle, Runde, Schritte, Soll, Ist und Häufigkeit festhalten. Bedienwunsch, bestätigten Defekt und noch ausstehenden Test getrennt führen.
2. Fehler bei Berechtigungen, Datenschutz, Datenintegrität, Ergebnissen und Wertungen zuerst behandeln. Mit künstlichen Daten reproduzieren, einen fehlschlagenden Test ergänzen, gezielt beheben und erneut prüfen. Bei langsamen Abläufen Zeiten und Feldgröße vor und nach der Änderung festhalten.
3. Die [Abnahmefälle](restarbeiten.md) für Rapid, Tandem, abweichende Teilnehmerzahlen, gleichzeitige Eingaben, Archivierung, Rollen und Wiederherstellung durchführen. Die [Prognosespeicherung für OpenSkill](planung-openskill.md) vor dem ersten Ergebnis sowohl in gewerteten als auch ungewerteten Wettbewerben abnehmen.
4. Keine größeren neuen Funktionsbereiche. Den vorhandenen Entwicklungsplan kompakt fortschreiben. Die frühe Prognosesicherung ergänzt die Datenbasis, ohne eine Analyseoberfläche einzuführen.

## Rollierende Backend-Anzeige

Die vorhandene ausklappbare Übersicht bleibt erhalten. Der Kopf nennt die **installierte** Version einschließlich Status. Ein Updateangebot im Cache oder ein Wechsel des Kanals beeinflusst den angezeigten Versionsstand nicht. Sechs bis zehn kurze Zeilen sollen für die aktuelle und mehrere geplante Versionen genügen. Keine technischen Details. Ein optionaler Link zur [vollständigen Roadmap](https://github.com/qhorinhalbhand/matemate-chess/blob/main/docs/roadmap.md) darf für die Anzeige nicht erforderlich sein.

### Beispiel für die Sprachfassungen

**Version 1.0.1 Stable · Entwicklungsplan** / **Version 1.0.1 Stable · Roadmap**

| Version | Deutsch | English |
|---|---|---|
| 1.0.1 | Stabilität, Fehlerkorrekturen, Sicherheit und Bedienung | Stability, fixes, security and usability |
| 1.0.1 | Tandemprognosen auch für ungewertete Begegnungen | Tandem predictions for unrated matches too |
| 1.1.0 | Sicherung, Import, Export und PDF | Backups, import, export and PDF |
| 1.1.0 | Vereinskalender, Jugendfilter und Chess960 | Club calendar, youth filters and Chess960 |
| 1.2.0 | Gruppen, Mannschaftsturniere, K.-o. und Tandem | Groups, team events, knockouts and tandem |
| 1.3.0 | Ligen, Kader, Spieltage und Profilbilder | Leagues, rosters, match days and profile photos |
| 1.4.0 | Statistiken, OpenSkill-Analysen und DSB-Anbindung | Statistics, OpenSkill analysis and DSB integration |
| 1.5.0 | Strengere Regeln und geplantes FIDE-Dutch | Extended rules and planned FIDE Dutch pairing |
| 2.0.0 | Schnittstellen und mögliche FIDE-Anerkennung | Integrations and possible FIDE recognition |

Pro Installation nur die jeweilige Sprache zeigen. Die aktuellen Zeilen vor Freigabe anhand der tatsächlich ausgelieferten Änderungen formulieren. Zukünftige Punkte ausdrücklich als Planung kennzeichnen, etwa „Geplant · Änderungen möglich“ und „Planned · Subject to change“.

### Fortschreibung bei jedem Release

- Fachliche Einträge einmal zentral pflegen. Vorgesehen sind je Thema eine stabile Kennung, Zielversion, Umsetzungsstand, tatsächliche erste Stable-Version und kurze Texte für beide Sprachen. Die konkrete Ablage bleibt offen. Daraus beim Paketbau die lokale Auswahl für die installierte Version erzeugen. Keine zweite Liste im PHP-Quellcode und kein Abruf von GitHub zur Laufzeit.
- Abgeschlossene Funktionen früherer Stable-Versionen ausblenden. Die wichtigsten Änderungen der installierten Version knapp nennen. Offenes nach tatsächlichem Stand und neuer Zielversion weiterführen. Der Ablauf einer Zielversion allein schließt nichts ab.
- In einer Vorabversion die Neuerungen mit „Im Release Candidate“ bzw. „In this release candidate“ kennzeichnen. Frühere stabile Funktionen gelten als Bestand und erscheinen nicht als RC-Neuheit. Eine Übernahme in die fertige Version erst mit der Stable-Freigabe festhalten.
- Ist der PDF-Export in 1.1.0 erschienen, entfällt seine Zeile in 1.2.0. Wurde die Monatsansicht verschoben, bleibt sie bei ihrem neuen Ziel sichtbar. Keine alten Punkte zum Auffüllen der Liste verwenden.

### Abnahme vor jedem Paketbau

- Versionsnummer und Status gegen Manifest prüfen, einmal als RC und einmal als Stable. Die Anzeige nach einem Update und bei nicht erreichbarem GitHub vergleichen.
- Prüfen, dass ausgelieferte, verschobene und teilweise fertige Themen korrekt behandelt werden. Deutsche und englische Texte müssen denselben Stand wiedergeben.
- Auf- und Zuklappen per Tastatur, sichtbarer Fokus, Kontrast, Textvergrößerung und Umbruch ohne horizontales Scrollen in beiden Joomla-Farbmodi auf Notebook und Smartphone prüfen.
- Abgleich von Roadmap, Release Notes, Changelog und lokal ausgelieferter Kurzfassung im Freigabeprotokoll festhalten.
