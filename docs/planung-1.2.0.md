# Entwicklungsplan und Abnahmekriterien für 1.2.0

## 1.1.4 · erneute Abnahme

Die Abnahme von 1.1.3 wurde beim ersten Mannschaftsturnier abgebrochen. Die Nachprüfung für #46 und #113 läuft unter #132 und #135. Weitere Zuordnung in [Arbeitsliste](status114.md) und [Prüfbericht](entwicklung114.md). #133 umfasst Namen, #134 die Serien, #114 und #115 die Voranmeldung. Die praktische Freigabe bleibt beim Verein.

1.1.5 bleibt für öffentliche Turnieranmeldungen vorgesehen, 1.1.6 für allgemeine Termine, 1.1.7 für Belastung, Rechte und Stabilisierung unter #130. Stable 1.2.0 erst nach Abnahme. Keine Implementierung der Folgestufen in diesem Stand.

## Zwischenstand 1.1.3

Die praktische Erweiterung umfasst #124 bis #129 zusätzlich zu den bisherigen Mannschafts- und Tandemaufgaben. [Arbeitsliste](status113.md), [Messergebnisse](entwicklung113.md) und [Abnahme](abnahme-1.1.3.md) werden getrennt geführt. #130 bleibt für 1.1.7 vorgemerkt. Der Ligabetrieb bleibt deaktiviert. Die Freigabe der nächsten Entwicklungsstufe steht aus.

Diese Anforderungen sind Prüfziele. Der veröffentlichte Funktionsstand steht in den [Versionshinweisen](releases/1.1.0.de.md). Bis zur jeweiligen Abnahme sind auch bereits vorhandene Teilfunktionen keine Zusage für vollständige Unterstützung.

## Abhängigkeiten und prüfbare Übergänge

| Stand | Ausgangspunkt und Abnahme |
|---|---|
| 1.1.1 | ClubCalendar, gespeicherte Verknüpfungen, Spielerrechte. Mit veröffentlichten, eingeschränkten und archivierten Quellen alle Kalenderausgaben und alle vier Kombinationen der beiden Spielerschalter einschließlich Direktlink prüfen. |
| 1.1.2 | Vorhandene Einzel- und Team-K.-o.-Bäume, Stichkampf und Doppel-K.-o. weiterverwenden. Bei 13 Spielern in drei Gruppen Übergang, Gleichstand, Wiederholung einer Korrektur und Schutz bereits gespielter Folgerunden prüfen. |
| 1.1.3 | Phasen aus 1.1.2, Vereinsmannschaften als Kopie, feste Tandemteams und bestehende Rotation. Ungerade Bretter, Ausfälle, Farbwechsel, Berliner Beispiel und unveränderte Kader nachweisen. Prio bei DYP sind gültige Besetzung und faire Freilose, dann Partnerwechsel, Gegnerwechsel und neue Vierergruppen. Grenzen und Laufzeiten protokollieren. |
| 1.1.4 | Eindeutige Quellenidentität aus 1.1.1 und Teamgrößen aus 1.1.3. Zwei gleichzeitige Bestätigungen für den letzten Platz, abgelaufene Links, wiederholte POSTs und Scanner-GET prüfen. |
| 1.1.5 | Anmeldung aus 1.1.4 mit Spielersuche und Altersklassen verbinden. Namensgleichheit, abweichendes Datum, versteckte Gäste, Rangfolge und Abwesenheit ohne automatische Paarung prüfen. |
| 1.1.6 | Dieselbe Anmeldung mit Personenlimit und Begleitung. Bei Zu- und Absage bleiben Spieler- und Mitgliederzahlen unverändert. |
| 1.1.7 | Vollständiger Durchlauf der Abschnitte 4–10 auf neuen und von 1.1.0 aktualisierten Systemen. Offene Fehler nach Schwere dokumentieren, keine neuen Bereiche. |
| 1.2.0 | Erst nach Betreiberfreigabe, bereinigtem Schema und Vergleich mit befüllter 1.1.0. Dokumentation, README, About, Funktionsübersicht, Release Notes, ZIP, Hash und beide Updatequellen abnehmen. |

Jeder Teststand muss frisch und direkt über 1.1.0 funktionieren. Keine Garantie für experimentelle Zwischenmigrationen. Daten der Stable-Version, ACL, Sichtbarkeit, Wertungen und Archive vergleichen. Keine produktive Auslieferung der Teststände. Für alle Stufen DE/EN, Tastatur, Hell/Dunkel, 375/768/1366/1920 Pixel, Frontend, Backend und relevante Beamerseiten prüfen. Eingaben serverseitig kontrollieren, Änderungen mit ACL und CSRF schützen. Private Felder vor der Ausgabe entfernen. Lösch- und Aufbewahrungsregeln vor Freischaltung der Anmeldung festlegen. Bestehende Dienste ohne neue externe Pflichtdienste nutzen.

### Festlegungen zur Mannschaftswertung für die spätere Umsetzung

MP nach Vergleich der Brettpunktsummen (Standard 2/1/0), BP als Summe der Einzelergebnisse. Buchholz-MP summiert End-MP der Gegner pro Begegnung. Sonneborn-Berger MP×MP summiert Gegner-End-MP mal eigene in der Begegnung erzielte MP. BP-basierte Produkte separat benennen. Direkter Vergleich als Mini-Tabelle der vollständig gegeneinander angetretenen punktgleichen Teams mit gewählter Hauptwertung. Siege auf Mannschafts- und Brettebene getrennt zählen. Freilose ohne Gegner im Vereinsmodus ohne Gegnerbeitrag, abweichende Regeln als eigene Vorlage ausweisen. Berliner Wertung mit tatsächlichen gewerteten Brettpunkten, beidseitige Nichtbesetzung 0:0, kampflose Wertung gemäß Ausschreibung, Gleichstand nach vorab festgelegter Entscheidungskette. Zusätzlich feste Tischreihen mit wechselnden Gastteams und gespiegelter Brettfolge im Blitz praktisch vergleichen. Sitzplatzwechsel ändert keine Farbe.

