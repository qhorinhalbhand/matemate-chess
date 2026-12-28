# 1.1.0 · Datenverwaltung und Vereinsorganisation

## Abschluss der Planung

Der [Stable-Umfang](releases/1.1.0.de.md) löst die folgenden historischen Planstände ab. Keine weitere Funktionsentwicklung für 1.1.0.

## Archiv der Vorabversionen

## 1.1.0-rc.8 · Vereinsmannschaften und Terminplanung

[Meine Mannschaften](mannschaften118.md) ermöglicht die Erfassung eines Saisonspielplans direkt im Frontend. Der [Vereinskalender](kalender118.md) trennt den allgemeinen Kalender von gefilterten Joomla-Menüs und blättert standardmäßig nach zwölf Terminen. Die [Planungshilfe](spielplan118.md) unterstützt Runden über Mitternacht.

[Installation](updates.md) · [Praktische Prüfung](abnahme-118.md) · [Prüfprotokoll](tests-1.1.0-rc.8.md) · [Rechte](rechte110.md). Ausschließlich Vorabversion. Produktiv bleibt 1.0.7.

Die Vereinsorganisation ersetzt in 1.1.0 den erweiterten Ligabetrieb. Verbandsmeldungen, NRW-Ranglisten, Kaderregeln, Nominierungen, Einsatzprüfung und interne Freigaben sind deaktiviert. Code und historische Daten bleiben erhalten. Die Reaktivierung hat keinen verbindlichen Meilenstein. Mannschaftsturniere als eigenes Turnierformat bleiben in der Planung. RC8 schließt die funktionale Entwicklung für 1.1.0 ab. RC9 kommt nur zur Stabilisierung und Abnahme infrage.

## 1.1.0-rc.7 · Bisheriger Stand

[Mitgliederkartei](mitgliederdaten117.md) mit zeitbezogener Spielberechtigung, [Kassenwart und P01–P17](rechte110.md), [Kalenderfilter, Farben und Quellenprüfung](kalender117.md) sowie überarbeitete Turniererstellung. [Abnahme](abnahme-117.md) und [Prüfprotokoll](tests-1.1.0-rc.7.md) gehören zu #94 und #108. Die praktische Freigabe steht aus. Produktiv bleibt 1.0.7.

Ab RC8 keine neuen Funktionen für 1.1.0. RC9 bleibt Korrekturen, Sicherheit, Datenintegrität, Performance, Migration und Abnahme vorbehalten. Vor Stable die Vereinsprüfung einschließlich #104 und #106 abschließen. Die Arbeiten #24, #26 und #28–33 folgen nach Stable, kritische Fehler sofort behandeln.

Für 1.1.1 Rückmeldungen zur Kartei auswerten und Fehler beheben. Für eine spätere Minor-Version zentrale Beitragssätze mit Gültigkeitsintervallen vor Prognosen und aggregierten Jahresübersichten prüfen. Mitgliederentwicklung und Jubiläen benötigen verlässliche Eintritts- und Unterbrechungsdaten. Keine Bankdaten, Buchhaltung, Zahlungsabwicklung oder Mahnungen.

## 1.1.0-rc.6

[Installation, Sicherung und Abnahme](abnahme-116.md) · [Kalender und Wiederholungen](kalender116.md) · [ECO-Suche und eigene Varianten](eco.md) · [Eröffnungspools und Doppelpartien](eroeffnungsplan-rc6.md) · [Beamer](screen106.md). Die Vereinsprüfung läuft unter #94. Produktiv bleibt 1.0.7.

[Roadmap](roadmap.md) · [Offene Abnahmepunkte](restarbeiten.md)

**Ziel** Ein Verein kann Turniere und Serien einschließlich zugehöriger Termine sichern, zwischen Installationen übertragen und für die Durchführung ausdrucken. Die Kalenderansicht bündelt Schachveranstaltungen, ohne ein zweites Turnierverwaltungssystem aufzubauen.

