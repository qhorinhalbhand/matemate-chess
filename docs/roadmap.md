# MateMate Chess · Roadmap bis 2.0.0

## 1.1.0-rc.8 · Vereinsmannschaften und Terminplanung

[Meine Mannschaften](mannschaften118.md) ermöglicht die Erfassung eines Saisonspielplans direkt im Frontend. Der [Vereinskalender](kalender118.md) trennt den allgemeinen Kalender von gefilterten Joomla-Menüs und blättert standardmäßig nach zwölf Terminen. Die [Planungshilfe](spielplan118.md) unterstützt Runden über Mitternacht.

[Installation](updates.md) · [Praktische Prüfung](abnahme-118.md) · [Prüfprotokoll](tests-1.1.0-rc.8.md) · [Rechte](rechte110.md). Ausschließlich Vorabversion. Produktiv bleibt 1.0.7.

Die Vereinsorganisation ersetzt in 1.1.0 den erweiterten Ligabetrieb. Verbandsmeldungen, NRW-Ranglisten, Kaderregeln, Nominierungen, Einsatzprüfung und interne Freigaben sind deaktiviert. Code und historische Daten bleiben erhalten. Die Reaktivierung hat keinen verbindlichen Meilenstein. Mannschaftsturniere als eigenes Turnierformat bleiben in der Planung. RC8 schließt die funktionale Entwicklung für 1.1.0 ab. RC9 kommt nur zur Stabilisierung und Abnahme infrage.

## 1.1.0-rc.7 · Bisheriger Stand

[Mitgliederkartei](mitgliederdaten117.md) mit zeitbezogener Spielberechtigung, [Kassenwart und P01–P17](rechte110.md), [Kalenderfilter, Farben und Quellenprüfung](kalender117.md) sowie überarbeitete Turniererstellung. [Abnahme](abnahme-117.md) und [Prüfprotokoll](tests-1.1.0-rc.7.md) gehören zu #94 und #108. Die praktische Freigabe steht aus. Produktiv bleibt 1.0.7.

Ab RC8 keine neuen Funktionen für 1.1.0. RC9 bleibt Korrekturen, Sicherheit, Datenintegrität, Performance, Migration und Abnahme vorbehalten. Vor Stable die Vereinsprüfung einschließlich #104 und #106 abschließen. Die Arbeiten #24, #26 und #28–33 folgen nach Stable, kritische Fehler sofort behandeln.

Für 1.1.1 Rückmeldungen zur Kartei auswerten und Fehler beheben. Für eine spätere Minor-Version zentrale Beitragssätze mit Gültigkeitsintervallen vor Prognosen und aggregierten Jahresübersichten prüfen. Mitgliederentwicklung und Jubiläen benötigen verlässliche Eintritts- und Unterbrechungsdaten. Keine Bankdaten, Buchhaltung, Zahlungsabwicklung oder Mahnungen.

## 1.1.0 · Sechs Prüfschritte

