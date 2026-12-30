# MateMate Chess 1.1.2 · Abnahme auf dem Testserver

Diese Vorschau gehört auf ein isoliertes Testsystem. Stable bleibt 1.1.0. Vor einem Update Dateien und Datenbank zusammen sichern. Eine gesonderte Übernahme experimenteller Daten aus 1.1.1 ist kein Freigabekriterium.

## Installation und Spieler

- [ ] Joomla 6 ab 6.2.2, PHP 8.4 oder 8.5, MySQL ab 8.0.13 mit InnoDB. Prüfsumme vergleichen. Einmal leer installieren, einmal eine gefüllte Kopie von 1.1.0 direkt aktualisieren. Bei aktiven Turnieren zuerst den Schutz prüfen.
- [ ] Vorher und nachher Spieler, Sichtbarkeit, externe Kennungen, Serien, abgeschlossene Turniere, Partien, Preise, Historien, Kalendereinträge und Berechtigungen vergleichen. Direkte Links als Gast prüfen.
- [ ] Als Administrator ein vorhandenes Profil ohne URL-Zusatz öffnen. Mit duplicate=0 und Testdubletten vergleichen. Mit fehlendem Zusammenführungsrecht darf keine Zusammenführung möglich sein.
- [ ] Manuelle Anlage, Einzelimport und Vereinsimport aus dem DSB prüfen. Speichern und wieder öffnen. Verzeichnis und Rangliste getrennt schalten, beide öffentlichen Seiten als Gast neu laden. Kalenderkategorie eines veröffentlichten Turniers wechseln.
- [ ] Bei 375, 768, 1366 und 1920 Pixeln Hell/Dunkel, Beschriftungen, Tabulator, Eingabe- und Schaltflächen sowie Umbruch kontrollieren.

## Sportliche Beispiele

Für A bis C ein freies Einzelturnier Rapid im Schweizer Modus anlegen. Noch keine Runde auslosen. Teilnehmer hinzufügen und im Turnier den Bereich **Gruppenphase und Finalrunde** öffnen. Erst die Vorschau erzeugen. Gruppennamen, Feinwertungen und Plätze prüfen. Änderungen an Zuordnungen mit **Manuell** erneut in der Vorschau prüfen. Nach der Bestätigung jede Gruppe separat fortführen.

- [ ] **A** · 16 Personen, vier Gruppen, Schlangenlinie, einfaches Rundenturnier, je zwei weiter, K.-o. und Platz drei. Drei Runden je Gruppe mit insgesamt 24 Partien. Eine Gruppe vorziehen. Acht verschiedene Qualifikanten prüfen. Viertelfinale, Halbfinale und beide Endspiele austragen. Remis mit Farbwechsel entscheiden. Der Finalsieger muss Platz eins erhalten.
- [ ] **B** · 12 Personen, drei Vierergruppen, je zwei weiter, eine Finalgruppe mit vollständiger Übernahme. Nach 18 Partien der Vorrunde müssen drei direkte Vergleiche übernommen werden. Nur zwölf neue Partien ansetzen. In der Spielhistorie dürfen insgesamt nur 30 Partien stehen. Zum Vergleich ohne Übernahme 15 neue Partien spielen.
- [ ] **C** · 13 Personen, drei Gruppen mit 5/4/4, je zwei weiter, K.-o. Nur Punkte für die Vorrunde festlegen. In einer Vierergruppe gewinnt A alles, D verliert alles, B und C spielen remis. Vor dem Stichkampf darf kein automatischer Übergang möglich sein. Stichkampf entscheiden. Sechs Qualifizierte, zwei Freilose, zwei echte Erstrundenpartien kontrollieren. Ein Ergebnis vor der Folgeauslosung begründet berichtigen. Dieselbe Eingabe erneut absenden. Nach gespielter Folgerunde muss die Änderung scheitern.
- [ ] **D** · Eigenständiges Doppel-K.-o., acht Personen, Entscheidungsfinale zulassen. Den Sieger des Verliererbaums das erste Finale gewinnen lassen. Zweites Finale ausspielen und beide Wege einschließlich zweiter Niederlagen prüfen.
- [ ] **E** · Eigenständiges Einzel-K.-o., zwei reguläre Partien mit Farbwechsel, zwei Blitzpartien 3+2 und Armageddon. In beiden ersten Stufen jeweils Gleichstand herstellen. Im Armageddon Remis eintragen und Weiterkommen der festgelegten Farbe prüfen.
- [ ] Zusätzlich zwei Platzierungsgruppen nach Quote sowie je eine Gruppe pro Rang testen. Zweimal dieselbe Person bei manueller Setzung wählen. Der Start muss abgewiesen werden. Freilose dürfen keine Partien erzeugen.
- [ ] Als Gast, Turnierleiter und Administrator vergleichen. Im Beamerbetrieb laufende Gruppen, Ranglisten, offene Entscheidungen, Seitenwechsel, Halbfinale, Endspiele und Abschlusstabelle kontrollieren. Am Smartphone Details aufklappen.
- [ ] Turnier abschließen, archivieren, Serienpunkte und Sonderpreise prüfen. Bei Abweichungen Turniermodus, Gruppen, Runden, letzte Eingaben, Rolle, Sprache und Breite ohne echte Spielerdaten protokollieren.