# 4. Version 1.1.1 – Kalenderintegration und Spielersichtbarkeit

Die Grundfunktionen wurden vom Betreiber in 1.1.1 bestätigt (#111, #112). Für die Korrekturen am Spielereditor siehe [1.1.2](player112.md).

## 4.1 Automatische Kalenderintegration von Turnieren

Derzeit können veröffentlichte Mannschaftsspiele automatisch im Vereinskalender erscheinen. Bei Turnieren ist hingegen eine zusätzliche manuelle Verknüpfung über die Kalenderverwaltung erforderlich.

Dieses Verhalten soll vereinheitlicht werden.

Ein veröffentlichtes Turnier mit mindestens einem gültigen Veranstaltungsdatum soll automatisch im Vereinskalender erscheinen, sofern die Kalenderanzeige für dieses Turnier aktiviert ist.

Nutze hierzu möglichst die bereits vorhandenen Mechanismen für Turnierquellen, Terminprojektionen, Serien und Kalenderverknüpfungen.

Prüfe insbesondere die bereits vorhandenen Implementierungen rund um `ClubCalendar`, `CalendarListing`, `CalendarEditor`, `Schedule` und die bestehende Mannschaftsterminprojektion.

Vermeide eine zweite, unabhängige Kalenderlogik.

### Einstellungen im Turniereditor

Ergänze eine einfach verständliche Einstellung:

**Im Vereinskalender anzeigen**

- Ja
- Nein

Standardwert für neu angelegte Turniere ist Ja.

Die Einstellung muss unabhängig vom Veröffentlichungsstatus des Turniers sein.

Dadurch soll es weiterhin möglich sein, ein Turnier zu veröffentlichen, ohne es im Vereinskalender anzuzeigen.

Berücksichtige die Einstellung auch in Turniervorlagen und bei der Erstellung beziehungsweise Kopie von Turnieren.

### Automatische Übernahme

Der Kalender soll, soweit vorhanden und sinnvoll, folgende Informationen verwenden:

- Turniername
- Veranstaltungsdatum
- Beginn
- Voraussichtliches Ende
- Einzelne Spieltage
- Veranstaltungsort
- Raum
- Zielgruppe
- Jugendbereich
- Turnierkategorie
- Farbe
- Turnierserienzugehörigkeit
- Link zur öffentlichen Turnierseite
- Vorläufiger beziehungsweise bestätigter Terminstatus, soweit vorhanden

Mehrere Spieltage eines Turniers müssen korrekt als einzelne Kalendertermine dargestellt werden können.

Mehrere Runden an einem gemeinsamen Spieltag sollen keine unnötigen doppelten Kalendereinträge erzeugen.

Beachte auch Turniere, die nach Mitternacht enden.

### Synchronisierung und Lebenszyklus

| Änderung | Erwartetes Verhalten |
|---|---|
| Turnier wird veröffentlicht | Automatische Kalenderanzeige |
| Turnierdatum wird geändert | Automatische Aktualisierung |
| Turnierbeginn wird geändert | Automatische Aktualisierung |
| Veranstaltungsort wird geändert | Automatische Aktualisierung |
| Spieltag wird hinzugefügt | Zusätzlicher Kalendertermin |
| Spieltag wird entfernt | Zugehöriger Termin verschwindet |
| Veröffentlichung wird zurückgenommen | Turnier verschwindet aus dem öffentlichen Kalender |
| Kalenderanzeige wird deaktiviert | Automatische Kalenderanzeige entfällt |
| Kalenderanzeige wird erneut aktiviert | Automatische Anzeige wird wiederhergestellt |
| Turnier wird abgeschlossen | Vergangener Termin bleibt grundsätzlich erhalten |
| Turnier wird gelöscht | Automatische Kalenderdarstellung wird bereinigt |

Die bisherigen Archivierungs- und Sichtbarkeitsregeln sind zu berücksichtigen.

Es dürfen keine verwaisten Verknüpfungen entstehen.

### Bestehende Turniere bei einem Update

Beim Update von 1.1.0 sollen bestehende veröffentlichte Turniere mit gültigen Terminen grundsätzlich ebenfalls automatisch im Vereinskalender berücksichtigt werden.

Bereits vorhandene manuelle Verknüpfungen, ausdrücklich gewählte Sichtbarkeitseinstellungen sowie bewusst eingeschränkte oder archivierte Kalendereinträge müssen berücksichtigt und geschützt werden.

Insbesondere dürfen durch die Migration keine bisher privaten oder eingeschränkt sichtbaren Kalenderinformationen öffentlich zugänglich werden.

### Turnierserien

Die Kalenderintegration muss auch mit Turnierserien funktionieren.

Für Turnierserien sollen gemeinsame Vorgaben für die Kalenderdarstellung möglich sein, insbesondere Farbe und Kategorisierung.

Einzelne Turniere sollen diese Vorgaben übernehmen können. Eine individuelle Abweichung muss möglich bleiben.

Beispiel:

- PSV Schachtriathlon – Blitz
- PSV Schachtriathlon – Schnellschach
- PSV Schachtriathlon – Chess960

Diese Turniere können gemeinsam eine Serienfarbe verwenden, während beispielsweise Jugendturnierserien eine andere Farbe erhalten.

Die bestehende zentrale Farbpalette und der vorhandene individuelle Farbwähler sollen wiederverwendet werden.

### Vermeidung von Duplikaten

Ein Turnier darf pro tatsächlichem Spieltag innerhalb derselben Kalenderansicht nur einmal erscheinen, selbst wenn es gleichzeitig:

- automatisch eingebunden wird,
- manuell mit einem Kalendertermin verknüpft wurde,
- Bestandteil einer verknüpften Turnierserie ist,
- aus einer Veranstaltungsvorlage erzeugt wurde.

Die vorhandene Duplikaterkennung soll nach Möglichkeit erweitert und wiederverwendet werden.

Dabei sind unterschiedliche Sichtbarkeiten und Filter zu berücksichtigen. Ein ausgeblendeter Eintrag darf keinen ansonsten zulässigen Eintrag unterdrücken.

### Redaktionelle Bearbeitungsmöglichkeiten

Bereits vorhandene redaktionelle Ergänzungen müssen erhalten bleiben.

Hierzu gehören insbesondere:

- Abweichende Anzeigetitel
- Ergänzende Beschreibungen
- Individuelle Farben
- Kategorien
- Zielgruppen
- Links
- Sonstige lokale Kalenderinformationen

Änderungen an einem Turnier dürfen diese Angaben nicht unbeabsichtigt überschreiben.

Definiere eine eindeutige Zuständigkeit für die einzelnen Datenfelder. Turnierdaten sollen grundsätzlich aus dem Turnier stammen. Kalenderbezogene Ergänzungen sollen im Kalender gepflegt werden können.

Die automatische Kalenderintegration darf nicht ermöglichen, dass ein Turnierleiter dadurch allgemeine Kalenderberechtigungen erhält oder fremde Kalendereinträge verändert.

### Sämtliche Kalenderausgaben

Die automatische Integration muss überall konsistent funktionieren:

- Kalenderlistenansicht
- Monatsansicht
- Kalendermodul
- Kalenderdetailansicht
- ICS-Export
- ICS-Abonnements
- Kategorienfilter
- Zielgruppenfilter
- Individuell konfigurierte Joomla-Menüeinträge
- Bestehende Sichtbarkeits- und Berechtigungsfilter

Achte auf stabile Terminidentifikatoren bei ICS-Abonnements, damit Terminänderungen nicht zu fortlaufenden Duplikaten in externen Kalenderprogrammen führen.

## 4.2 Unabhängige Sichtbarkeit von Spielern

Derzeit werden aktive Spieler grundsätzlich im öffentlichen Spielerverzeichnis und in den öffentlichen ELO-Ranglisten angezeigt.

Dies soll flexibler konfigurierbar sein.

Ergänze im Spielerprofil zwei voneinander unabhängige Einstellungen:

- **Im öffentlichen Spielerverzeichnis anzeigen**
- **In öffentlichen Wertungsranglisten anzeigen**

Beide Einstellungen sollen jeweils Ja oder Nein unterstützen.

Der bestehende Aktivstatus bleibt davon unabhängig erhalten.

### Erwartetes Verhalten

| Situation | Aktiv | Verzeichnis | Ranglisten | Turnierergebnisse |
|---|---|---|---|---|
| Regulärer Vereinsspieler | Ja | Ja | Ja | Sichtbar |
| Regelmäßiger Gastspieler | Ja | Ja | Ja | Sichtbar |
| Einmaliger Gastspieler | Ja | Nein | Nein | Sichtbar |
| Spieler ohne Ranglistenanzeige | Ja | Ja | Nein | Sichtbar |
| Spieler ohne Verzeichnisanzeige | Ja | Nein | Ja | Sichtbar |
| Ausgeschiedener Spieler | Nein | Nein | Nein | Historische Ergebnisse bleiben erhalten |

Die Einstellungen müssen insbesondere berücksichtigt werden bei:

- Öffentlichem Spielerverzeichnis
- Öffentlichen Spielerprofilen
- Spielersuche im öffentlichen Frontend
- Einzelwertungsranglisten
- Chess960-Ranglisten
- Tandemranglisten
- Sonstigen öffentlichen personenbezogenen Wertungsranglisten
- Zugehörigen öffentlichen Modulen und vergleichbaren Ausgaben

Ein im Spielerverzeichnis ausgeblendeter Spieler darf nicht durch direkten Aufruf einer ansonsten öffentlichen Profil-URL wieder mit seinem vollständigen Profil sichtbar werden.

Wird er ausdrücklich für eine Rangliste freigegeben, darf er dort mit den für die Rangliste erforderlichen Angaben erscheinen. Es darf dadurch kein Zugriff auf ein ausgeblendetes vollständiges Spielerprofil entstehen.

### Unveränderte Turnierfunktionen

Die neuen Einstellungen dürfen keinen Einfluss haben auf:

- Turnierteilnahme
- Spielersuche durch berechtigte Turnierleiter
- Interne Spielerverwaltung
- Paarungserstellung
- Ergebnisberechnung
- Wertungsberechnung
- Glicko-2
- OpenSkill
- Prognosen
- Turnierranglisten
- Turnierhistorien
- Veröffentlichte Paarungen und Ergebnisse
- Turnierserien und deren sportliche Gesamtwertungen
- Beameransichten

Ein Spieler, der im öffentlichen Spielerverzeichnis und in der allgemeinen ELO-Rangliste ausgeblendet ist, muss weiterhin regulär an veröffentlichten Turnieren teilnehmen und dort sichtbar sein können.

Die bestehenden Datenschutz-, Jugend- und Berechtigungsregeln bleiben vorrangig erhalten.

### Migration und Standardwerte

Für bestehende Spieler ist bei der Migration das bisherige öffentliche Verhalten zu erhalten.

Für regulär durch Berechtigte angelegte Spieler sollen weiterhin sinnvolle bisherige Standardwerte gelten.

Für später durch öffentliche Voranmeldungen neu erzeugte Gastspieler sollen die beiden öffentlichen Sichtbarkeitseinstellungen standardmäßig deaktiviert sein.

Die Einstellungen müssen durch entsprechend berechtigte Benutzer nachträglich geändert werden können.

Ergänze nach Möglichkeit sinnvolle Filter in der internen Spielerverwaltung und eine sichere Möglichkeit, die Sichtbarkeit mehrerer ausgewählter Spieler gemeinsam zu ändern.

## 4.3 Allgemeine Nacharbeiten aus 1.1.0

Prüfe im Zuge dieser Änderungen die unmittelbar betroffenen Funktionen auf:

- Fehlerhafte Verknüpfungen
- Unbeabsichtigte doppelte Datensätze
- Inkonsistente Berechtigungsprüfungen
- Darstellungsfehler
- Unvollständige Sprachschlüssel
- Probleme im Darkmode
- Unnötige Seitenneuladungen
- Fehlerhafte Filterzustände
- Nicht funktionierende Aktionen auf kleinen Bildschirmen

Behebe eindeutig festgestellte Fehler im betroffenen Funktionsumfang.

Vermeide eine unkontrollierte Ausweitung von 1.1.1 auf die nachfolgenden Entwicklungsstufen.

---

# 5. Version 1.1.2 – Gruppenphasen und erweiterte K.-o.-Turniere

Zur praktischen Abnahme. [Umsetzung, Grenzen und Prüfungen](abnahme-1.1.2.md) einschließlich #121. Die 1.1.1-Abnahme für #111 und #112 ist abgeschlossen.

Gleiche die folgenden Anforderungen mit den bereits vorhandenen Turnierfunktionen und bisherigen Planungspunkten ab.

## 5.1 Gruppenturniere

Vorgesehen sind Turniere mit mehreren Gruppen und anschließenden weiteren Turnierphasen.

Berücksichtige insbesondere:

- Frei konfigurierbare Gruppenanzahl
- Unterschiedliche Gruppengrößen
- Zufällige Gruppeneinteilung
- Setzlistenbasierte Gruppeneinteilung
- Schlangenlinienverfahren
- Manuelle Gruppeneinteilung
- Rundenturniere innerhalb der Gruppen
- Doppelrundenturniere
- Schweizer System innerhalb der Gruppen, soweit sinnvoll
- Individuelle Gruppenranglisten
- Automatische Qualifikation für weitere Phasen
- Konfigurierbare Anzahl von Qualifikanten
- Finalgruppen
- Platzierungsgruppen
- K.-o.-Finalrunden
- Platzierungsspiele
- Optionaler Ergebnisübertrag zwischen geeigneten Turnierphasen

Die Verbindung zwischen Vorrunde und Finalrunde soll nachvollziehbar und möglichst weitgehend automatisiert sein.

## 5.2 Erweiterte K.-o.-Turniere

Prüfe und erweitere die bestehende K.-o.-Implementierung hinsichtlich:

- Klassischem Einfach-K.-o.
- Double Elimination
- Festen Turnierbäumen
- Gesetzten und ungesetzten Teilnehmern
- Freilosen
- Qualifikationsrunden
- Platzierungsspielen
- Spiel um Platz drei
- Stichkämpfen
- Mehrpartienbegegnungen
- Farbwechseln
- Armageddon
- Automatischer Weiterleitung von Gewinnern und Verlierern
- Korrekturmöglichkeiten bei fehlerhaften Ergebnissen
- Darstellung im Frontend und auf der Beamerseite

Berücksichtige die korrekte Behandlung bereits abhängiger späterer Begegnungen bei nachträglichen Ergebniskorrekturen.

Nutze bestehende Wertungsvorlagen und erweitere diese, soweit erforderlich.

Die Architektur muss auch für spätere Mannschaftsturniere und feste Tandemteams geeignet sein.

---

# 6. Version 1.1.3 – Mannschaftsturniere und Tandemerweiterungen

Geplant. Noch keine Entwicklungsfreigabe.

Zusätzlich gelten die [Abnahmepakete A bis H](status113.md) und die GitHub-Issues #124 bis #129. [Entwicklungsstand und Vergleichsmessungen](entwicklung113.md).

## 6.1 Allgemeine Mannschaftsturniere

Mannschaftsturniere sollen unabhängig vom regulären Ligabetrieb stattfinden können.

Typische Anwendungsfälle sind:

- Mannschaftsblitzturniere
- Mannschaftsschnellschachturniere
- Reguläre Mannschaftsturniere
- Vereinsinterne Mannschaftsturniere
- Freundschaftswettbewerbe
- Mannschaftsturniere mit spontan zusammengestellten Teams

Unterstütze in der Planung folgende Turniersysteme:

- Schweizer System
- Rundenturnier
- Doppelrundenturnier
- Gruppen mit anschließender Finalrunde
- K.-o.-Turniere

Mannschaften dürfen sowohl aus bestehenden Vereinsmannschaften übernommen als auch speziell für ein einzelnes Turnier gebildet werden können.

Eine zwingende Verbindung zu einem Schachverein, einer Ligasaison oder einer regulären Mannschaftsmeldung darf nicht erforderlich sein.

Die Übernahme einer Vereinsmannschaft darf deren Stammdaten nicht durch spätere turnierspezifische Änderungen verändern.

## 6.2 Mannschaftsgröße und Aufstellungen

Berücksichtige:

- Frei konfigurierbare Brettanzahl
- Frei konfigurierbare Mannschafts- und Kadergröße
- Ersatzspieler
- Feste Brettbesetzung
- Feste relative Rangfolge mit nachrückenden Ersatzspielern
- Freie Aufstellung je Runde
- Optional zufällige Aufstellung für Vereinsturniere
- Manuelle Aufstellungskorrekturen
- Unvollständige Mannschaften
- Kampflose Einzelpartien
- Kampflose Mannschaftskämpfe

Jede tatsächlich gespielte Mannschaftsaufstellung muss rundenbezogen gespeichert werden.

Spätere Änderungen eines Mannschaftskaders dürfen keine historischen Brettbegegnungen verändern.

## 6.3 Mannschaftswertung

Plane flexibel konfigurierbare Wertungen.

Insbesondere:

- Mannschaftspunkte
- Brettpunkte
- Primärwertung nach Mannschaftspunkten
- Primärwertung nach Brettpunkten
- Konfigurierbare Mannschaftspunktvergabe, standardmäßig 2/1/0
- Mannschafts-Buchholz
- Mannschafts-Sonneborn-Berger
- Direkter Vergleich
- Berliner Wertung
- Anzahl gewonnener Mannschaftskämpfe
- Anzahl gewonnener Einzelpartien

Definiere die konkreten Berechnungsmethoden eindeutig und nachvollziehbar. Unterschiedliche Varianten einer Feinwertung dürfen nicht unter einer unklaren gemeinsamen Bezeichnung zusammengefasst werden.

Integriere die Verfahren in die zentralen Wertungsvorlagen.

## 6.4 Berliner Wertung

Die Berliner Wertung ist ausdrücklich vorzusehen.

Bei einer Begegnung mit N Brettern erhält das erste Brett das Gewicht N und das letzte Brett das Gewicht 1.

Die Gewichtung eines Brettes mit der Nummer i ergibt sich aus:

`Gewicht = N - i + 1`

Der jeweilige Brettpunkt wird mit diesem Gewicht multipliziert.

Beispiel bei vier Brettern:

| Brett | Gewicht | Ergebnis A–B | Berliner Wertung A–B |
|---|---:|---|---|
| 1 | 4 | 1–0 | 4–0 |
| 2 | 3 | ½–½ | 1,5–1,5 |
| 3 | 2 | ½–½ | 1–1 |
| 4 | 1 | 0–1 | 0–1 |
| Gesamt | | 2–2 | 6,5–3,5 |

Die Berliner Wertung muss für unterschiedliche Brettanzahlen dynamisch berechnet werden.

Sie soll insbesondere als Entscheidungskriterium bei unentschiedenen Mannschaftsbegegnungen in K.-o.-Turnieren verfügbar sein.

Zusätzlich soll sie als konfigurierbare Feinwertung für geeignete Turnierformen zur Verfügung stehen.

Berücksichtige die Behandlung kampfloser Partien, nicht besetzter Bretter sowie den Fall, dass auch die Berliner Wertung unentschieden endet.

Mögliche nachfolgende Entscheidungskriterien sind:

- Weitere konfigurierte Feinwertung
- Stichkampf
- Armageddon
- Manuelle Entscheidung gemäß Turnierregeln

## 6.5 Alternative Sitzordnungen und Farbverteilungen

Trenne technisch zwischen der schachlichen Farbverteilung und der tatsächlichen räumlichen Sitzordnung.

Folgende Farbverteilungen sollen in der Planung berücksichtigt werden:

- Abwechselnd Weiß/Schwarz/Weiß/Schwarz
- Abwechselnd Schwarz/Weiß/Schwarz/Weiß
- Zweierblöcke Weiß/Weiß/Schwarz/Schwarz
- Erste Bretthälfte Weiß, zweite Bretthälfte Schwarz
- Sämtliche Spieler einer Mannschaft mit derselben Farbe
- Benutzerdefinierte Farbverteilung je Brett

Die Umkehrung einer gewählten Farbverteilung muss möglich sein.

Auch ungerade Brettanzahlen sind zu berücksichtigen.

Für die tatsächliche Sitzordnung sollen unter anderem folgende Varianten möglich sein:

- Alle Spieler einer Mannschaft sitzen auf derselben Tischseite.
- Alle Weißspieler sitzen auf derselben Tischseite.
- Spieler einer Mannschaft sitzen abwechselnd auf unterschiedlichen Tischseiten.

Prüfe darüber hinaus übliche alternative Sitzordnungen bei Mannschaftsblitzturnieren und berücksichtige sinnvolle Varianten in der weiteren Detailplanung.

Die gewählte Aufstellung und Farbverteilung müssen verständlich dargestellt werden in:

- Turnierleiteransicht
- Mannschaftspaarungen
- Einzelbrettpaarungen
- Öffentlichem Frontend
- Beameransicht
- Vorhandenen beziehungsweise vorgesehenen Druckansichten

Berücksichtige einen angemessenen Farbausgleich über mehrere Runden.

Im Vereinsmodus soll eine möglichst flexible Konfiguration möglich sein. Im strengen Regelmodus dürfen ausschließlich tatsächlich unterstützte und zulässige Kombinationen verfügbar sein.

## 6.6 Tandem

Überprüfe sämtliche bestehenden Tandemvarianten und die dazugehörigen bisherigen Roadmap-Einträge.

Berücksichtige insbesondere:

- Schweizer System mit festen Tandemteams
- Rundenturniere mit festen Tandemteams
- Doppelrunden mit festen Tandemteams
- Gruppenturniere mit festen Tandemteams
- K.-o.-Turniere mit festen Tandemteams
- Monster-DYP im Schweizer System
- Monster-DYP im Rundenturnier
- Random Tandem
- Weitere Verbesserung der Paarungsqualität
- Erweiterte Whist- und Rotationspläne
- Bestehende individuelle Feinwertungen
- OpenSkill-Wertungen und Prognosen

Bei den Varianten mit wechselnden Partnern bleiben K.-o.-Turniere ausgeschlossen.

Die bisherigen Anforderungen an Partnerwechsel, Gegnerwechsel, Freilose, wiederkehrende Viererkonstellationen und die Qualität der Paarungen bleiben erhalten.

Dokumentiere mathematisch nicht vollständig erfüllbare Konstellationen und definiere nachvollziehbare Prioritäten für notwendige Kompromisse.

Verändere etablierte Wertungs- und Paarungsregeln nicht stillschweigend.

---

# 7. Version 1.1.4 – Zentrales Anmeldesystem

Geplant. Noch keine Entwicklungsfreigabe.

## 7.1 Architektur

Entwickle ein gemeinsames Anmeldesystem für unterschiedliche Veranstaltungsarten.

Ein Turnier, das gleichzeitig im Vereinskalender angezeigt wird, besitzt genau eine gemeinsame Anmeldeliste.

Plane folgende Anmeldeeinheiten:

| Veranstaltungsart | Anmeldeeinheit |
|---|---|
| Einzelturnier | Einzelspieler |
| Chess960 | Einzelspieler |
| Monster-DYP | Einzelspieler |
| Random Tandem | Einzelspieler |
| Tandem mit festen Partnern | Zweierteam |
| Mannschaftsturnier | Mannschaft |
| Allgemeiner Kalendertermin | Person |
| Vereinsfeier | Person mit optionalen Begleitpersonen |
| Mitgliederveranstaltung | Mitglied |

Das Datenmodell muss unterschiedliche Anmeldeeinheiten und entsprechende Teilnehmerlimits von Anfang an unterstützen.

Eine Voranmeldung und die tatsächliche Turnierteilnahme sind getrennte Zustände.

Vermeide eine unnötige Vermischung von:

- Veranstaltungsanmeldungen
- Spielerbestand
- Mitgliederverwaltung
- Turnierteilnehmern
- Joomla-Benutzerkonten

## 7.2 Konfiguration pro Veranstaltung

Folgende Einstellungen sollen vorgesehen werden:

- Anmeldung aktiviert oder deaktiviert
- Beginn der Anmeldung
- Anmeldeschluss einschließlich Uhrzeit
- Maximale Teilnehmerzahl
- Unbegrenzte Teilnehmerzahl
- Warteliste aktiviert oder deaktiviert
- Manuelle oder automatische Freigabe
- E-Mail-Verifikation
- Öffentliche Anzeige bestätigter Teilnehmer
- Öffentliche Anzeige der Warteliste
- Öffentliche Anzeige der Teilnehmerzahlen
- Zulässige Teilnehmergruppen
- Begleitpersonen, soweit anwendbar
- Optionales automatisches Nachrücken
- Konfigurierbare Benachrichtigungen

Die Konfiguration soll auch in geeigneten Turnier- und Veranstaltungsvorlagen gespeichert werden können.

Die Anmeldung ist bei neuen Veranstaltungen zunächst optional und nicht automatisch aktiviert.

## 7.3 Anmeldestatus

Berücksichtige mindestens folgende Zustände:

- E-Mail unbestätigt
- Prüfung ausstehend
- Bestätigt
- Warteliste
- Abgelehnt
- Zurückgezogen
- Abgelaufen

Die Übernahme in eine tatsächliche Turnierstartliste und die Anwesenheit sollen zusätzlich nachvollziehbar sein.

Teilnehmerlimits müssen auch bei gleichzeitigen Anmeldungen zuverlässig eingehalten werden.

Unbestätigte E-Mail-Anmeldungen dürfen keine Teilnehmerplätze blockieren.

Die Reihenfolge einer Warteliste muss eindeutig und nachvollziehbar sein.

## 7.4 E-Mail-Verifikation

Die E-Mail-Verifikation muss optional sein, standardmäßig jedoch aktiviert werden.

Sie soll global konfigurierbar und pro Veranstaltung überschreibbar sein.

Verwende die native Joomla-Mailinfrastruktur und die bereits in Joomla hinterlegte Versandkonfiguration.

Es sollen keine zusätzlichen Mailserver, kostenpflichtigen Dienste oder separaten SMTP-Zugangsdaten innerhalb von MateMate Chess erforderlich sein.

Vorgesehener Ablauf:

1. Teilnehmer übermittelt die Anmeldung.
2. Die Anmeldung erhält den Status „E-Mail unbestätigt“.
3. MateMate Chess erzeugt einen sicheren, zeitlich begrenzten Bestätigungslink.
4. Joomla versendet die Bestätigungs-E-Mail.
5. Der Teilnehmer öffnet die Bestätigungsseite und bestätigt seine Anmeldung.
6. Die Anmeldung gelangt zur manuellen Prüfung oder zur konfigurierten automatischen Freigabe.
7. Der Teilnehmer erhält eine entsprechende Rückmeldung.

Standardgültigkeit eines Verifikationslinks sind 24 Stunden.

Berücksichtige:

- Kryptografisch sichere Zufallstoken
- Ausschließlich gehashte Speicherung der Token
- Zeitliche Begrenzung
- Einmalige Verwendbarkeit
- Erneuter Versand
- Schutz vor massenhaftem Versand
- Schutz vor automatisiertem Spam
- Sichere Behandlung abgelaufener Links
- Schutz vor unbeabsichtigter Bestätigung durch automatische E-Mail-Linkscanner
- Sichere Möglichkeit zur eigenständigen Abmeldung
- Keine Offenlegung vorhandener Spieler-, Mitglieder- oder E-Mail-Datensätze
- Verständliche Behandlung fehlgeschlagener Mailzustellung

Ein bloßer GET-Aufruf durch einen E-Mail-Linkscanner darf keine verbindliche Bestätigung oder Abmeldung auslösen.

Bei deaktivierter Verifikation soll die Anmeldung direkt zur manuellen Prüfung gelangen können.

Die grundlegende Verifikation muss ohne zwingenden Cronjob funktionieren.

Für den Testbetrieb soll ein konfigurierbarer Testmail-Modus vorgesehen werden, der Nachrichten ausschließlich an eine definierte Testadresse umleitet.

## 7.5 Berechtigungen

Verwende das bestehende Rollen- und Berechtigungssystem.

Berücksichtige unter anderem:

- Administrator
- Spielleiter
- Turnierleiter
- Jugendwart
- Kalenderredakteure
- Weitere bereits berechtigte Vereinsverantwortliche

Berechtigungen sollen sich auf die jeweils zulässigen Veranstaltungen und Zuständigkeitsbereiche beschränken.

Eine neue Joomla-Benutzergruppe soll nur eingeführt werden, wenn dies technisch zwingend erforderlich ist.

---

# 8. Version 1.1.5 – Öffentliche Turnieranmeldungen

Geplant. Noch keine Entwicklungsfreigabe.

## 8.1 Anmeldung ohne Joomla-Konto

Eine Anmeldung muss grundsätzlich ohne Joomla-Benutzerkonto möglich sein.

Unterstütze:

- Vereinsmitglieder
- Bereits vorhandene Spieler
- Gastspieler mit DSB-Eintrag
- Gastspieler mit FIDE-Eintrag
- Gastspieler ohne DSB- oder FIDE-Eintrag

Ein bereits angemeldeter Joomla-Benutzer mit eindeutig verknüpftem Spielerprofil kann vorhandene Angaben übernehmen.

## 8.2 Anmeldeformular

Plane folgende Felder:

- Vorname
- Nachname
- E-Mail-Adresse
- Geburtsdatum
- Verein
- DSB-Identifikationsmerkmal, soweit vorhanden
- FIDE-ID, soweit vorhanden

Das Geburtsdatum wird im deutschen Format **TT.MM.JJJJ** eingegeben und angezeigt.

Die interne Speicherung erfolgt in einem geeigneten einheitlichen Datumsformat.

Geburtsdatum und Verein sollen grundsätzlich optional sein. Das Geburtsdatum kann bei geeigneten Veranstaltungen verpflichtend gemacht werden.

Die Angabe eines Vereins dient ausschließlich als zusätzliche Identifikationshilfe bei der Suche in externen Datenbeständen und darf keine vorhandene Vereinszugehörigkeit automatisch überschreiben.

## 8.3 Spielerzuordnung

Berücksichtige bei der Suche und Zuordnung:

- Bestehende interne Spielerprofile
- Bestehende Mitgliederdatensätze
- DSB-Kataloge
- FIDE-Kataloge
- Vor- und Nachname
- Geburtsjahr oder Geburtsdatum
- Vereinsangabe
- Vorhandene eindeutige Identifikationsmerkmale

Verwende das bestehende Katalog- und Importsystem.

Die öffentliche Anmeldung darf keinen unkontrollierten Zugriff auf interne Mitglieder-, Kontakt- oder Geburtsdaten ermöglichen.

Eine bestätigte E-Mail-Adresse allein gilt nicht als Nachweis der Identität eines bestimmten Schachspielers.

Verhindere die versehentliche Erzeugung von Spielerduplikaten und ermögliche bei unklaren Treffern eine manuelle Zuordnung durch Berechtigte.

## 8.4 Übernahme des Geburtsdatums

Ein selbst angegebenes Geburtsdatum muss nach Prüfung in das Spielerprofil übernommen werden können.

| Ausgangslage | Verhalten |
|---|---|
| Kein Geburtsdatum vorhanden | Übernahme nach Bestätigung möglich |
| Nur Geburtsjahr vorhanden | Ergänzung zum vollständigen Datum möglich |
| Identisches Datum vorhanden | Keine Änderung |
| Abweichendes Datum vorhanden | Konflikthinweis und manuelle Entscheidung |
| Neuer Spieler | Übernahme bei Profilanlage möglich |

Eine öffentliche Anmeldung darf niemals ungeprüft bestehende Spielerstammdaten überschreiben.

Die vorhandene einheitliche Altersklassenberechnung bleibt erhalten.

## 8.5 Öffentliche Teilnehmer- und Wartelisten

Bestätigte Teilnehmer und Warteliste müssen unabhängig voneinander öffentlich angezeigt werden können.

Dabei sind folgende Anzeigen vorgesehen:

- Maximale Teilnehmerzahl
- Anzahl bestätigter Anmeldungen
- Anzahl freier Plätze
- Anzahl der Wartenden
- Anmeldeschluss
- Anmeldestatus
- Öffentliche Teilnehmerliste
- Öffentliche Warteliste

Die bestätigte Teilnehmerliste eines Schachturniers wird standardmäßig absteigend nach der tatsächlich für dieses Turnier relevanten Wertungszahl sortiert.

Verwende hierzu die bestehende Wertungs- und Setzlistenlogik.

Die Warteliste wird hingegen nach der maßgeblichen zeitlichen Reihenfolge der gültigen Anmeldungen sortiert. Eine höhere Wertungszahl darf keine bevorzugte Wartelistenposition erzeugen.

Noch nicht geprüfte oder unbestätigte Anmeldungen dürfen nicht öffentlich angezeigt werden.

Geburtsdaten, E-Mail-Adressen, Telefonnummern und sonstige private Kontaktdaten dürfen nicht Bestandteil öffentlicher Anmeldelisten sein.

Bestehende Datenschutz- und Jugendregeln sind zu beachten.

## 8.6 Verwaltung durch die Turnierleitung

Plane einen zusätzlichen Verwaltungsbereich „Voranmeldungen“ innerhalb der Turnierleiteransicht.

Unterstütze:

- Prüfung eingegangener Anmeldungen
- Bestätigung
- Ablehnung
- Wartelistenverwaltung
- Nachrücken
- Manuelle Zuordnung zu Spielern
- Übernahme des Geburtsdatums
- Prüfung möglicher Duplikate
- Manuelle Anmeldung durch Berechtigte
- Anwesenheitskontrolle
- Einzelne oder gemeinsame Übernahme bestätigter Spieler in die Startliste

Eine bestätigte Voranmeldung darf nicht automatisch dazu führen, dass ein abwesender Spieler ausgelost wird.

Für durch öffentliche Anmeldungen neu erzeugte Gastspieler gelten die in Abschnitt 4.2 vorgesehenen restriktiven Standardwerte für Gastspieler (Verzeichnis und Rangliste aus).

---

# 9. Version 1.1.6 – Allgemeine Veranstaltungsanmeldungen

Geplant. Noch keine Entwicklungsfreigabe.

Das zentrale Anmeldesystem wird auch für allgemeine Kalendertermine nutzbar gemacht.

Beispiele:

- Vereinsfeiern
- Weihnachtsfeiern
- Jahreshauptversammlungen
- Jugendveranstaltungen
- Training
- Vereinsausflüge
- Sonstige Veranstaltungen

Unterstütze:

- Öffentliche Anmeldung
- Mitgliederbeschränkung
- Teilnehmerlimits
- Wartelisten
- Manuelle Freigabe
- E-Mail-Verifikation
- Optional öffentliche Namenslisten
- Alternativ ausschließlich öffentliche Teilnehmerzahlen
- Begleitpersonen
- Anwesenheitskontrolle
- Veranstaltungsvorlagen

Begleitpersonen müssen bei entsprechenden Teilnehmerlimits berücksichtigt werden.

### Strikte Trennung vom Spielerbestand

Eine Anmeldung zu einer allgemeinen Veranstaltung darf unter keinen Umständen automatisch einen neuen Spielerdatensatz oder eine Vereinsmitgliedschaft erzeugen.

Dies gilt auch dann, wenn die Person ihren vollständigen Namen, ihr Geburtsdatum oder ihre E-Mail-Adresse angegeben hat.

Eine Verknüpfung mit einem bereits bekannten Spieler oder Mitglied ist möglich, sofern sie zulässig und eindeutig ist.

Die Neuanlage eines Spielerprofils aus einer allgemeinen Veranstaltungsanmeldung darf ausschließlich durch eine ausdrückliche Aktion eines entsprechend Berechtigten erfolgen.

Bei Mitgliederversammlungen darf die Anmeldung oder Anwesenheit allein keine automatische Feststellung der Stimmberechtigung bewirken.

---

# 10. Version 1.1.7 – Stabilisierung und Release Candidate

Geplant. Noch keine Entwicklungsfreigabe.

Diese Version dient der vollständigen Integration und Stabilisierung.

Es sollen möglichst keine größeren neuen Funktionsbereiche mehr aufgenommen werden.

Schwerpunkte:

- Vollständige Regressionstests
- Installations- und Migrationstests
- Berechtigungsprüfungen
- Datenschutzprüfung
- Schutz gegen Anmeldemissbrauch
- E-Mail-Zustellung und Fehlerbehandlung
- Prüfung von Teilnehmerlimits und gleichzeitigen Anmeldungen
- Prüfung der Kalenderintegration
- Prüfung sämtlicher neuer Turnierformate
- Prüfung der Feinwertungen
- Prüfung der Mannschaftsaufstellungen
- Prüfung der Farbverteilungen
- Prüfung der Tandemvarianten
- Prüfung der Frontenddarstellung
- Prüfung der Beameransicht
- Dokumentation
- Performance und Datenbankzugriffe
- Abschließende technische Bereinigung

Für 1.2.0 ist insbesondere der direkte Updatepfad von einer unveränderten produktiven Installation von 1.1.0 zu prüfen.

---

# 11. Version 1.2.0 – Stable

Die finale Version soll die zuvor beschriebenen Funktionsbereiche vollständig integriert enthalten.

## Zuordnung der Arbeitspakete

| Stufe | GitHub-Issues |
|---|---|
| 1.1.1 | #111 und #112 |
| 1.1.2 | #45, #47, #52 und #121 |
| 1.1.3 | #46, #48, #49, #50 und #113 |
| 1.1.4 | #114 und #115 |
| 1.1.5 | #116 |
| 1.1.6 | #117 |
| 1.1.7 | #118 |
| 1.2.0 | #119 |

Die noch laufende praktische Abnahme von 1.1.0 in #94 bleibt unabhängig. Die konkrete Ligaentscheidung #53 ist außerhalb der Roadmap. Die Sammelplanung ersetzt keine Einzelabnahme.