[Abnahmekriterien und Folgeplanung](auftrag-110.md) · [Fortschritt #94](https://github.com/qhorinhalbhand/matemate-chess/issues/94) · [Rollen](rechte110.md)

1. RC1 umfasst Rechte, Stammdaten, Kataloge, Sicherung und Transfer (#34, #35).
2. [RC2](tests-1.1.0-rc.2.md) korrigiert RC1-Befunde und ergänzt Wertungs- und Turniervorlagen, Kalender, Modul und ICS (#51, #36–38, #43).
3. [RC3](tests-1.1.0-rc.3.md) ergänzt die [interne Mannschaftsorganisation](mannschaften-113.md), Saisonlinks und die überarbeiteten Kalender- und Turnierformulare (#38, #44, #94, #97, #98). Mannschaftsturniere bleiben bei 1.2.0, Ligen bei 1.3.0.
4. [RC4](praxis-114.md) ergänzt Chess960-Stellungen, Rücktritt, PDF und TRF (#40–42) sowie die RC3-Korrekturen an Formularen, Rechten und Mannschaftsplanung (#97, #98).
5. [RC5](abnahme-115.md) integriert automatische Chess960-Freigaben, Beamer, Vor-Ort-Anmeldung und die [Gesamtprüfung](tests-1.1.0-rc.5.md) einschließlich Upgradefolge, Datenintegrität, Berechtigungen und Last (#40–42, #44, #94). Die praktische Freigabe für Stable steht aus.
6. [RC6](abnahme-116.md) ergänzt Kalender- und Eröffnungspraxis aus der RC5-Abnahme (#36–38, #43, #44, #106). [Tests](tests-1.1.0-rc.6.md) und Betreiberfreigabe bleiben getrennt.

Der direkte Upgradepfad von 1.0.7 bleibt bis 1.1.0 Stable verpflichtend. Frühere Abschnittsangaben werden durch diese Reihenfolge konkretisiert.

## [1.0.7 Stable](releases/1.0.7.md) · Praxisoptimierungen

[Meilenstein 12](https://github.com/qhorinhalbhand/matemate-chess/milestone/12) umfasst die Beameroptimierung, Organisation und Turnierkorrekturen sowie die Chess960-Startwerte. Die [Veranstaltungsorte](venues107.md) aus Abschnitt C von 1.1.0 stehen bereits für Turniere und Serien zur Verfügung.

Für 1.1.0 in A/B und F Verzeichnis, interne Notizen mit Zugriffsschutz, Adresskopien und Migrationsstatus bei Sicherung, Wiederherstellung und Datenaustausch berücksichtigen. Abschnitt C verwendet dieselben Stammdaten und die vorhandene Adressvalidierung. [#37](https://github.com/qhorinhalbhand/matemate-chess/issues/37) bleibt für Kategorien, Heimvorgabe, Treffpunkte, Kartenlink und Kalenderintegration offen. Später auch für Mannschaften, Spieltage, Ausschreibungen und Kalenderexport nutzen. Keine zweite Ortsverwaltung anlegen.

## 1.0.6 Stable · Turnierpraxis und Saalanzeige

Der [Meilenstein 1.0.6](https://github.com/qhorinhalbhand/matemate-chess/milestone/11) umfasst auch [Anfangswertungen](initial106.md), [Zeitplanung und Preise](planner106.md) sowie die Siegerehrung. [Ab Stable gilt ausschließlich MySQL](platform.md). Die Zwischenversion folgt dem gewünschten Schema 1.0.x und ist wegen des erweiterten Funktionsumfangs eine Ausnahme von der bisherigen Patch-Planung. Die übrigen Meilensteine behalten ihre Nummern.

- [#86](https://github.com/qhorinhalbhand/matemate-chess/issues/86) Runden und Besetzungen, [#87](https://github.com/qhorinhalbhand/matemate-chess/issues/87) manuelle Punkte.
- [#88](https://github.com/qhorinhalbhand/matemate-chess/issues/88) Schweizer Brettvergabe und historische Punkte, [#89](https://github.com/qhorinhalbhand/matemate-chess/issues/89) Beamer, [#90](https://github.com/qhorinhalbhand/matemate-chess/issues/90) Ersatzwertungen.

Abnahme anhand des [Prüfprotokolls](tests-1.0.6.md). Die spätere Datensicherung muss auch die neuen Felder erhalten. Strenges Schweizer System mitsamt dem Ausnahmeverfahren nach C.04.2 § 4.4 bleibt Teil der späteren Regelentwicklung (#61 und #62).

## [1.0.5](releases/1.0.5.md) · Layoutkorrektur

Responsive Teilnehmerfilter und Breitenprüfung des Spielerbestands. Die [Geometrieprüfungen](tests-1.0.5.md) ergänzen die bestehenden Funktionstests. Die weitere Versionsplanung bleibt unverändert.

## [1.0.4 Stable](releases/1.0.4.md) · Spielerfilter und Altersklassen

[Aufgabe #39](https://github.com/qhorinhalbhand/matemate-chess/issues/39) · [Meilenstein](https://github.com/qhorinhalbhand/matemate-chess/milestone/10)

Aus 1.1.0 vorgezogen sind die Teilnehmerauswahl mit dauerhafter Mehrfachauswahl innerhalb der Ansicht, Live-Filter und einheitliche Altersklassen. Die Datenübernahme bleibt in 1.1.0.

## [1.0.3 Stable](releases/1.0.3.md) · Plattform und Kompatibilität

[Plattformfreigabe #81](https://github.com/qhorinhalbhand/matemate-chess/issues/81) · [Meilenstein](https://github.com/qhorinhalbhand/matemate-chess/milestone/9). Die [neue Plattform](platform.md) gilt ab 1.0.3. Wartung in #33 und #66, Perspektive Joomla 7 und spätere PHP-Versionen in #65. Die Funktionsplanung bis 2.0.0 bleibt erhalten.

## 1.0.2 · SQL-Kompatibilitäts-Hotfix

Ab [1.0.2](releases/1.0.2.md) gilt für die weitere Entwicklung ausschließlich Joomla 6 ab 6.2.2. Die [Profilprüfung](tests-1.0.2.md) auf MySQL bleibt Teil der CI. Alle bisherigen Planungen ab 1.1.0 und offenen Abnahmen aus 1.0.1 bleiben erhalten.

[Milestone 1.0.2](https://github.com/qhorinhalbhand/matemate-chess/milestone/8) · [Issue #79](https://github.com/qhorinhalbhand/matemate-chess/issues/79)

Vorgänger · [1.0.1 Stable](releases/1.0.1.md) · [Prüfprotokoll und offene Abnahmen](tests-1.0.1.md). Weitere Ziele ohne feste Termine.

[Plan für 1.0.1 und Backend-Anzeige](planung-1.0.1.md) · [Offene Punkte aus RC4 und 1.0.0](restarbeiten.md)

[Detailplan 1.1.0](planung-1.1.0.md) · [OpenSkill-Datenprüfung](planung-openskill.md) · [Aufwand, Abhängigkeiten, Profilbilder und Daueraufgaben](planung-aufwand.md)

Sicherheitsprobleme, Risiken für die Datenintegrität und kritische Funktionsfehler haben versionsübergreifend Vorrang. Die Entwicklung konzentriert sich auf den Schachbetrieb. Beitragsverwaltung und Buchhaltung bleiben außerhalb des Projekts.

## 1.0.1 · Stabilisierung und Praxiserfahrungen

Profile, Sortierung, Vereinsimport, Offizielle, Voranmeldung, Korrekturen, Notfalllöschung, Vorabprognosen und rollierende Anzeige sind enthalten. Praxiserfahrungen, standortbezogene Freigabe und breitere Abnahme bleiben gesondert nachzuweisen. Historische Verweise gelöschter Turniere nach 2.0.0 prüfen ([#77](https://github.com/qhorinhalbhand/matemate-chess/issues/77)).

## 1.1.0 · Datenverwaltung und Vereinsorganisation

[Anforderungen an Datenübernahme, Vereinskalender und Chess960](planung-1.1.0.md)

- Spieler, vollständige Turniere und Turnierserien jeweils exportieren und wieder importieren. Komponentendaten sichern und wiederherstellen.
- Teilnehmerlisten, Setzlisten, Paarungen, Ranglisten, Abschlusstabellen und Preisvergaben als PDF mit Vereinsbranding ausgeben. TRF-Export ergänzen.
- Vereinskalender und Terminverwaltung einführen. ICS-Export erweitern und Änderungen in externen Kalendern praktisch überprüfen.
- Chess960 um zufällige Ausgangsstellungen erweitern.

## 1.2.0 · Turnierformate

- Gruppen mit anschließender Finalrunde oder K.-o.-Phase, Mannschaftsblitz und reguläre Mannschaftsschachturniere ermöglichen.
- K.-o.-Duelle, Qualifikationsstichkämpfe und weitere Phasenkombinationen vervollständigen. Trostrunden automatisch synchronisieren. Double Elimination für feste Tandemteams mit beiden Finalvarianten praktisch abnehmen.
- Bei Monster-DYP Partner und Gegner besser verteilen, die Paarungssuche beschleunigen und vermeidbare Abbrüche reduzieren. Weitere Whist-Konstruktionen und Feldgrößen unterstützen. Paarungsentscheidungen detaillierter protokollieren.
- Eigene Wertungsvorlagen verwalten, bearbeiten und löschen. Spielersperren und administrative Wertungen einführen. Gespieltes Ergebnis und Verwaltungsentscheidung getrennt dokumentieren.

Maßstab für die Paarungssuche sind Regelkonformität, Zuverlässigkeit, Laufzeit und messbare Qualität. Ein globales Optimum nur verfolgen, wenn Aufwand und Rechenzeit vertretbar sind. Bei wechselnden Partnern bleiben Ausscheidungsphasen ausgeschlossen.

## 1.3.0 · Spieltage, Ressourcen und Profile

- Abschlusskommentare für Turniere vorsehen. Kader, Ligen, Tabellen, Staffelentscheidungen und ligaspezifische Abschlusskommentare ohne Versionsbindung zurückstellen.
- Mannschaftstermine mit dem Vereinskalender verknüpfen. Spieltage und Ressourcen planen, bedingte Termine nach Ergebnissen und Korrekturen aktualisieren, Konflikte früher erkennen und den Spielplanassistenten verbessern.
- [Spielerprofilbilder](planung-aufwand.md#spielerprofilbilder-für-130) unter Berücksichtigung der Sichtbarkeit des jeweiligen Profils einführen.

## 1.4.0 · Statistiken, Analysen und Schnittstellen

- [OpenSkill-Gewinnprognosen](planung-openskill.md) untersuchen. Die ab 1.0.1 prospektiv erfassten Daten getrennt von historischen Rekonstruktionen auswerten. Turnierübergreifend die Qualität der Tandempaarungen sowie Partner- und Gegnerverteilungen auswerten.
- Spieler-, Turnier- und Disziplinstatistiken erweitern. Historische Partien nur bei belastbaren Angaben genauer zuordnen.
- Möglichkeiten des aktuellen DSB-Wertungsportals und geeigneter DWZ-Exporte prüfen. Anbindungen umsetzen, soweit Technik und Zugriffsrechte es erlauben.
- Den bestehenden strengen Regelmodus anhand dokumentierter Regelstände weiter absichern und vervollständigen.

## 1.5.0 · Regelkonformität und Paarungsengine

- FIDE-Feinwertungskatalog vervollständigen. Mehrstufige Bedenkzeiten, Rückzüge, weitere regelgebundene Turnierformate und Stichkämpfe unterstützen. Schiedsrichterentscheidungen dokumentieren und Ausschreibungen automatisch erstellen.
- Bei ausreichendem Entwicklungsstand vollständiges FIDE-Dutch mit den zugehörigen Beschleunigungsverfahren integrieren. WebAssembly aus möglichst unverändertem bbpPairings-C++, eine native PHP-Portierung oder eine andere geeignete Lösung bleiben offen.
- Shared Hosting, reproduzierbare Vergleiche mit der Referenz und sichere serverseitige Prüfung berücksichtigen. Vereins-Swiss bleibt unabhängig verfügbar. Bis zur Validierung bleibt strenges Swiss deaktiviert, ohne stillen Rückfall auf Vereinsregeln.

## 2.0.0 · Professionalisierung

- Falls nötig die Dutch-Integration abschließen. Schnittstellen, Rechte und Datenschutz für Chess-Results.com prüfen und eine Anbindung bei Eignung umsetzen.
- Voraussetzungen einer möglichen späteren offiziellen FIDE-Anerkennung vorbereiten. Regelunterstützung, Anerkennung der Software und offizielle Turnierwertung bleiben getrennte Fragen.
- Kompatibilitäts- und Abnahmetests erweitern, ein unabhängiges Sicherheitsaudit nach organisatorischer und technischer Möglichkeit durchführen. Architektur und Funktionsumfang bei nachgewiesenem Bedarf verbessern.

2.0.0 ist ein langfristiger Planungsmeilenstein. Bleiben die Änderungen abwärtskompatibel, richtet sich die tatsächliche Versionsnummer weiterhin nach SemVer.

## Versionierung und Veröffentlichung

Es gilt [SemVer 2.0.0](https://semver.org/lang/de/). Inkompatible Änderungen der öffentlichen Schnittstellen erfordern eine Major-Version. Neue abwärtskompatible Funktionen gehören in Minor-Versionen. Patches enthalten kompatible Fehler- und Sicherheitskorrekturen sowie kleine Verbesserungen bestehender Abläufe. Erforderliche Datenbankänderungen erhalten versionierte Migrationen.

Beispiel für die Reihenfolge im Releasezyklus

**1.0.0 Stable → 1.0.1-rc.1 → 1.0.1 Stable → 1.1.0-rc.1 → 1.1.0-rc.2 → 1.1.0 Stable**

„Stable“ kennzeichnet den Status. Die technische Version lautet etwa `1.1.0`. Der [Stable-Kanal](https://qhorinhalbhand.github.io/matemate-chess/updates/stable.xml) bietet stabile Versionen an, der [RC-Kanal](https://qhorinhalbhand.github.io/matemate-chess/updates/rc.xml) zusätzlich Release Candidates. Beibehalten werden GitHub Actions, automatisierter Paketbau und Release-Entwurf, ausdrückliche Freigabe, unveränderliche Releases, SHA-256-Prüfung und [Update-Schutz](updates.md). Die Ausnahme für laufende Turniere darf inkompatible Datenbestände nicht übergehen.

Test- und Produktivinstallationen bleiben getrennt. Bestehende Daten, Berechtigungen, abgeschlossene Turniere und Wertungshistorien sind bei Updates zu erhalten. Praktische Tests erfolgen auf getrennten Systemen mit künstlichen Daten.

## Fortschritt auf GitHub

[Milestones](https://github.com/qhorinhalbhand/matemate-chess/milestones) bündeln die [Aufgaben](https://github.com/qhorinhalbhand/matemate-chess/issues) nach Zielversion. Für Pflege und Abnahme gilt der [Planungsprozess](planung-github.md). Der Versionsplan bleibt bis zur jeweiligen Freigabe vorläufig.

## Bisherige Veröffentlichungen

[RC1](tests-rc1.md) · [RC2](tests-rc2.md) · [RC3](tests-rc3.md) · [RC4](tests-rc4.md) · [1.0.0 Stable](tests-1.0.0.md)

Die [ursprünglichen RC-Anforderungen](rc1-anforderungen.md), Beta-Spezifikationen und früheren Testberichte dokumentieren ihren jeweiligen Stand. Für den aktuellen Betrieb gelten [Vereinshandbuch](guide.md) und [technische Dokumentation](technical.md).
