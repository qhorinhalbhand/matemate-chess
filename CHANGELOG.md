# MateMate Chess

## 1.1.4 · Vorabversion

- Frontend-Aufnahme für Mannschaftsturniere repariert. Gemeinsamer Editor, Spielerpool, manuelle und automatische Kader.
- Themenkatalog, turniergebundene Kampfnamen, eigene Teamnamen und separate Teamserien.
- Interne Voranmeldung mit Kapazität, Warteliste, Joomla-Mail und Testumleitung. [Prüfbericht](docs/entwicklung114.md).

## 1.1.3 · abgebrochene Vereinsabnahme

- [Veröffentlichter Zwischenstand](docs/releases/1.1.3.md). Die Aufnahme über die reguläre Frontend-Turnierleitung scheiterte bei Mannschaftsturnieren.

## 1.1.2 Pre-Release · nur Testbetrieb

- Spielereditor ohne Dublettenparameter repariert, optionale Eingaben geprüft und Sichtbarkeitsschalter getrennt angeordnet (#121).
- Gruppen mit Vorschau, eigener Rundenzählung, Stichkampf und Übergang in Finalgruppen oder K.-o. (#45).
- K.-o.-Entscheidungen, Baumdarstellung und Schutz von Folgeergebnissen erweitert (#47, Teilbereich #52).
- [Testplan und Einschränkungen](docs/abnahme-1.1.2.md). Stable bleibt 1.1.0.

## 1.1.1 Pre-Release · nur Testbetrieb

- [Versionshinweise](docs/releases/1.1.1.md) · [Testcheckliste](docs/abnahme-111.md)
- Kalenderprojektion für veröffentlichte Turniere mit Spieltagen, Serienvorgaben, Vorlagen und Opt-out. Kalenderhinweise und Absagen berücksichtigen, verknüpfte Redaktion bei Löschung als archivierten Entwurf erhalten.
- Öffentliche Verzeichnis- und Ranglistenfreigabe getrennt steuern. Profilzugriff, Mehrfachbearbeitung und veraltete Änderungen prüfen.
- Numerische Testversionen 1.1.1–1.1.7 nur im RC-Feed. Neuinstallation und Direktupdate von 1.1.0 sind die Testpfade.

## 1.1.0 Stable

- [Alle Neuerungen seit 1.0.7](docs/releases/1.1.0.de.md) · [English](docs/releases/1.1.0.md)
- Saisonranglisten, getrennte Verfügbarkeit und Aufstellung, Ersatzspieler, Konflikthinweise, Jugendtitel und geschützte Kalenderdetails.
- Gegnerstammdaten und zentrale Orte, wiederverwendbare Farbauswahl und Dauer aus der Bedenkzeit.
- Einfache Spielberechtigung, dynamische Mitgliedschaftszeiträume und eindeutige Filteranzeige. Geschützte Historie beim Löschen und Zusammenführen.
- Gemeinsames SQL-Update, Vergleich mit Neuinstallation, Joomla- und Browserregressionen. Keine Reaktivierung des Ligabetriebs.

## 1.1.0-rc.8 · Vereinsmannschaften und Terminplanung

[Meine Mannschaften](docs/mannschaften118.md) ermöglicht die Erfassung eines Saisonspielplans direkt im Frontend. Der [Vereinskalender](docs/kalender118.md) trennt den allgemeinen Kalender von gefilterten Joomla-Menüs und blättert standardmäßig nach zwölf Terminen. Die [Planungshilfe](docs/spielplan118.md) unterstützt Runden über Mitternacht.

[Installation](docs/updates.md) · [Praktische Prüfung](docs/abnahme-118.md) · [Prüfprotokoll](docs/tests-1.1.0-rc.8.md) · [Rechte](docs/rechte110.md). Ausschließlich Vorabversion. Produktiv bleibt 1.0.7.

Erweiterte Verbands- und Ligafunktionen sind zurückgestellt. Frühere Versionsbeschreibungen geben den damaligen Stand wieder. Die Daten bleiben gespeichert. Keine neue Tabelle erforderlich. Das Rechteprofil umfasst sieben weitere Kennungen O29 bis O35.

## 1.1.0-rc.7 · Bisheriger Stand

[Mitgliederkartei](docs/mitgliederdaten117.md) mit zeitbezogener Spielberechtigung, [Kassenwart und P01–P17](docs/rechte110.md), [Kalenderfilter, Farben und Quellenprüfung](docs/kalender117.md) sowie überarbeitete Turniererstellung. [Abnahme](docs/abnahme-117.md) und [Prüfprotokoll](docs/tests-1.1.0-rc.7.md) gehören zu #94 und #108. Die praktische Freigabe steht aus. Produktiv bleibt 1.0.7.

Zwei zusätzliche Tabellen für Akten und Änderungsnachweise. Das Kalender-JSON speichert Farben, individuelle Titel und interne Ablage. Das Turnierformular trennt allgemeine Felder von modusabhängigen Angaben. Leere Filter liefern unter PHP 8.5 keine Nullschlüssel mehr. Der Paketbau hat keine künstliche 2-MiB-Grenze. Eine Reparatur prüft den hinterlegten Paketinhalt.

## [1.1.0-rc.6](docs/releases/1.1.0-rc.6.md) · Release Candidate

- Kalenderliste nach Monaten, Montag als erste Spalte, dynamische Tagesansicht, Filter, Datumsformate, Farben und Kurztitel. Kompakte Wiederholungen und Ende am Folgetag einschließlich 00:00.
- Lokaler ECO-Katalog, Halbzugvorschau, Auswahl nach Bereichen oder Vereinsliste, feste oder wechselnde Vorgaben und Wiederholungsschutz.
- Freigegebene Stellungen für Serie, Turnier, Beamer und Unterlagen. Schutz unveröffentlichter Vorgaben beim Historientransfer.
- Bestehendes Planfeld auf LONGTEXT erweitert. Keine Neuberechnung sportlicher Ergebnisse.

## [1.1.0-rc.5](docs/releases/1.1.0-rc.5.md) · Release Candidate

- Automatische oder manuelle Freigabe der Chess960-Stellung, Wiederholungsschutz, Beamer mit Paarungen und Diagramm, lokale SVG-Figuren und kontrastreiche Bedienung.
- Gemeinsame [Anmeldung](docs/registration115.md) mit lokaler DSB- und FIDE-Suche, Gastprofilen und getrennten Rechten D13 und D14.
- Schnellere erste Schweizer Runde und zusätzliche Browser-, Wiederherstellungs- und Upgradeprüfungen. Keine neuen Tabellen. Stable bleibt 1.0.7.
- [Update und Abnahme](docs/abnahme-115.md) · [Prüfprotokoll](docs/tests-1.1.0-rc.5.md) · [Messwerte](docs/performance-115.md)

## [1.1.0-rc.4](docs/releases/1.1.0-rc.4.md) · Teststand

- Separate Turniererstellung, korrigierte Sprachressourcen und rollenabhängige Rechteverwaltung.
- [Mannschaften](docs/mannschaften-113.md) mit Saisonplanung, geschützten Plätzen, Verfügbarkeiten und befristeten Aufträgen.
- [Chess960](docs/chess960-114.md), protokollierter Rücktritt, PDF über Browserdruck und TRF16 für geeignete Einzelturniere.
- [Anleitung und Grenzen](docs/praxis-114.md) · [Testprotokoll](docs/tests-1.1.0-rc.4.md) · [Abnahme](docs/abnahme-114.md). Stable bleibt 1.0.7.

## [1.1.0-rc.3](docs/releases/1.1.0-rc.3.md) · Teststand

- Mannschaften, Saisons, interne Freigaben, Verfügbarkeit, Ersatz, Nominierung, Einsatzprüfung und Spieltagskalender.
- Mannschaftsaufträge O01–O28 mit Vorlagenvererbung und Prüfung der aktuellen Joomla-Gruppen.
- Überarbeitete Kalender- und Turnierformulare, lokale Sicherung der Organisationsdaten und [Prüfnachweise](docs/tests-1.1.0-rc.3.md).

## [1.1.0-rc.2](docs/releases/1.1.0-rc.2.md) · Teststand

- Grafische Rechte und Einstellungen, Datenreiter, Sicherungszeitplan und lokale Zuordnungsprüfung.
- Eröffnungsdiagramme, Ortsstatus, Wertungs- und Turniervorlagen.
- Vereinskalender mit Modul, Filtern und iCalendar. [Prüfprotokoll](docs/tests-1.1.0-rc.2.md).

## [1.1.0-rc.1](docs/releases/1.1.0-rc.1.md) · Teststand

- Stammdaten und Datenverwaltung getrennt, Gruppenprofile und aufgabenbezogene Objektfreigaben ergänzt.
- Mitgliedschaft und Aktivität getrennt, Katalogänderungen mit Vorschau und Historie, Dublettenvergleich.
- Bestehende Datensätze erhalten UUIDs. Lokale Sicherungen, additive Spielerübernahme und historische Archivdokumente eingeführt.
- Upgrade-Basis 1.0.7, Playwright 1.66.0 und zusätzliche Tests für konkurrierende Schreibvorgänge.

## [1.0.7 Stable](docs/releases/1.0.7.md) · 20.12.2026

- Adaptive Beamerseiten, Textgröße, Dichte, nummerierte Teilnehmerlisten, aktive Personen, Brettbedarf und Freilose.
- Namenskorrekturen sowie bestätigter Formatwechsel vor Spielbeginn mit erneuter Setzung und Schutz bestehender Planungen.
- Chess960-Schätzung bei manueller Anlage und einmalige konservative Bestandsmigration.
- Veranstaltungsortverzeichnis mit unabhängigen öffentlichen Adresskopien je Serie und Turnier.

## [1.0.6 Stable](docs/releases/1.0.6.md) · 20.12.2026

- Enthält die Rundenverwaltung, Punktebuchungen, Schweizer Brettvergabe, Setzwertungen und Saalanzeige aus dem RC.
- Neue Tandem- und Chess960-Wertungen mit Startwert 1200 oder konfigurierbarer Katalogschätzung. Bestehende Profile bleiben erhalten.
- Planungsvorschläge, Rundendauer und kompakte Preisverwaltung. Beamer mit Vorschau, Farben, Logos und Siegerehrung.
- Dauerhaft ausschließlich MySQL mit InnoDB. CI prüft die Migration von 1.0.5 und 1.0.6-rc.1 getrennt.

## 1.0.6-rc.1 · 19.12.2026 · Vorabversion

- Auslosungen privat prüfen, veröffentlichen, starten, bestätigen und bei Bedarf wieder öffnen. Unbegonnene Auslosungen kontrolliert zurücknehmen. Nachmeldungen und Korrekturen der Besetzung auch bei später bemerkten Fehlern ermöglichen.
- Einzelne Punktbuchungen nach Bestätigung entfernen. Übrige Buchungen und spätere Partien erhalten.
- Schweizer Begegnungen vor dem Speichern anordnen. Punkte zum Auslosungszeitpunkt ablegen und in den Ansichten zeigen.
- Geschützte Live-Ansicht für Turniersaal, getrennte Steuerung, Seitenwechsel und Vollbild.
- Setzwertung und Quelle je Anmeldung speichern. Automatische Ersatzwerte, manuelle Schätzungen und strenge Vorgaben trennen.
- [Grenzen und Testbericht](docs/tests-1.0.6-rc.1.md). Keine Stable-Freigabe.

## 1.0.5 · 18.12.2026

- Die Filter in der Turnierleitung erscheinen unter der Überschrift und nutzen die Breite ihrer Spalte. Eine breite Spielertabelle drückt die Filter im Backend nicht mehr über den Rand.
- Joomla lädt picker.css mit der Komponentenversion. Neue Browserprüfungen messen die Filterpositionen und Feldbreiten in fünf Ansichten. [Prüfprotokoll](docs/tests-1.0.5.md)

## 1.0.4 · 18.12.2026

- #39 aus 1.1.0 vorgezogen. Gemeinsame Teilnehmerauswahl im Backend und im Spielleiter-Frontend mit Checkboxen, Trefferzahlen und einer Liste der verdeckten Auswahlen.
- Kombinierte Live-Filter, Sortierung und tolerante Namenssuche in Teilnehmerauswahl, Spielerverwaltung, Verzeichnis und Ranglisten. Öffentliche Ansichten beachten die Profilfreigaben auch bei gefilterten Abfragen.
- Einheitliche Jahrgangsgrenzen für Jugend und Senioren einschließlich Altersprüfungen bei Preisen. Optionales Saisonjahr und Gruppierung pro Turnier. Bestehende Jahrgangsgrenzen und vergebene Preise bleiben erhalten.
- Unvollständig übertragene Auswahlen werden abgewiesen. [Prüfprotokoll](docs/tests-1.0.4.md)

## 1.0.3 · 17.12.2026

PHP 8.5.0 als Mindeststand, Prüfung von InnoDB und nativem Joomla 6.2.2 oder neuer innerhalb 6.x. Aktualisierte Abfrage- und CSS-APIs sowie Behandlung offener Ergebnisse unter PHP 8.5. Getrennte Datenbankprüfungen mit Neuinstallation und Update. [Umstieg](docs/platform.md).

## 1.0.2 · 17.12.2026

- [#79](https://github.com/qhorinhalbhand/matemate-chess/issues/79) behebt SQL-Fehler 1064 im Spielerprofil auf MySQL 8 durch Maskierung des Spaltennamens system. Keine Änderung an Wertungslogik, Schema oder Spielerdaten.
- Ab dieser Version ausschließlich Joomla 6 ab 6.2.2. Dauerhafte Integrationstests für Profile auf MySQL und MariaDB. [Prüfprotokoll](docs/tests-1.0.2.md)

## 1.0.1 · 17.12.2026

- Vergleichbare Profile mit zwei Verlaufslinien, sortierbares Verzeichnis und Ranglistenfilter. Gleichstände richten sich nach den sichtbaren Punkten.
- Vereinsübernahme mit Vorschau, Konfliktprüfung und Schutz interner Wertungen.
- Turnierleitung und Schiedsrichter mit getrennter Kontaktfreigabe. Verpflichtende Startzeit bei Neuanlage, Voranmeldung und Tageswechsel im Planer. Punktkorrektur in halben Schritten und freie Dezimaleingabe.
- Prognosen bereits bei der Auslosung, auch ohne Wertung. Gesonderte Notfalllöschung mit Protokoll und Erhalt der Wertungshistorien.
- Zweisprachiger lokaler Entwicklungsplan. [Änderungen und Grenzen](docs/releases/1.0.1.md)

## 1.0.0 · 15.12.2026

Erste stabile Version von MateMate Chess. Sie übernimmt das Turnierverhalten und Datenbankschema von RC4. Die Versionsanzeige im Backend nennt jetzt Stable und die geplante Pflege der Reihe 1.0.x. [Updatehinweise](docs/updates.md) und [Freigabe](docs/releases/1.0.0.md).

## 1.0.0-rc.4 · Prüfstand

- Partnerrotation, Monster Classic, Balanced, Swiss und Whist mit Freilospunkten, Rundenprotokoll und individuellen Feinwertungen.
- Freier Vereinsmodus als Standard. Begrenztes Berger-Profil mit bestätigten Regeln und protokollierten Korrekturen.
- K.-o.-Ranggruppen, Duellphasen, Teamduelle, Qualifikationsentscheidungen, Spieltermine, Statistik nach Partie und Vorlagen.
- Update stoppt bei inkompatiblen DYP-Daten sowie vor RC3 angelegten K.-o.-Beständen. [Tests und Grenzen](docs/tests-rc4.md).

## 1.0.0-rc.3 · 15.12.2026 · Vorabversion

- K.-o. mit wechselnden Farben, mehreren Hauptpartien, Stufen, Armageddon, Platzierungsspielen und geschützter Ergebniskorrektur. Rang nach Ausscheidungsrunde, aufklappbare Platzbereiche und zweisprachige Rundennamen.
- Schweizer oder Rundenturnier-Qualifikation, feste Tandemteams, getrennte Trostturniere und Double Elimination im Einzel.
- Tabellenkriterien mit Prioritäten, Serienreihenfolge und geteilten Preisen. Standard bleibt Punkte, Buchholz, Sonneborn-Berger.
- Grafischer Spielplan, Terminassistent, Verschiebungen und öffentlicher iCalendar-Download.
- Update von RC2 mit Erhalt der unterstützten Daten. **Keine Übernahme bestehender K.-o.-Turniere.** Der Installer bricht in diesem Fall vor Datenänderungen ab.

## 1.0.0-rc.2 · 13.12.2026 · zur Prüfung

- Namensschutz in Verzeichnis, Ranglisten, Serien, Paarungen, Ergebnissen und Spielerhistorien. Eingeschränkte Profile sind öffentlich nicht direkt abrufbar.
- Eingeklappte Runden in der Turnierleitung, einheitliche Profiloptionen, gefilterte Paarungskorrekturen und responsive Überschrift.
- Öffentliche Kommentare und eigener Joomla-Menütyp für laufende Serien.
- Eröffnungsverwaltung und Vorgabeturnier mit Schweizer Paarung, optionalen Doppelpartien und gespeicherten Rundenvorgaben.
- K.-o.-Baum mit Setzliste, Losentscheid bei Gleichstand, Freilosen, optional manueller oder zufälliger Setzung und Neusetzung.
- Zeitfenster unabhängig von der Teilnehmerzahl planen und offene Termine beim Start ausdrücklich bestätigen.
- Additives Update von RC1. Bereits ausgeloste RC1-K.-o.-Turniere behalten ihre bisherige Logik.

## 1.0.0-rc.1 · 12.12.2026 · zur Prüfung

- Eigene Joomla-Komponente und konsolidiertes Installationsschema. Keine Beta-Migration. Historische K-Faktor-Berechnung entfernt.
- Spieltage für alle Bedenkzeiten, individuelle Rundenzeiten, zusätzliche Vorschläge und freie Eingabe.
- Optionaler Verzicht auf U- und Ü-Preise. Abgeschlossene Turniere verlassen die öffentliche Turnierleitung.
- FIDE-Verbandsfilter, Verein, Geburtsdatum und Sammelaktualisierung verknüpfter Profile.
- Joomla-Updatekanäle, Schutz laufender Turniere und reproduzierbare Release-Pakete.

# Changelog

## 1.0.0-beta19 · 10. Dezember 2026

- Schmalere Turnieranlage, 00:00 als Startzeit, Filter für Art und Status sowie getrennte Ansichten für laufende, geplante und abgeschlossene Turniere und Serien.
- Disziplinbezogene Teilnehmerauswahl, sortierte Setzlisten und passende Wertungspreise. Chess960-Wertungsverlauf in der Spieleransicht.
- Vollständige Spielpläne für neue Rundenturniere mit manuellen oder zufälligen Startnummern, festen Teilnehmerfeldern und Spieltagen für längere Bedenkzeiten.
- Getrenntes Ersetzen und Löschen der Verbandskataloge, Spielerübernahme und Wertungsabgleich anhand von Verbandskennungen. Fehler beim Import werden nach Verarbeitungsschritt gemeldet.
- Das Dashboard zeigt die aktuelle Version und geplante Releases. Installation, Upgrade und Einschränkungen sind im [Testbericht](docs/testbericht-beta19.md) dokumentiert.


## 1.0.0-beta18 – MateMate Chess

Gemeinsame Ausgabe der geplanten Betas 17 und 18 auf Basis von 16.3.

- Neue sichtbare Produktidentität mit vier Originalgrafiken, kompakter Administration, frei abschaltbarem öffentlichem Hinweis und optionalem Veranstalterlogo aus der Medienverwaltung.
- DSB- und FIDE-Kataloge mit administrativem Download und Upload, transaktionalem Austausch, Suche, bestätigter ID-Verknüpfung und optionaler Wertübernahme.
- Optionale einmalige Chess960-Startwertschätzung. Glicko-2 und OpenSkill bleiben unverändert.
- Lokale Startuhrzeit, Bedenkzeitvorschläge je Disziplin und freie mehrstufige Zeitkontrolle. Öffentliche Kategorien mit optionalen Geld- und Sachpreisen.
- Reguläres Update unter com_tandem. Die technische Umbenennung und Bereinigung sind für [RC1](docs/rc1-anforderungen.md) vorgemerkt.

## 1.0.0-beta16.3

- OpenSkill Bradley-Terry Full für Tandem mit festen und wechselnden Partnern, Glicko-2 für Chess960 mit einer Periode je Turnier.
- Getrennte Setzwerte für Klassik, Blitz, Rapid und Chess960. Manuelle Wertungskorrekturen und gezieltes Zurücksetzen der Unsicherheit.
- Gespeicherte Eingangsstände, Reservierungen und Versionsprüfung je Spieler und System. Transaktionaler Abschluss mit Modellverlauf und Tandemprognosen.
- Getrennte öffentliche Ranglisten, vorläufige Wertungen, Unsicherheiten und historische Verfahren. Bestehende K-Faktor-Turniere bleiben erhalten.
- Additive Migration ohne Neuberechnung. Siehe [Betrieb](docs/wertungen-16.3.md), [Mathematik](docs/wertungsmodelle.md) und [Testbericht](docs/testbericht-16.3.md).

## 1.0.0-beta16.2

- Neue Turniere starten mit den Preisprioritäten 14, 13 und 12.
- Öffentliche Reiter für aktuelle und archivierte Serien, Verweise auf laufende und geplante Turniere und Statistiken je Serie. Im Backend können Organisatoren Serien archivieren und wieder aktivieren.

## 1.0.0-beta16.1

- Die öffentliche Serienwertung zeigt Vor- und Nachnamen auch bei Turnieren mit Kampfnamen. Bereits angelegte Serien übernehmen die Änderung beim Aufrufen.

## 1.0.0-beta16 — 09.12.2026

- Konfigurierbare Turnierserien mit Platzierungspunkten, Teilnahmebonus, Streichresultaten und öffentlichen Gesamtwertungen über einen nativen Joomla-Menütyp.
- Serienverwaltung mit serverseitiger Organizer-ACL und POST-Token. Zwei additive InnoDB-Tabellen für Serien und Zuordnungen.
- Der Installer akzeptiert Joomla ab 5.4.7 und PHP ab 8.3.

## 1.0.0-beta15.2 — 08.12.2026

- Fix: Joomla-Datenbankobjekt bei der Gruppeneinrichtung als Variable per Referenz übergeben. Regressionstest mit Referenzparameter und Rollback-/Wiederholungstest. Keine Schemaänderung.

## 1.0.0-beta15.1 — 08.12.2026

- Versionsanzeige und aufklappbarer Entwicklungsplan.
- Rollenbasierte Turnierverwaltung, sichere Superuser-Gruppeneinrichtung, geschützte Frontend-Verwaltung und eigener Menüeintrag.
- Disziplinbezogene Partienstatistik und eindeutige Trennung von interner Tandem-ELO und gepflegten Einzelwertungszahlen.
- Keine neue Datenbankschema-Änderung; Serienwertung und lokale Chess960-ELO bleiben Beta 16 bzw. 18.

## 1.0.0-beta15 — 07.12.2026

- Einzel-KO einschließlich Stichkämpfen, einfache/doppelte Einzel-Rundenturniere und Schweizer/KO-Doppelpartien mit Farbwechsel.
- Tandem-Teilnehmerstatus, Nachmeldungen, Entfernen vor Start; Rundenturniere planen offene Begegnungen neu.
- Einzel-Paarungskorrekturen im Backend, dynamische Auswahl bei manueller Paarung.
- Punktbuchungen mit Begründung, 14 Preisprioritäten und fünf Wertungspreise; Frontend ohne Prioritätswerte.
- Additive Migration, geschlechtergerechte Singularbeschriftungen und Regressionstests.

## 1.0.0-beta14.1 — 07.12.2026

- Kompakte Spielerliste und aufklappbares Formular; Backend-Teilnehmerlisten mit Jahrgang und Geschlecht.
- Standard-Namensanzeige nach Turnierart; vorhandene Einstellungen bleiben erhalten.
- Admin-CSS übernimmt die Templatefarben in Light- und Darkmode.
- Erster erfolgreicher automatischer Paarungsmodus wird gespeichert; manuell bleibt zulässig. Additive Migration, Service- und Browserregressionstests.

## 1.0.0-beta14 — 07.12.2026

- Einzel-Schweizer: automatische, zufällige und manuelle Paarungen je Runde, stärkere Farb- und Punktgruppenpräferenzen.
- Teilnehmer zwischen Runden nachmelden, pausieren und reaktivieren; bisherige Ergebnisse unverändert.
- U-Jahrgangspreise ausschließlich ab einschließlich dem Grenzjahr; archivierte Preise unverändert.
- Additive Migration für Teilnehmerstatus und Eintrittsrunde; neue Regressionstests.

## 1.0.0-beta13.2 — 07.12.2026

- U-Preise mit Jahrgangsgrenze und auswählbarer Richtung, Altgrenzen kompatibel.
- Ü-Preise ab vollendetem Mindestalter am Turniertag, optionale private Geburtsdaten, additive Migration.
- Regressionstests für Geburtstagsgrenzen, Altbestände und öffentliche Darstellung.

## 1.0.0-beta13.1 — 07.12.2026

- Geburtsjahr und Geschlecht; konfigurierbare individuelle Platz-, Alters- und Frauenpreise mit eindeutiger Priorität und eingefrorenem Ergebnis.
- Turnierart zuerst, drei Namensmodi, Löschung nicht abgeschlossener Turniere mit separater ACL-Prüfung.
- Frontend: zweite Rundenauslosung und aufklappbare Runden.
- Additive Migration und Preis-/Service-Regressionstests.

## 1.0.0-beta13 — 06.12.2026

- Neuer sichtbarer Name: Power Chess and Tandem Tournament-Companion. Komponentenschlüssel bleibt `com_tandem`.
- Erste Ausbaustufe der Einzelturniere: gemeinsame Spieler, Turniere und Runden, eigene Partientabelle, Schweizer Vereinsmodus, Klassisch/Rapid/Blitz/Chess960, Farbverteilung, Remis und kampflose Ergebnisse.
- Separate Ergebnisformulare, Tabelle, Veröffentlichung, Archiv und Spielerhistorie; keine Einzel-Elo-Auswertung in dieser Beta.
- Transaktionale Sperren und additive Migration; bisherige Tandem-Elo und Partien werden nicht verändert.
- Roadmap für weitere Einzelturniermodi, Serien und externe Wertungen; Tests für Einzelpartien, ACL und endgültigen Abschluss.

## 1.0.0-beta12 — 06.12.2026

- Endgültiger Turnierabschluss im Backend: Ergebnisse sind danach auch mit `tandem.correct` nicht mehr änderbar, unabhängig vom Wertungs- und Archivstatus. Die bisherige rückwirkende Elo-Korrektur entfällt.
- 80 Weihnachtskampfnamen als turnierabhängige, stabile Ersatznamen; persönliche Kampfnamen bleiben erhalten. Generierte Namen sind innerhalb eines Turniers eindeutig, bei Bedarf mit nummerierten Varianten.
- Einheitliche Anzeige in Teilnehmerlisten, Tabellen, Paarungen, Freilosen und Spielerhistorien.
- Regressionstests für Ergebnissperre, unveränderte Elo-Historie, Frontend-/Backend-Formulare und Namenszuordnung.
- Keine neue Datenbankmigration.

## 1.0.0-beta11 — 06.12.2026

- Hotfix: Referenzkompatible Datenbankaufrufe beim Abschluss einer Runde und bei der Elo-Auswertung.
- Test-Doubles bilden Referenzparameter von Joomla korrekt ab; Regressionstest mit elf Teilnehmern, zwei Ergebnissen und drei Freilosen.
- Keine neue Datenbankmigration.

## 1.0.0-beta10 — 06.12.2026

- Turnierbezogene, jederzeit änderbare Kampfnamenanzeige im Frontend einschließlich Tabelle, Paarungen, Siegern und Freilosen; neutraler Ersatz ohne Kampfname.
- Separate Joomla-ACL `tandem.correct` für ältere Ergebnisse; normale Melderechte bleiben auf die jüngste laufende Runde begrenzt.
- Korrekturen aktualisieren Tabellenwerte und Spielerhistorien ohne Neuauslosung. Abgeschlossene gewertete Turniere werden atomar neu bewertet, sofern keine spätere Elo-Historie eines beteiligten Spielers betroffen ist. Andernfalls vollständiger Rollback.
- Additive, wiederholbare Migration der Namensanzeige und einmalige Standardfreigabe für die Administratorgruppe.
- Regressionstests für Namensanzeige, Berechtigungen, ältere Runden, Archiv, Wertungsberichtigung und Rollback.

## 1.0.0-beta9 — 06.12.2026

- Direkte Sieger-Schaltflächen statt Sieger- und Brettauswahl im Backend und Frontend.
- Ergebniskorrektur in der jüngsten Runde auch im Frontend mit der bestehenden Berechtigung `tandem.report`; serverseitige Prüfung auf abweichenden erwarteten Sieger, Turnierzugehörigkeit, Veröffentlichung und Rundensperre.
- Keine neue Datenbankmigration: `deciding_board` bleibt nullable; neue und korrigierte Ergebnisse haben keine Brettangabe. Alte unveränderte Ergebnisse bleiben erhalten.
- Regressionstests für die Bedienung, POST ohne Brettnummer und berechtigte bzw. blockierte Korrekturen.

## 1.0.0-beta8 — 06.12.2026

- Keine automatische Brett- und Farbzuweisung: Team 2 (rechts) wählt zuerst, Team 1 (links) danach. Die Wahl erfolgt vor Ort.
- Frontend zeigt die Teams klar links und rechts; Backend verwendet dieselbe Sitzplatzregel. Das entscheidende Brett bleibt bei der Ergebnismeldung erhalten.
- Frontend-CSS wird über die dokumentierte Joomla-Medien-URI registriert; Regressionstests für beide Ansichten und den Asset-Pfad. Keine neue Datenbankmigration.

## 1.0.0-beta7 — 06.12.2026

- MonsterDYP ab vier Spielern ohne Teilbarkeitszwang, rotierende individuelle Freilose mit einem Punkt; keine Elo, keine gewertete Begegnung und kein direkter Feinwertungsbeitrag.
- Alternative faire Freilosgruppen werden bei blockierten Partner-/Gegnerpaarungen ausprobiert.
- Startprüfung in Backend und Frontend und serverseitig: Mindestteilnehmerzahl, vollständige Teams und mathematische Obergrenze der Rundenzahl.
- Additive, wiederholbare Datenbankmigration für individuelle Freilose.
- Regressionstests für 5–11 Spieler, Freilosrotation, Punkte, Elo und blockierten Turnierstart.

## 1.0.0-beta6 — 06.12.2026

- Fünf native öffentliche Joomla-Menütypen und eigener Router für die Menüauswahl und SEF-Links.
- Öffentliche Teilnehmerliste, Spielerverzeichnis und Tandem-ELO-Rangliste.
- Neue getrennte Berechtigung `tandem.pair` für die erste und nächste Runde im Frontend. Nur veröffentlichte offene Turniere; CSRF- und Rundenstandsprüfung im Controller/Service.
- Ergebnismeldungen prüfen zusätzlich die Zugehörigkeit zum Turnier; explizite Formularziele.
- WebAssetManager für Frontend-Stylesheet; deutsche Statusanzeige.
- Neue Router-, Provider- und Frontend-Service-/ACL-Tests. Keine neue Datenbankmigration. Live-Joomla-Test weiterhin erforderlich.

## 1.0.0-beta5 — 06.12.2026

- Automatische spielerbezogene K-Faktoren: 40/24/16 bei 0–29/30–99/ab 100 abgeschlossenen gewerteten Begegnungen; zentral konfigurierbare Schwellen und Faktoren.
- Gewertete bzw. ungewertete Turniere statt manueller K-Eingabe. Wertungsmodus bis zur ersten Runde änderbar, globale Regeln als Snapshot gespeichert.
- Spielerstatistik mit höchster Elo, gewerteten Begegnungen, Siegen/Niederlagen, K-Faktor und Wertungsstatus. Freilose und ungewertete Begegnungen zählen nicht.
- Wiederholbare, additive Datenbankmigration; bestehende Turniere behalten ihren festen K-Faktor, laufende und abgeschlossene Turniere werden nicht neu bewertet.
- Transaktionale Sperren für Turnierabschluss, Ergebnismeldung, Rundenzahl und manuelle Elo-Änderung.
- Neue Wertungs-, Migrations-, Service- und Renderer-Tests. Keine reale Joomla/MySQL-Integration oder InnoDB-Parallelität verifiziert.

## 1.0.0-beta4 — 05.12.2026

- Einheitliche gerundete Elo-Anzeige ohne Nachkommastellen, interne Rechengenauigkeit bleibt erhalten.
- Kontrastreichere Schaltflächen im Backend.
- Einzelne Administratorberechtigungen geprüft; öffentliche Ergebnismeldungen für unveröffentlichte Turniere gesperrt.
- Swiss-Freilose: alternative Kandidaten prüfen. MonsterDYP: alternative Partnerkombinationen bei blockierten Gegnerpaarungen prüfen.
- Anpassbare Rundenzahl für Swiss und MonsterDYP, Obergrenze vor Turnierbeginn geprüft.
- 20 zusätzliche Regressions- und Renderer-Prüfungen. Keine Datenbankmigration.

## 1.0.0-beta3 — 05.12.2026

- Kritischen Ausgabefehler behoben: Backend- und Frontend-Controller geben das gerenderte HTML direkt aus, damit Joomla es beim Component-Dispatch erfasst.
- Regressionstest `tests/controller-output-smoke.php` ergänzt.

## 1.0.0-beta2 — 04.12.2026

- Ergebnisänderungen sind nur noch in der zuletzt erzeugten Runde möglich. Sobald eine spätere Runde existiert, bleiben frühere Ergebnisse gesperrt.
- MonsterDYP verhindert Wiederholungen derselben Vierergruppe als Gegner, auch bei anderer Partneraufteilung.
- Korrigiert den Joomla-Komponenten-Namespace im Service-Provider und entfernt den unnötigen Frontend-Service-Provider.
- Die Schweizer Freilosvergabe vermeidet eine zweite Freilosvergabe, solange noch ein Team ohne vorheriges Freilos verfügbar ist.
- Die Teilnehmerliste wird nach der Zufallsteam-Auslosung gesperrt, damit keine unzugeordneten Spieler hinzukommen.
- Ergänzte Regressionstests für diese Regeln, für die Freilosvergabe und für den Teilnehmerstatus.
- Joomla-Integration und Datenbankabläufe bleiben mangels vollständiger Joomla-6.2-Testinstallation noch unbestätigt.

## 1.0.0-beta1

- Erste Beta mit zentralem Spielerbestand, fünf Turniermodi, Ergebniserfassung, Tandem-ELO, Spielerhistorie und Archivansicht.
