# Abnahme 1.1.0-rc.1

Dieser Stand dient der Erprobung auf isolierten Systemen. [Anforderungskatalog](auftrag-110.md) und [Fortschritt](https://github.com/qhorinhalbhand/matemate-chess/issues/94) unterscheiden Soll und Abnahme.

## Nachweise

- [Integrierter Testlauf](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/50871798244) erfolgreich. Der [PR](https://github.com/qhorinhalbhand/matemate-chess/pull/95) enthält die Folgeprüfung einschließlich der zusätzlichen UUID-Sperre für Rollenbindungen. Der Entwurfsworkflow wiederholt die Prüfungen auf dem Merge-Commit.
- PHP-Lint, PHP-Regressionen, Paket-, XML- und Releaseprüfungen, OpenSkill-Vergleich, Chromium mit Playwright 1.66.0. Geprüft wurden unter anderem Personenfilter, geschützte Felder, Layout, Ranglisten, Paarungseditor, Zeitplan, Präsentation und Backendnavigation.
- Native Joomla-Installation und In-Place-Update von 1.0.7 mit laufendem Testturnier, Sperre und expliziter Ausnahme. Referenzpaket SHA-256 f0cda0a4e058b81572f1e721048c2ab66deb578b7c9d1266e1f15e22e5ac517d. Vergleich der bisherigen fachlichen Spalten und Prüfung des abgeschalteten Kompatibilitätsplugins. Zusätzlich lokal Joomla 6.2.2, PHP 8.5.14, MySQL 8.4.10. Keine Vereinsdaten.
- Matrix mit 220 Aufgaben und 15 Rollen, Objektbereiche und kombinierte Rollen als automatisierte Regeltests. Zwei Joomla-Konten für eine laufende Runde, fremdes Turnier, reduzierte Ansicht und veraltete Eingabe. Zwei getrennte MySQL-Verbindungen konkurrieren um Ergebnis und Abschluss. Wertungsanforderung ohne Veröffentlichung, danach genau zwei Historieneinträge für zwei Spieler.
- Lokale Rücksicherung und Vergleich der Sporttabellen, Einstellungen und Logo ohne Berechtigungsübernahme. Regressionen für defekte Archive, wiederholte Übernahme, Identitätskonflikte, Verwechslung historischer Referenzen, Fließkommazahlen und veraltete Vorschau. Abbruch während der Schreiboperation über SQLite-Trigger. Veränderte UUIDs zu bestehender Freigabe müssen die Vorschau stoppen.

## Offene Abnahme und Umsetzung

Keine Freigabe für Vereinsbetrieb. Keine vollständige Prüfung aller Rollen über alle Endpunkte, aller Sprachen, Templates oder Browser. Kein Last- oder Ausfalltest des Hostings, kein unabhängiges Sicherheitsaudit, kein Nachweis für MySQL 8.0.13. Die Datenbankrücksicherung ersetzt keine vollständige Wiederanlaufprobe bis zum Login auf einem anderen Server. Zwei unabhängige Joomla-Installationen mit kompletter fachlicher Zuordnung aller importierten Referenzen stehen aus.

[Rechte](rechte110.md) und [Daten](datenverwaltung-110.md) beschreiben die Grenzen. Offen bleiben insbesondere Jugendhierarchie, feinere Verwaltungsoberflächen, umfassende Katalog-Sonderfälle, konfliktbehaftete Dubletten, Zeitplanung von Sicherungen, vollständige Transfer-Vorschau, lokale Weiterverwendung historischer Turniere und Serien und gesicherte Rechtezuordnung. Kein wertungswirksamer Import. Vor jeder Folgeversion neue Daten in Inventar und Migration aufnehmen.

## Manuell prüfen

1. Wegwerfinstallation mit extern gesicherten synthetischen Ausgangsdaten, Versions- und Kanalkontrolle.
2. Rechtevorschau und zwei getrennte Helferkonten, private Namen und fremde Objekte prüfen.
3. Adressen ändern und alte Kopie vergleichen. Mitgliedschaft wechseln, Katalog mit sinkendem Wert prüfen, fehlenden Wert klären.
4. Sicherung herunterladen, prüfen, Testdaten ändern, wiederherstellen, Zugriff, Tabellen, Logos und Historien vergleichen. Spieler zweimal übertragen, Archivdokument ohne zweite Wertung öffnen.
5. Mit der externen Sicherung die gesamte Testinstallation zurücksetzen und Anmeldung und Sichtbarkeit erneut vergleichen.
