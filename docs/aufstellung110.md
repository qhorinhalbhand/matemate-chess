# Vereinsranglisten und Aufstellungshilfe in MateMate Chess 1.1.0

## Saison vorbereiten

**Vereinsmannschaften** im Backend und **Meine Mannschaften** im Frontend verwenden dieselben Saisondaten. Termine lassen sich schon vor der Spielerzuordnung erfassen. Die Aufstellung ist eine Planungshilfe des Vereins. Spielberechtigung, Meldefristen und Festspielregeln sind beim zuständigen Verband zu prüfen.

1. Saison und Mannschaft anlegen. Bei einem Jugendauftrag eine Altersklasse von U8 bis U20 wählen. Die passende Standardkategorie kann die Altersklasse vorgeben. Die sportliche Altersklasse und die Rechte für den Jugendbereich werden getrennt geführt.
2. Unter **Bearbeiten** die Brettanzahl und die Ranggruppe festlegen. Bei leerem Gruppenfeld gilt Open oder die gewählte U-Klasse. Für weitere Gruppen eine eigene Bezeichnung verwenden. Die Teamreihenfolge innerhalb der Gruppe bestimmt die Rangblöcke. Eine kleinere Zahl steht weiter vorn. Neue Mannschaften ohne Positionsangabe werden hinten angefügt. Abstände wie 10, 20 und 30 erleichtern späteres Einfügen.
3. Vor dem Nummerieren möglichst alle Teams der Gruppe anlegen. Gilt eine Rangfolge für mehrere Mannschaften, muss die Spielleitung die Reihenfolge abstimmen. Doppelbelegungen und Änderungen, die andere Nummern oder bestehende Aufstellungen ungültig machen, werden zurückgewiesen. Dann erst die betreffenden Aufstellungen und Nummern korrigieren.
4. Eine Person darf in mehreren Gruppen spielen. Innerhalb derselben Saison und Gruppe wird sie nur einer Mannschaft zugeordnet. Ein U20-Spieler kann beispielsweise in Open Rang 8 und in U20 Rang 1 haben.

## Spieler auswählen

Unter **Spieler** steht die Rangliste der einsehbaren Mannschaften dieser Gruppe. Darunter erscheint die nach DWZ sortierte Auswahl. Je nach Berechtigung stehen Mitgliedschaft, Spielberechtigung, Altersklasse, Geschlecht, Name, Rolle und Zuordnungsfilter zur Verfügung. Die Altersklasse verwendet das Bezugsjahr der Saison. U16 umfasst auch jüngere Spieler. Bei einer Altersvorgabe startet die Liste mit dem passenden Filter, sofern der Jahrgang zugänglich ist.

Mit Leserecht auf Mitgliedschaften ist **Aktuelle Mitglieder** voreingestellt. Für Gäste und ehemalige Mitglieder den Filter wechseln. Ohne dieses Recht entfällt der Mitgliedschaftsfilter. Die Mitgliedschaft und die offizielle Spielberechtigung sind voneinander unabhängig. **Nur ausgewählte Spieler** erleichtert die Kontrolle auch bei zuvor ausgeblendeten Zeilen. Suchtext gegebenenfalls löschen. Erst **Speichern** übernimmt die Auswahl.

Die Rolle und die Rangnummer werden mit dem Häkchen bearbeitbar. **Nach DWZ nummerieren** berechnet einen Vorschlag für die gesamte aktuelle Auswahl einschließlich gefilterter Zeilen. Mit den Pfeiltasten die gewählten Spieler verschieben oder Rangnummern direkt eintragen. Das Verschieben nummeriert die Auswahl neu. Eine spätere DWZ-Änderung verschiebt eine gespeicherte Rangposition nicht.

| Teamreihenfolge | Bretter | Reguläre Nummern | Weitere Spieler |
|---|---:|---|---|
| 10 | 8 | 1–8 | ab 1001 |
| 20 | 6 | 9–14 | ab 2001 |
| 30 | 4 | 15–18 | ab 19 |

Das letzte oder einzige Team wird fortlaufend nummeriert. Die Nummer 1001 folgt sportlich hinter dem ersten Team und vor dem zweiten. Die Rangnummer bleibt von der Brettnummer am Spieltag unabhängig.

## Einen Spieltag besetzen

- Unter **Verfügbarkeit** für jeden Termin die persönlichen Meldungen speichern. Danach im selben Bereich über **Besetzt** die Aufstellung zusammenstellen. Die persönliche Meldung bleibt beim Entfernen erhalten.
- Wer die nötigen Rechte für nachgeordnete Mannschaften besitzt, kann deren Spieler innerhalb der Gruppe als Ersatz einsetzen. Bei fehlenden Rechten an bereits besetzten Ersatzspielern die Spielleitung ansprechen.
- Die Vorschau zeigt gewählte Spieler in Rangfolge. Ausgelassene Ränge sind zulässig. Freie Bretter stehen am Ende. Ohne gepflegte Rangliste lassen sich Spieler über die Pfeiltasten nach oben verschieben.
- Eine unvollständige Aufstellung kann gespeichert werden. Die vorige Aufstellung lässt sich übernehmen. Verhinderte Spieler vor dem Speichern kontrollieren. Warnungen zu anderen Einsätzen berücksichtigen nur zugängliche Mannschaften und Termine mit bekannter Startzeit und Dauer. Direkt aneinander anschließende Termine gelten als überschneidungsfrei.
- Bei Verschiebung oder Absage werden Verfügbarkeit und Aufstellung in der Historie bewahrt und am Termin zurückgesetzt. Die Aufstellung bei einem neuen Termin erneut bestätigen.

## Rechte und Datenschutz

[Rechtematrix](rechte110.md) und Joomla-Berechtigungen gelten auch für direkte Formularaufrufe. O03 begrenzt die einsehbaren Mannschaften. O04 steuert die Kaderpflege, O10 die Verfügbarkeit. Die Aufstellung erfordert beide Rechte. Für die Kalenderfreigabe und Änderungen bereits freigegebener Aufstellungen ist zusätzlich O34 erforderlich. Mitgliedschaft und Spielberechtigung werden mit P01 und P05 je Person geprüft. B04 steuert Jahrgänge und Altersfilter, B20 die Auswahl inaktiver Spieler.

Die Aufstellung ist im Kalender zunächst verborgen. Sie lässt sich nur für die Mannschaft, ab Spielbeginn, ab einer festgelegten Ortszeit oder sofort freigeben. Die Sichtbarkeit des Termins selbst begrenzt jede dieser Freigaben. **Nur Mannschaft** setzt H02 und eine eindeutige Kontoverknüpfung zu einem Spieler der Mannschaft voraus. Kalenderdetails zeigen Namen nur entsprechend den aktuellen Profileinstellungen. Bei unklarem Erwachsenenstatus, Minderjährigen, inaktiven oder verborgenen Profilen erscheint ein Strich. Die Namen der Aufstellung gelangen nicht in ICS-Dateien. Verfügbarkeiten, Warnungen und interne Mannschaftsnotizen bleiben intern.
