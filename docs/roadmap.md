# MateMate Chess · Roadmap bis 2.0.0

## 1.1.0 Stable · Funktionsumfang abgeschlossen

[Neuerungen gegenüber 1.0.7](releases/1.1.0.de.md) · [Abnahme](abnahme-110.md) · [Tests](tests-1.1.0.md) · [Planungsarchiv](planung-1.1.0.md)

Veröffentlicht sind die optionale Kartei, Rollen, interne Mannschaftsplanung, Vereinskalender, Chess960, Turnierwerkzeuge und Datenaustausch. Grenzen einzelner Formate siehe [Datenmatrix](datenverwaltung-110.md). Die Vereinsprüfung [#94](https://github.com/qhorinhalbhand/matemate-chess/issues/94) bleibt vom technischen Abschluss getrennt.

Für spätere Versionen Rückmeldungen zur Kartei, Beitragssätze mit Gültigkeit und aggregierte Jahresübersichten prüfen. Keine Buchhaltung oder Bankdaten. Vollständiger Ligabetrieb, Verbandsmeldungen, Festspielregeln und Protestverfahren sind ohne feste Zielversion zurückgestellt. Die Produktentscheidung bleibt offen. Mannschaftsturniere sind davon unabhängig.

## Testreihe für 1.2.0

[Detailplan, Abhängigkeiten und Abnahmekriterien](planung-1.2.0.md)

1. [1.1.1](releases/1.1.1.md) · Kalenderintegration und getrennte Spielersichtbarkeit praktisch bestätigt (#111, #112)
2. [1.1.2 · Gruppen, erweiterte Ausscheidungsphasen und Spielereditor](abnahme-1.1.2.md) · Testversion
3. [1.1.3](entwicklung113.md) · Mannschaftsturniere, Berliner Wertung, Sitzpläne, Tandem, Whist, schnelle Turnierleitung, Beamer, Navigation, Kalenderdokumente und öffentliche Mannschaftsseiten
4. [1.1.4](entwicklung114.md) · Frontend-Aufnahme, Mannschaftseditor, Spielerpool, Kampfnamen, Teamserien und interne Voranmeldung mit Warteliste und Joomla-Mail. [Vereinsabnahme offen](abnahme-1.1.4.md)
5. 1.1.5 · öffentliche Turniervoranmeldung mit kontrollierter Zuordnung
6. 1.1.6 · Veranstaltungsanmeldung getrennt von Spielerdaten
7. 1.1.7 · Integration, Stabilisierung und letzter Testkandidat

Vor dem nächsten Auftrag die [Abnahme von 1.1.2](abnahme-1.1.2.md) und [offene Kriterien](https://github.com/qhorinhalbhand/matemate-chess/milestone/14) auswerten. Zuletzt offen waren Serien und Preise (#45), Nachrücken und Trostrunden (#47) sowie übergreifende Sperren und administrative Wertungen (#52). Der Spielereditor wurde in 1.1.2 korrigiert (#121).

Abweichend vom üblichen SemVer-Zyklus sind 1.1.1 bis 1.1.7 ausschließlich GitHub-Pre-Releases für Tests. Stable bleibt 1.1.0. Direkter Ausgangspunkt für alle Installationsproben ist 1.1.0. Keine Pflicht zur Übernahme experimenteller Daten. Keine weiteren Stufen ohne Auftrag.

Bis einschließlich 2.0.0 kein Ligabetrieb. Keine Zahlungsanbieter, Startgeldverwaltung, Rechnungen, Quittungen, QR-Tickets oder QR-Check-in. Auch ein manueller Bezahlmarker gehört nicht zu 1.2.0.

## 1.2.0 · Turnierformate und Anmeldungen nach gesonderter Freigabe

- Gruppen mit anschließender Finalrunde oder K.-o.-Phase, Mannschaftsblitz und reguläre Mannschaftsschachturniere ermöglichen.
- K.-o.-Duelle, Qualifikationsstichkämpfe und weitere Phasenkombinationen vervollständigen. Trostrunden automatisch synchronisieren. Double Elimination für feste Tandemteams mit beiden Finalvarianten praktisch abnehmen.
- Bei Monster-DYP Partner und Gegner besser verteilen, die Paarungssuche beschleunigen und vermeidbare Abbrüche reduzieren. Weitere Whist-Konstruktionen und Feldgrößen unterstützen. Paarungsentscheidungen detaillierter protokollieren.
- Eigene Wertungsvorlagen verwalten, bearbeiten und löschen. Spielersperren und administrative Wertungen einführen. Gespieltes Ergebnis und Verwaltungsentscheidung getrennt dokumentieren.

Maßstab für die Paarungssuche sind Regelkonformität, Zuverlässigkeit, Laufzeit und messbare Qualität. Ein globales Optimum nur verfolgen, wenn Aufwand und Rechenzeit vertretbar sind. Bei wechselnden Partnern bleiben Ausscheidungsphasen ausgeschlossen.

## 1.3.0 · Spieltage, Ressourcen und Profile

- Abschlusskommentare für Turniere vorsehen. Kader, Ligen, Tabellen, Staffelentscheidungen und ligaspezifische Abschlusskommentare ohne Versionsbindung zurückstellen.
- Bestehende Kalenderverknüpfung der Mannschaftstermine nutzen. Spieltage und Ressourcen planen, bedingte Termine nach Ergebnissen und Korrekturen aktualisieren, Konflikte früher erkennen und den Spielplanassistenten verbessern.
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

Test- und Produktivinstallationen bleiben getrennt.Bestehende Daten, Berechtigungen, abgeschlossene Turniere und Wertungshistorien sind bei Updates zu erhalten. Praktische Tests erfolgen auf getrennten Systemen mit künstlichen Daten.

## Fortschritt auf GitHub

[Milestones](https://github.com/qhorinhalbhand/matemate-chess/milestones) bündeln die [Aufgaben](https://github.com/qhorinhalbhand/matemate-chess/issues) nach Zielversion. Für Pflege und Abnahme gilt der [Planungsprozess](planung-github.md). Der Versionsplan bleibt bis zur jeweiligen Freigabe vorläufig.

## Bisherige Veröffentlichungen

[RC1](tests-rc1.md) · [RC2](tests-rc2.md) · [RC3](tests-rc3.md) · [RC4](tests-rc4.md) · [1.0.0 Stable](tests-1.0.0.md)

Die [ursprünglichen RC-Anforderungen](rc1-anforderungen.md), Beta-Spezifikationen und früheren Testberichte dokumentieren ihren jeweiligen Stand. Für den aktuellen Betrieb gelten [Vereinshandbuch](guide.md) und [technische Dokumentation](technical.md).