## Verbindliche RC-Reihenfolge

Die [Abnahmekriterien](auftrag-110.md) und [#94](https://github.com/qhorinhalbhand/matemate-chess/issues/94) legen die neue Reihenfolge fest. A bis F dienen der fachlichen Zuordnung. RC1 umfasst A und B mit Berechtigungen und Stammdaten. [RC2](abnahme-112.md) bündelt Vorlagen, Kalender und ICS. RC3 bereitet vereinsintern Mannschaften vor. RC4 umfasst Chess960, Unterlagen, Rücktritt und TRF. RC5 prüft das Gesamtsystem. F und der Inventarabgleich gelten bereits ab RC1. Der Teilnehmerfilter ist mit #39 erledigt.

## Vereinbarte Entwicklungsabschnitte

| Abschnitt | Arbeit | Übergabe |
|---|---|---|
| A | Datenformate, Sicherung und Wiederherstellung | Versioniertes Format, Referenzbestand, Wiederherstellungsprobe |
| B | Spieler-, Turnier- und Serienimport und -export | Identitäten und Beziehungen nachweislich erhalten |
| C | Vereinskalender, Kategorien, Veranstaltungsorte und Berechtigungen | Sichtbarkeit und Quellenzuordnung in allen Ansichten geprüft |
| D | Chess960-Ausgangsstellungen | Bezugsjahr und veröffentlichte Stellungen reproduzierbar |
| E | PDF-, TRF- und ICS-Ausgaben | Fachliche Referenzfälle, Branding und Datenschutz geprüft |
| F | Integrationstests, Migration und abschließende Abnahme | Vollständiger Durchlauf mit allen in A bis E hinzugekommenen Strukturen und Funktionen |

Abschnitte können eigene Branches und Pull Requests haben. Sie gehören zum selben Milestone und erfordern keine eigenen öffentlichen Releases. Bei unverhältnismäßigem Aufwand dürfen Monatsansicht und komplexe Wiederholungsserien erst nach Rücksprache verschoben werden.

**Abnahme in F** Für jede neue Struktur die Behandlung in Sicherung, Wiederherstellung, Import und Export belegen. A und B nach C bis E nachziehen. Ausgeschlossene vertrauliche Felder je Ausgabe begründen. Auf leerem und befülltem Ziel unter beiden Joomla-Reihen Kalenderbezüge, Vorlagen, Stellungen, Sichtbarkeiten und Prognosen einschließlich Herkunft, Zeitstempeln und Ergebnisrevisionen vergleichen. Import und Wiederherstellung dürfen keine neue Prognose, Auslosung oder zweite Wertung erzeugen.

## Datenübernahme, Sicherung und Druck

- Spieler, vollständige Turniere und Turnierserien jeweils separat exportieren und importieren. Komponentendaten einschließlich Einstellungen sichern und wiederherstellen. Die bestehende vollständige Joomla-Sicherung mit Dateien und Datenbank bleibt für den Betrieb wichtig.
- Vor der Formatfestlegung die Abhängigkeiten inventarisieren. Neben Stammdaten auch Anmeldestände, Paarungen, Spieltage, Ergebnisse, K.-o.-Pläne, Preise, Regelprofile, Vorlagen, Serienzuordnungen, Sichtbarkeiten, Wertungsverläufe, Modellparameter, Prognosen, Kalenderdaten und Chess960-Stellungen berücksichtigen. Neue Felder ab ihrer Einführung mitführen. Profilbilder ab 1.3.0 einbeziehen.
- Offenes, versioniertes Austauschformat bevorzugen. Vor dem Import Version, Vollständigkeit, Berechtigung und Bezüge prüfen. Lokale IDs verschiedener Installationen können kollidieren. Regeln für vorhandene Personen, abweichende Verbandskennungen und bereits importierte Turniere vor Umsetzung festlegen. Ein abgelehnter Import darf keine Teilbestände hinterlassen. Historische Abschlüsse nicht erneut werten.
- Abnahme durch Export, Import in eine leere und eine befüllte Testinstallation sowie erneuten Import. Anmeldungen, geteilte Plätze, Preise, Termine, Serienpunkte, Berechtigungen und historische Spielstärken vergleichen. Beschädigte Dateien und unterbrochene Wiederherstellung testen.
- PDF für Teilnehmerlisten, Setzlisten, Paarungen, Ranglisten, Abschlusstabellen und Preisvergaben. Bestehendes Vereinsbranding und erlaubte Namensdarstellung übernehmen. Seitenumbrüche, lange Namen, Umlaute und Chess960-Diagramme prüfen. Öffentliche Druckausgabe und interne Sicherung getrennt behandeln.
- TRF als eigenständigen Turnierexport planen. Vor Umsetzung Formatstand und unterstützte Turnierarten festlegen. Freilose, kampflose Ergebnisse, Rückzüge und Nummerierung an Referenzfällen prüfen. TRF allein bedeutet keine FIDE-Anerkennung.

## Vereinskalender

### Quellen und Darstellung

Eine Veranstaltung kann manuell angelegt oder aus einem Turnier, einer Turnierserie oder vorhandenen Spieltagen dargestellt werden. Das Ursprungsobjekt bleibt für seine Daten maßgeblich. Eine Terminänderung dort muss unmittelbar im Kalender erscheinen. Bestehende [Spieltagsplanung](schedule-rc3.md) und stabile Terminkennungen wiederverwenden. Zusätzliche Kategorien und Orte mit der Quelle verknüpfen, ohne Turniere zu kopieren.

Auch Bezirks- und Verbandsmeisterschaften, Mannschafts- und Jugendmannschaftsspiele, Vereinsfeiern, Mitgliederversammlungen, Training, Vereinsabende und sonstige interne oder externe Veranstaltungen erfassen. Ab 1.3.0 kommen Mannschaften und Ligen als Quellen hinzu. Externe ICS-Quellen später ermöglichen. Weder Ligaentwicklung noch externer Kalenderimport sind Voraussetzung für 1.1.0.

Im Frontend einen eigenen, standardmäßig aktiven und global abschaltbaren Reiter sowie einen Joomla-Menüeintragstyp vorsehen. Standard ist die chronologische Liste laufender und künftiger Termine mit Suche, kombinierbaren Filtern und Links zu zugänglichen Turnierseiten. Ein optionales Archiv erschließt vergangene Termine. Liste und Archiv haben Vorrang. Eine Verschiebung der Monatsansicht erfordert Rücksprache. Alle Ansichten auf schmalen Smartphones prüfen.

### Veranstaltung und Abschnitte

| Erforderlich | Optional |
|---|---|
| Titel, mindestens eine Kategorie, Datum bzw. Terminabschnitte, ganztägig oder mit Uhrzeit, Sichtbarkeit und Veranstaltungsstatus | Beschreibung, Ort, Veranstalter, Treffpunkt und Treffzeit, Anmeldeschluss, Ansprechpartner, Link zur Ausschreibung, zugehöriges MateMate-Turnier |

Der Veranstaltungsstatus ist vorläufig geplant, bestätigt, verschoben oder abgesagt. Davon unabhängig gilt Entwurf, veröffentlicht oder auf ausgewählte Benutzergruppen beschränkt. Absagen und Verschiebungen bei sichtbaren Veranstaltungen klar kennzeichnen. Ein bestätigter Entwurf bleibt intern. Joomla-Rechte für die Terminpflege prüfen und bei Bedarf gezielt ergänzen. Suche, Archiv, Direktlinks und Feeds müssen die Sichtbarkeit der Quelle respektieren.

Je Veranstaltung beliebig viele Abschnitte mit Start- und Enddatum sowie optionaler Startzeit, Endzeit, abweichendem Ort, Bezeichnung und Beschreibung. Ein Tag ist ein einzelner Abschnitt. Zusammenhängende Tage können einen Zeitraum bilden. Für mehrere Wochenenden, Monate oder einzelne Spieltage getrennte Abschnitte verwenden. Nach laufendem oder nächstem Abschnitt sortieren. Pausen bleiben im Kalender frei.

**Abnahmebeispiel** Ein Turnier findet am 5.–6. und 19.–20. Juni statt. Am 10. Juni ist es für den 19. Juni angekündigt. Die Tage vom 7. bis 18. Juni sind unbelegt. Die Verschiebung des zweiten Abschnitts lässt den ersten unverändert.

### Kategorien und Menüeinträge

| Voreingerichtete Gruppe | Kategorien |
|---|---|
| Organisationsebene | Verein, Bezirk, Verband, Bund, International |
| Veranstaltungsart | Turnier, Mannschaftsspiel, Training, Vereinsabend, Vereinsfeier, Versammlung, Sonstiges |
| Mannschaften | 1. Mannschaft, 1. U20-Jugendmannschaft, 1. U16-Jugendmannschaft |

Administratoren können Kategorien anlegen, umbenennen, sortieren, deaktivieren und löschen. Beim Löschen bestehende Zuordnungen vorher ersetzen oder das Löschen verhindern, wenn sonst eine Pflichtzuordnung entfällt. Eigene Kategoriegruppen ergänzen, soweit der Aufwand vertretbar ist. Mehrfachzuordnung und kombinierte Filter auch für verknüpfte und später importierte Ereignisse ermöglichen. Die Verknüpfung mehrerer Werte innerhalb einer Gruppe vor Umsetzung festlegen.

Ein allgemeiner Menüeintragstyp genügt. Je Menüeintrag Gruppen, Kategorien, Quellen, Einbezug vergangener Termine, Startansicht sowie sichtbare und veränderbare Besucherfilter festlegen. Damit lassen sich etwa alle Vereinstermine, Jugendtermine, Bezirksveranstaltungen, Verbandsturniere oder getrennte Mannschaftsansichten anbieten. Keine automatische Menüanlage. Ein Bezirkskampf der ersten Mannschaft muss über die Kombination Bezirk + Mannschaftsspiel + 1. Mannschaft auffindbar sein. Filter ersetzen keine Zugriffskontrolle.

### Veranstaltungsorte und Wiederholungen

Einen globalen Heimspielort, weitere eigene Orte und häufige Auswärtsspielorte pflegen. Bei „Heim“ die hinterlegte Adresse vorbelegen und im Frontend anzeigen. Alternativ gespeicherten Ort auswählen oder eine Adresse individuell eingeben. Raum oder Spiellokal und Kartenlink sind optional. Orte später für Mannschafts- und Ligatermine wiederverwenden.

Bei einer vereinbarten Verschiebung komplexer Serien genügt zunächst eine einfache Wiederholung oder bequemes Duplizieren. Perspektivisch wöchentliche Vereinsabende, monatliche Jugendturniere und PSV-Triathlons, regelmäßiges Mannschaftstraining sowie jährliche Veranstaltungen unterstützen. Einzelvorkommen verschieben, bearbeiten oder absagen, ohne die restliche Folge zu verändern. Wiederkehrende Kalendertermine von sportlich gewerteten Turnierserien unterscheiden.

### ICS und Berechtigungen

- Vorhandenen Kalenderexport für Einzeltermine, alle öffentlichen Termine und gefilterte Mengen erweitern. Öffentliche Gesamtkalender und gefilterte Abonnements etwa für Jugend oder Mannschaft bereitstellen.
- Stabile Kennungen bei Änderungen behalten. Verschiebungen, Absagen, getrennte Abschnitte, ganztägige Termine, Zeitzonen und beide Zeitumstellungen berücksichtigen. Verhalten bei nachträglich entzogener Veröffentlichung prüfen. Keine vertraulichen Angaben in öffentlichen Feeds.
- In Outlook, Google Kalender, Apple Kalender und Thunderbird Dateiimport und Abonnement getrennt prüfen. Aktualisierung, Absage und erneuten Import mit unveränderter Kennung erproben. Unterschiede einzelner Programme dokumentieren.
- Kalender, Kategorien, Zuordnungen und Orte in Sicherung und Datenaustausch aufnehmen. Nach einer Wiederherstellung auf fehlende Links, doppelte Termine und ungewollte Veröffentlichung prüfen.

## Jugend- und Erwachsenenfilter · vorgezogen auf 1.0.4 (#39)

Für A, B und F bleiben Sicherung und Wiederherstellung sowie der verlustfreie Import und Export von age_year, age_group und der globalen Vorgabe zu testen. Vererbung und ausdrücklich deaktivierte Gruppierung unterscheiden. Die folgenden Regeln dienen der Regression.

Für die Übernahme aus dem Spielerbestand global „Keine Gruppierung“, U18, U20 oder eine eigene Altersgrenze wählen. Pro Turnier abweichend einstellbar. Nach Möglichkeit zusätzlich U8, U10, U12, U14 und U16 als Filter anbieten. Bestehende Suche, Auswahl und berechtigte Geburtsjahranzeige erhalten.

Nach der vorgegebenen jahrgangsbezogenen DSJ-Regel zählt ein bekanntes Geburtsjahr ab **Bezugsjahr minus Altersgrenze** einschließlich des Grenzjahrgangs. Das Turnier bestimmt das Bezugsjahr, bei saisonübergreifenden Wettbewerben ist es überschreibbar. Der Geburtstag am jeweiligen Spieltag spielt keine Rolle.

| Bezugsjahr | U18 | U20 |
|---|---|---|
| 2026 | 2008 und jünger | 2006 und jünger |
| 2027 | 2009 und jünger | 2007 und jünger |

Ältere Personen oberhalb der jeweiligen Grenze anzeigen, fehlendes Geburtsjahr separat als unbekannt behandeln. Die Gruppierung filtert nur die Ansicht. Sie ändert weder Teilnahmeberechtigung noch Preisregeln oder öffentliche Sichtbarkeit.

## Chess960

- Wahl zwischen einer zufälligen regelkonformen Stellung für das gesamte Turnier, einer neuen Zufallsauswahl je Runde und manueller Auswahl aus allen 960 Stellungen. In der jeweiligen Rundenübersicht offizielle Stellungsnummer und Schachdiagramm anzeigen.
- Zuordnung dauerhaft speichern. Nach Veröffentlichung dürfen Aktualisierung, erneutes Öffnen, andere Besucher oder Wiederherstellung keine erneute Auslosung auslösen. Eigenständige Wettbewerbe und Chess960-Turniere in Serien wie dem PSV-Triathlon unterstützen.
- Nummer und Stellung im Turnierexport, beim Import, bei der Wiederherstellung und in geeigneten PDFs erhalten. Vor Umsetzung Nummerierung und Diagrammorientierung anhand verlässlicher Referenzen prüfen. Alle 960 Nummern auf Eindeutigkeit und korrekte Figurenverteilung testen. Lizenzen für Figuren, SVGs und Bibliotheken dokumentieren.

## 1.1.0-rc.5 · Vereinsabnahme

[Installation, Update und offene Prüfungen](abnahme-115.md) · [Chess960](chess960-114.md) · [Beamer](screen106.md) · [Spieler anmelden](registration115.md) · [Rechte](rechte110.md) · [Datensicherung](datenverwaltung-110.md)

Die Gesamtrangliste bleibt nach der Meldung unabhängig von späteren DWZ-Änderungen. Vor Freigabe einer Saison die tatsächliche Besetzung, Stellvertretung und zeitliche Überschneidungen getrennt prüfen. Neu angemeldete Gäste erhalten keine automatische Vereinsmitgliedschaft.
