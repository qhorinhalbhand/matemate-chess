# MateMate Chess · Entwicklungsplanung auf GitHub

[Roadmap](roadmap.md) · [Restarbeiten](restarbeiten.md) · [Release-Verfahren](github.md)

## Wo wird was gepflegt?

| Bereich | Aufgabe |
|---|---|
| Roadmap und Detailpläne | Entwicklungsrichtung, Abhängigkeiten, fachliche Grenzen und mittelfristige Ziele |
| [Milestones](https://github.com/qhorinhalbhand/matemate-chess/milestones) | Je eine angestrebte Stable-Version ohne feste Frist. Die zugehörigen RCs verwenden denselben Milestone. |
| [Issues](https://github.com/qhorinhalbhand/matemate-chess/issues) | Konkrete Anforderungen, Fehler, Optimierungen und Prüfungen mit Abnahmekriterien, Abhängigkeiten und Planverweisen |
| [Pull Requests](https://github.com/qhorinhalbhand/matemate-chess/pulls) | Änderungen prüfen, Testnachweise zusammenführen und nach Freigabe mergen |
| [Actions](https://github.com/qhorinhalbhand/matemate-chess/actions) | Tests, Paketbau, Integrität, Release-Vorbereitung und Veröffentlichung der Feeds |
| [Releases](https://github.com/qhorinhalbhand/matemate-chess/releases) | Tatsächlich ausgelieferte Versionen mit geprüften Artefakten und Einschränkungen |
| [Pages](https://qhorinhalbhand.github.io/matemate-chess/) | Öffentliche Dokumentation und Joomla-Updatequellen |
| [Discussions](https://github.com/qhorinhalbhand/matemate-chess/discussions) | Fragen, Feedback und Vorschläge vor der Konkretisierung als Aufgabe |
| [Security Advisories](https://github.com/qhorinhalbhand/matemate-chess/security/advisories) | Vertrauliche Bearbeitung und abgestimmte Veröffentlichung von Sicherheitsproblemen gemäß [Sicherheitsrichtlinie](../SECURITY.md) |

## Zuordnung der Aufgaben

Für die Testreihe gilt die [Zuordnung im Detailplan](planung-1.2.0.md#zuordnung-der-arbeitspakete). Vor Arbeitsbeginn [Milestones](https://github.com/qhorinhalbhand/matemate-chess/milestones) und verknüpfte Issues einschließlich Kommentaren prüfen. Daueraufgaben #66 bis #69 versionsübergreifend verfolgen. Ein älterer Planungsstand ist kein Abnahmenachweis.

## Von der Idee bis zur Abnahme

1. Vor dem Anlegen offene und geschlossene Issues durchsuchen. Verwandte Anforderungen bündeln, wenn sie gemeinsam abgenommen werden können. Fachliche Vorgaben in der Roadmap verlinken.
2. Je Aufgabe Ziel, überprüfbare Kriterien, Abhängigkeiten, offene Entscheidungen und ggf. RC4-Kennung benennen. Eine Zielversion und passende [Labels](https://github.com/qhorinhalbhand/matemate-chess/labels) wählen. Versionsübergreifende Aufgaben dürfen ohne Milestone bleiben. Konkrete Prüfläufe einem Release zuordnen.
3. Art, Bereich und Priorität unterscheiden. Kritische Befunde sofort behandeln. Ein fehlender Test ist kein bestätigter Fehler. Keine konkreten ungeklärten Sicherheitslücken, Zugangsdaten oder personenbezogenen Daten öffentlich dokumentieren.
4. Im PR zunächst auf das Issue verweisen. Automatische Schließung nur einsetzen, wenn alle Kriterien mit dem Merge erfüllt sind. Für ausstehende Praxisprüfungen das Issue offen lassen. Abnahme durch Testprotokoll, Prüfergebnis und relevante Versionsangabe belegen.
5. Bei Verschiebung das offene Issue in den neuen Milestone verschieben und die Begründung, Roadmap sowie [Backend-Vorschau](../com_matemate/admin/src/Shared/ReleaseInfo.php) aktualisieren. Bei einer Teilabnahme erledigte Kriterien nachweisen und den Rest nachvollziehbar verknüpfen. Keine pauschale Schließung anhand der Versionsnummer.

## Dauerhafte Release-Checkliste

- [ ] Seit der letzten Stable-Version tatsächlich abgeschlossene und weiterhin offene Aufgaben abgleichen. Blockierende Befunde nachprüfen.
- [ ] Roadmap, Detailpläne, Milestones, Issue-Zuordnung und Kurztexte für die rollierende Backend-Anzeige gemeinsam aktualisieren. Vorabstatus und geplante Funktionen unterscheiden. Beide Sprachfassungen offline prüfen.
- [ ] Prüfungen zu Last, Migration, Rücksicherung, Rollen, Datenschutz, Sicherheit und Kernfunktionen für die Zielversion dokumentieren. Grenzen und offene Entscheidungen nennen.
- [ ] Changelog, Anleitung, Lizenzangaben, Paket, Manifest und Integrität mit dem freigegebenen Commit vergleichen. Update-Sperren und beide Kanäle prüfen.
- [ ] Nach Veröffentlichung tatsächliches Angebot in Joomla prüfen. Milestone erst nach Abnahme oder nachvollziehbarer Neuzuordnung aller Restarbeiten schließen. Daueraufgaben fortführen.

## Übergabe des Release-Gates 1.0.0

Das [ursprüngliche Issue #1](https://github.com/qhorinhalbhand/matemate-chess/issues/1) bleibt die historische Checkliste. [RC1-Prüfung](tests-rc1.md), [RC4-Matrix](tests-rc4.md) und [Stable-Protokoll](tests-1.0.0.md) belegen Teilprüfungen, keine vollständige Sicherheits- oder Betriebsabnahme. Alle zehn Prüfpunkte sind in der [Übergabe an die Folge-Issues](https://github.com/qhorinhalbhand/matemate-chess/issues/1#issuecomment-7757292878) dokumentiert. Das historische Gate wurde nach der Zuordnung geschlossen. Die vollständige Betriebsabnahme und das unabhängige Audit sind damit nicht bescheinigt.
