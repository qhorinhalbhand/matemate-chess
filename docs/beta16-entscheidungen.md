# Beta 16 – Fachliche Entscheidungen

| Thema | Umsetzung in der Beta |
| --- | --- |
| Teilnahmebonus bei Streichresultaten | Der Bonus bleibt bei nachgewiesener Teilnahme erhalten. Standardwert 0. Das entspricht dem Vorschlag aus Issue #2 und der Übergabe. Die fachliche Bestätigung steht aus. |
| Teilnahme | In der offiziellen Endtabelle platzierte Personen zählen, wenn ein Ergebnis, ein zugeteiltes Freilos oder ein kampfloser Sieg ihre Teilnahme belegt. Reine Anmeldung, kampflose Niederlage und beidseitiges Nichtantreten allein reichen nicht. Bei einer gewerteten Tandembegegnung zählen alle vier zugeordneten Spieler. |
| Gleichstände | Die Einzelwertung übernimmt die offiziellen Platznummern des jeweiligen Turniers. Bei Teamwertungen erhalten beide Partner dieselbe Platznummer. Bei gleicher Serienpunktzahl wird der Rang geteilt, zum Beispiel 1, 1, 3. Die Spieler-ID stabilisiert die Anzeigereihenfolge. |
| Mehrfachteilnahmen | Ein Turnier ist je Serie nur einmal verknüpfbar. Eine Person erhält je Turnier höchstens eine Wertung. Falls Altbestände dieselbe Person mehrfach in einer Endtabelle führen, gilt ihre beste Platzierung. Verschiedene Serien dürfen dasselbe Turnier auswerten. |
| Serienabschluss | Serien bleiben bearbeitbar. Die Veröffentlichung lässt sich zurücknehmen. Zeitpunkt, Befugnisse und Auswirkungen eines endgültigen Serienabschlusses bleiben fachlich offen. |
| Platzierungspunkte | Jedes Turnier nutzt dieselbe konfigurierbare, nicht ansteigende Liste ganzzahliger Platzierungspunkte. Der letzte Wert gilt ab der letzten angegebenen Platznummer. Eine alternative Normalisierung nach gespielten Partien bleibt offen. |
| Veröffentlichung | Öffentlich zählen veröffentlichte und abgeschlossene Turniere einschließlich veröffentlichter Archivturniere. Nach einer Änderung der Veröffentlichungsfreigabe wird die öffentliche Tabelle beim nächsten Aufruf neu berechnet. Ab Beta 16.1 zeigt die Serientabelle für alle Spieler den bei der Turnierteilnahme gespeicherten Vor- und Nachnamen. Die Einstellung „Nur Kampfname“ gilt weiterhin für das jeweilige Einzelturnier. |
| Verknüpfungen | Laufende oder geplante Turniere können verknüpft werden und belegen einen Platz im Plan. Bei expliziter Löschung eines unfertigen Einzelturniers über den bisherigen Löschvorgang entfällt dessen Zuordnung automatisch. Wertungsdaten abgeschlossener Turniere werden weiter durch die bestehende Sperre geschützt. |

[Spezifikation](superpowers/specs/2026-12-07-beta16-series.md) · [Issue #2](https://github.com/qhorinhalbhand/tandem_chess/issues/2)
