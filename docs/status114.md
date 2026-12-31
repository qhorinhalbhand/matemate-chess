# Arbeits- und Abnahmeplan 1.1.4

- [x] Frontend mit 16 aktiven Spielern, vier Mannschaften zu vier Brettern, drei Runden und 24 Ergebnissen durchspielen.
- [x] Neuinstallation und Direktupdate von 1.1.0 getrennt prüfen.

Ausgangspunkt ist 0cfb5c7. Der Test von 1.1.3 über den Backend-Kadereditor deckte die Frontend-Aufnahme nicht ab. Keine produktiven Daten verwenden.

- [ ] MateMate Chess 1.1.4 – Integration der Mannschaftsturniere, Team-Turnierserien, Kampfnamen und zentrales Anmeldesystem
- [ ] 1. Vorbereitung und grundlegende Entwicklungsstrategie
- [x] 1.1 Bestandsaufnahme
- [x] 1.2 Prioritäten
- [x] 1.3 Ausdrückliche Freiheit zur Umstrukturierung
- [ ] 2. Arbeitspaket A – Nacharbeiten aus der praktischen Abnahme
- [x] 2.1 Kritischer Fehler bei der Spieleraufnahme in Mannschaftsturniere
- [x] 2.2 Falsche Benutzeroberfläche in der Turnierleiteransicht
- [ ] 2.3 Unzureichende Platznutzung in der Spielerverwaltung
- [ ] 2.4 Verständliche Fehlermeldungen
- [ ] 2.5 Darkmode und Farbkontraste
- [ ] 3. Arbeitspaket B – Vollständige Integration der Mannschaftsturniere
- [x] 3.1 Gemeinsame Turniererstellung
- [ ] 3.2 Einheitliche organisatorische Funktionen
- [x] 3.3 Entfernung der Tandem-Sonderoption
- [x] 3.4 Mannschaftsspezifische Konfiguration
- [x] 3.5 Dynamische Formularsteuerung
- [ ] 3.6 Verständliche Beschriftungen
- [x] 3.7 Wertungsmodus bei Mannschaftsturnieren
- [ ] 4. Arbeitspaket C – Spielerpool und Mannschaftsbildung
- [x] 4.1 Turnier unabhängig von Teilnehmern anlegen
- [ ] 4.2 Gemeinsamer Spielerpool
- [ ] 4.3 Übersicht des Spielerpools
- [x] 4.4 Mannschaften zunächst auch ohne Kader anlegen
- [ ] 4.5 Verfahren zur Mannschaftsbildung
- [x] 4.6 Vereinsmannschaften übernehmen
- [ ] 4.7 Bedienung
- [ ] 5. Arbeitspaket D – Veröffentlichung und vollständige organisatorische Integration
- [ ] 5.1 Einheitliche Veröffentlichungssteuerung
- [x] 5.2 Öffentliche Turnierübersicht
- [x] 5.3 Vereinskalender
- [ ] 5.4 Öffentliche Turnierdetailseite
- [ ] 5.5 Beameransicht
- [ ] 5.6 Organisatorische Gleichwertigkeit sämtlicher Turnierarten
- [ ] 6. Arbeitspaket E – Kampfnamenverwaltung
- [ ] 6.1 Neuer Stammdatenbereich
- [x] 6.2 Mitgelieferte Standardlisten
- [ ] 6.3 Auswahl im Turniereditor
- [ ] 6.4 Prioritäten der Namensvergabe
- [ ] 6.5 Verwaltung innerhalb eines Turniers
- [x] 6.6 Dauerhafte Speicherung
- [x] 6.7 Migration bestehender Kampfnamen
- [x] 6.8 Erschöpfter Namensbestand
- [ ] 7. Arbeitspaket F – Eigene Teamnamen
- [ ] 7.1 Allgemeine Konfiguration
- [ ] 7.2 Vergabe und Verwaltung
- [ ] 7.3 Darstellung
- [x] 7.4 Vorbereitung auf Voranmeldungen
- [ ] 8. Arbeitspaket G – Einzelspieler- und Team-Turnierserien
- [ ] 8.1 Neue Auswahl der Wertungseinheit
- [x] 8.2 Einzelspielerwertung bei Mannschaftsturnieren
- [x] 8.3 Dedizierte Teamwertung
- [ ] 8.4 Dauerhafte Serienteams
- [ ] 8.5 Übernahme in weitere Turniere
- [x] 8.6 Konfigurierbare Besetzungsregeln
- [ ] 8.7 Öffentliche Teamserienrangliste
- [x] 8.8 Mehrfachzuordnung von Turnieren zu Serien
- [ ] 9. Arbeitspaket H – Zentrales Anmeldesystem
- [ ] 9.1 Gemeinsame Architektur
- [ ] 9.2 Konfiguration pro Veranstaltung
- [ ] 9.3 Anmeldestatus
- [x] 9.4 Teilnehmerlimits und Wartelisten
- [ ] 9.5 E-Mail-Verifikation
- [ ] 9.6 Benachrichtigungen
- [ ] 9.7 Berechtigungen
- [ ] 9.8 Asynchrone Anmeldeverwaltung
- [x] 9.9 Vorbereitung der öffentlichen Anmeldefunktionen
- [ ] 10. Arbeitspaket I – Bedienbarkeit, Performance und Tests
- [x] 10.1 Tatsächliche Bedienbarkeit als zentrales Abnahmekriterium
- [x] 10.2 Verbindlicher vollständiger Mannschaftsturniertest
- [ ] 10.3 Weitere Mannschaftstests
- [ ] 10.4 Kampfnamentests
- [ ] 10.5 Teamserientests
- [ ] 10.6 Anmeldesystemtests
- [ ] 10.7 Asynchrone Bedienung und Performance
- [ ] 10.8 Bildschirmbreiten und Darstellung
- [ ] 10.9 Allgemeine Regressionstests
- [ ] 11. Allgemeine technische Anforderungen
- [x] 12. Abgrenzung gegenüber späteren Entwicklungsstufen
- [ ] 13. GitHub und Veröffentlichung
- [ ] 14. Abschlussbericht