## Technische Einordnung

Das optionale Feld `#__matemate_tournaments.phase_plan` speichert Konfiguration, Entwurf, Einheiten pro Gruppe, Rundenzuordnung, Entscheidungen und Protokoll. Die Installation ergänzt das Feld ohne Neuberechnung. Bestandsdaten ohne Plan verwenden den bisherigen Pfad. Die Einheiten der Phasenlogik sind IDs. Der aktuelle Adapter verwendet Einzelspieler. Die Speicherung nutzt die bestehende Turniersperre, CSRF- und Rollenprüfung, Revisionen und Transaktionen. Ergebnisse und Freilose verbleiben in den normalen Tabellen. Überträge sind abgeleitete Ansichten. Platzierungsblöcke folgen zuerst den Finalgruppen und danach den Vorrundenrängen. Die Punkte in der Gesamtansicht beziehen sich auf die jeweilige Wertungsphase.

Der Entwurf ist nur für Paarungsberechtigte sichtbar. Gruppen werden vor der ersten regulären Auslosung eingerichtet. Im neuen Gruppenmodus bleiben Teilnehmer, Setzung und Regeln gesperrt. Eine freie Paarungskorrektur über die normale Schweizer Rundenmaske und phasenübergreifende Punktkorrekturen sind gesperrt. Bei unlösbarer Schweizer Paarung ist ein bestätigter vorzeitiger Gruppenabschluss möglich. Bereits gespielte Folgepartien werden nie stillschweigend entfernt. Für eine Änderung zuerst ungespielte abhängige Runden und gegebenenfalls die Finalzuordnung ausdrücklich zurücknehmen. Auch gleichzeitige Eingaben mit veraltetem Stand müssen scheitern.

### Grenzen

- Einzel, klassisch, Rapid und Blitz im freien Modus. Zwei bis 64 Gruppen mit mindestens zwei aktiven Teilnehmern. Das bestehende Datenmodell erlaubt höchstens 255 gespeicherte Runden pro Turnier einschließlich Stichkämpfen und Wiederholungen. Bei großen Feldern Reserven lassen. Gruppenrunden haben eigene lokale Nummern. Die Spieltagsplanung führt keine separaten Gruppenkalender.
- Finalgruppen spielen einfach, bei vollständigem Übertrag aus Doppelrunden doppelt. Bei teilweisem Übertrag zählt die erste direkte Begegnung, bei vollständigem alle. Der Gruppen-K.-o. nutzt einen festen Baum mit optionalem Spiel um Platz drei und Wiederholung nach Remis. Umfassende Duellregeln und Double Elimination stehen im eigenständigen K.-o. zur Verfügung. Der Beamer zeigt den Baum als kompakte Rundenfolge.
- Keine neue Mannschaftsverwaltung, keine neue FIDE-Engine. #52 bleibt für übergreifende Sperren und Regelentscheidungen offen. Die praktische Betreiberabnahme steht aus.
- [K.-o.-Details](ko112.md) · [Spielereditor](player112.md) · [Entwicklungsplan](planung-1.2.0.md)