## Prüfprotokoll zum ersten Durchlauf

1.1.3 scheiterte mit 16 markierten Spielern im regulären Frontend an der Formatsperre. Die Auswahl wurde außerdem an den Tandemeditor weitergereicht. Das neue gemeinsame Panel trennt Pool, Mannschaftskader und rundenweise Besetzungen. Die Registrierung sperrt dieselbe Turnierzeile und prüft das Anmeldefenster gegen die tatsächlichen Mannschaftsrunden.

Joomla 6.2.2, PHP 8.5.14, MySQL 8.4.10, synthetische Spieler und Superuser. tests/integration/boards114.py auf lokaler Entwicklungskopie bestanden. Gemeinsamer Editor, 5+3, Veröffentlichung, Gastdetail, Übersicht und automatischer Kalendereintrag geprüft. 16 Spieler in einer Aktion ohne Seitenwechsel. Zufallsvorschau mit 16 unterschiedlichen IDs, ausgeglichene Schlangenverteilung übernommen. Drei Runden zu acht Weißsiegen über das Frontend ohne Neuladen pro Meldung. Sechs Begegnungen zu 2:2, je Mannschaft 3 MP und 6 BP. Archiv und öffentliche Abschlusstabelle kontrolliert. Keine Aussage zu Serienwertung, eingeschränkten Rollen oder Paketinstallation.

GitHub-Meilenstein 16 umfasst #114 und #115 für das Anmeldesystem sowie #132 bis #135 für Mannschaften, Namen, Serien und Abnahme. Offene Abnahme aus 1.1.3 insbesondere #46 und #113 in #132 weiterverfolgen. Die nächste Prüfung muss auch unterschiedliche Ergebnisse und manuelle Zuordnungen abdecken.

## Weitere lokale Prüfungen vor Paketbau

- Testturnier aus der Frontend-Abnahme in zwei getrennten veröffentlichten Serien verknüpft. Browser zeigte 16 Einzelplatzierungen und vier ausdrücklich zugeordnete Serienteams, jeweils 15 Punkte für den geteilten ersten Rang.
- Katalog mit 1.200 Einträgen in der Datenbank und in der Administration. Manuellen Namen fixiert, Zufallsnamen neu ausgelost, Fixierung nach Seitenwechsel geprüft.
- Voranmeldung mit einem Platz und zwei Gruppen. Anmeldung, Warteliste, Rücknahme und automatisches Nachrücken ohne Dokumentwechsel geprüft. Joomla-Testmail auf lokalen SMTP-Empfänger umgeleitet. GET ohne Zustandsänderung, anschließender POST und Zurückweisung einer Wiederholung für Bestätigung und Rücknahme geprüft.
- Offene Risiken sind Berechtigungen bei eingeschränkten Konten, frühere Sicherungen, letzte Plätze bei parallelen Freigaben, Mehrfachzuordnung und höhere Last. Keine Freigabe vor den Installationsprüfungen.

## Stand vor Vereinsabnahme

Ein Haken kennzeichnet bearbeitete Schwerpunkte. Offene Kästchen umfassen auch teilweise umgesetzte Punkte. Maßgeblich sind [Prüfbericht](entwicklung114.md) und [manuelle Abnahme](abnahme-1.1.4.md). Der Paralleltest und beide Installationswege wurden nach dem ersten Durchlauf geprüft.
