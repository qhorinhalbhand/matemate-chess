# OpenSkill · Datenprüfung und Analyseplanung für 1.4.0

## Umsetzung mit 1.0.1

MatchForecast sichert beide Chancen beim Anlegen konkreter Paarungen in derselben Transaktion. Bei komplett ausgelosten Spielplänen gilt das auch für spätere Runden. Gewertet gelten eingefrorene Eintrittswerte, ungewertet die Modellstände bei Auslosung ohne Ratingbuchung. Erfasst werden Team-IDs der Spieler, Eingangszustände, Disziplin, Format, Konfiguration, Modellversion und Softwarestand als Paarungsversion. Meldungen und Korrekturen ändern nur die Ergebnisdaten und deren Protokoll. Die Meldezeit ersetzt keine unbekannte Spielzeit. Kampflose Ergebnisse separat auswerten. Administrative Tabellenkorrekturen sind keine Partieergebnisse.

Alte Paarungen ohne Prognose bleiben leer. Die Tabelle predictions enthält weiterhin die Rekonstruktion aus der gewerteten Abschlussrechnung mit rundenweise fortgeschriebenen Zuständen. Diese Werte können abweichen und sind keine zusätzlichen Vorabprognosen. Analyse ab 1.4.0. Eine endgültige Turnierlöschung entfernt auch die zugehörigen Prognosedaten.

[Roadmap](roadmap.md) · [Wertungsmodelle](wertungsmodelle.md) · [Partnerwechsel](rotation-rc4.md)

## Befund am 16. Dezember 2026

**Für gewertete, tatsächlich gespielte und abgeschlossene Tandembegegnungen ist die Grundlage für einen Vergleich von Vorhersage und Ergebnis vorhanden.** Für eine Untersuchung sämtlicher Turniere und der konkreten Paarungsentscheidungen ist sie unvollständig. Insbesondere fehlen vergleichbare Prognosezeilen für ungewertete Veranstaltungen. Das ist eine Grenze der Stichprobe und kein nachgewiesener Wertungsfehler.

Geprüft wurden das [Schema](../com_matemate/admin/sql/install.mysql.utf8.sql), der [Turnierabschluss](../com_matemate/admin/src/Shared/MateMateService.php), [ModernRatings](../com_matemate/admin/src/Shared/ModernRatings.php), [OpenSkill](../com_matemate/admin/src/Shared/OpenSkill.php), die [Rotationswertung](../com_matemate/admin/src/Shared/TandemRotation.php) und der [Joomla-Wertungstest](../tests/integration/joomla-ratings.php). Eine lesende Stichprobe erfasste zusätzlich die künstlichen Bestände zweier lokaler Installationen von 1.0.0 unter Joomla 5.4.7 und 6.2.2. Keine Vereinsdaten und keine Analyse realer Spielstärken.

| Beobachtung je Testinstallation | Anzahl |
|---|---:|
| Gewertete Begegnungen mit Prognose | 28 von 28 |
| Davon Team-K.-o. / Monster Swiss | 27 / 1 |
| Prognosen mit gültigem JSON, vier Vorher- und vier Nachherzuständen, Ergebnis und komplementären Wahrscheinlichkeiten | 28 von 28 |
| Ungewertete Begegnungen mit Prognosezeile | 0 von 149 |
| Ungewertete Classic / Balanced / Swiss / einmalig zugeloste Rundenturnierteams | 49 / 49 / 49 / 2 |

Gezählt wurden abgeschlossene Turniere mit eingetragenem Sieger ohne kampflose Begegnungen. Abgleich über Turnier- und Begegnungs-ID, Prüfung der JSON-Struktur und der Summe beider Wahrscheinlichkeiten mit Toleranz 10⁻⁷. Beide Systeme verwenden dieselben Testszenarien. Sie sind keine unabhängigen Stichproben. Die Zahlen belegen keine Prognosegüte und keine vollständige Abdeckung aller Formate.

## Was bleibt pro Begegnung erhalten?

Die Tabelle `#__matemate_predictions` ist durch Turnier- und Begegnungs-ID eindeutig. Die Einzelheiten stehen im JSON-Feld `details`.

| Merkmal | Befund | Bedeutung |
|---|---|---|
| Spielerwerte und Unsicherheit | `before` und `after` je Spieler-ID mit μ, σ, Rating, Unsicherheit und Spielzähler | Für Prognosevergleiche nur den Zustand vor der Begegnung verwenden. |
| Mannschaften und Ergebnis | `a`, `b` mit jeweils zwei IDs und `aWon` | Teamunterschiede und wiederholte Partner ableitbar. Teamseiten beim Vergleich konsistent halten. |
| Gewinnchancen | `probability_a`, `probability_b` | Vorhersage nach der Normalverteilung. Die logistische Wahrscheinlichkeit der Wertungsaktualisierung ist eine andere Größe. |
| Modell | `parameters.algorithm` mit Bradley-Terry Full, Referenz openskill.py 6.2.0 und PHP-Version des Algorithmus, dazu u. a. β, τ, κ und Skala | Auswertungen nach Modellversion und Konfiguration trennen. Die Wertungshistorie allein ersetzt diese Daten nicht. |
| Format und Disziplin | `details.format`, Disziplin über zugehöriges Turnier | Format ist eingefroren. Disziplin ist kein eigenes Feld der Prognose. Verknüpfung bei Export und Import erhalten. |
| Paarungsentscheidung | Teilweise über Turnierkonfiguration und `rounds.pairing_log` bei Rotation, etwa Seed und Rückfallebene | Kein durchgängig eigenständiger Nachweis der konkreten Verfahrensversion und manueller Eingriffe pro Begegnung. |
| Reihenfolge und Zeit | Runde, Runden-ID, Match-ID, Turnierdatum, geplante Uhrzeit, Bedenkzeit und Zeitquelle | `played_at` ist Meldezeit oder ersatzweise Abschlusszeit. Die tatsächliche Spielzeit ist damit nicht gesichert. |

**Zeitbezug.** Beim Abschluss verarbeitet die Wertungsengine die Begegnungen nach Runde und Begegnungsnummer. Sie berechnet die Prognose aus den bis dahin bekannten Zuständen vor der jeweiligen Aktualisierung. Die Siegermeldung beeinflusst erst die anschließende Wertungsänderung. Es handelt sich um eine beim Abschluss rekonstruierte Prognose, nicht um einen vor Spielbeginn veröffentlichten Zeitnachweis. Die Überperformance der Monster-Tabelle nutzt dagegen die eingefrorenen Ausgangswerte. Beide Prognosetypen getrennt benennen und auswerten. Freilose, kampflose Spiele und administrative Punkte gelten nicht als beobachtete Siege.

## Verbindliches Ziel für 1.0.1

[Erfassung #25](https://github.com/qhorinhalbhand/matemate-chess/issues/25) · [Datenintegrität #26](https://github.com/qhorinhalbhand/matemate-chess/issues/26) · [Analyse ab 1.4.0 #56](https://github.com/qhorinhalbhand/matemate-chess/issues/56)

Die Entscheidung ist getroffen. Für **jede gewertete und ungewertete Tandembegegnung** wird die ursprüngliche Gewinnprognose vor Bekanntwerden des Ergebnisses berechnet und dauerhaft gespeichert. Die [Stichprobe](#befund-am-16-dezember-2026) beschreibt ausschließlich 1.0.0. Sie ist keine Aufforderung, fehlende Altdaten nachzuerzeugen.

### Zeitpunkt und fachliche Trennung

1. Sobald die tatsächliche Besetzung feststeht, die Begegnung vor Spielbeginn mit einer unveränderlichen Prognose freigeben. Bei lange vorab geplanten Runden Spielplan und Freigabe unterscheiden. Bei Entscheidungspartien die konkrete Begegnung vor ihrem Start behandeln. Eine Berechnung erst beim Melden oder beim Abschluss erfüllt diese Anforderung nicht.
2. Dieselbe OpenSkill-Vorhersage und Modellkonfiguration wie im gewerteten Verfahren verwenden. Nur zu diesem Zeitpunkt verfügbare Informationen einbeziehen. Vor einer Umsetzung festlegen, wie frühere, bereits gemeldete Runden, Nachmeldungen und parallele Partien in den Eingangsstand eingehen. Keine späteren Erkenntnisse einrechnen. Die bisherige Tabellen-Feinwertung bleibt getrennt.
3. Keine regulären Ratingänderungen vor dem gewerteten Abschluss. Bei ungewerteten Turnieren auch nach Abschluss weder Spielstärke, Unsicherheit, Aktivitätszeitpunkte, Zähler noch reguläre Historien, Reservierungen oder Revisionen verändern. Für die Prognose keine wertende Abschlussroutine auslösen.
4. Eine Prognose je tatsächlich angesetzter Begegnung. Wiederholte Freigaben, Aktualisieren, konkurrierende Anfragen, Ergebniskorrekturen und Abschluss dürfen weder Duplikate noch Überschreibungen erzeugen. Das heutige Schreiben beim Abschluss und der eindeutige Schlüssel für Turnier und Match sind dabei gemeinsam zu berücksichtigen. Keine konkurrierenden Primärprognosen.
5. Vorzeitig ersetzte Paarungen nachvollziehbar als zurückgezogen kennzeichnen. Bei tatsächlich anderer Besetzung eine eindeutig zuordenbare neue Begegnung vor deren Start anlegen. Bei unveränderter Paarung bewirkt eine Ergebniskorrektur ausschließlich eine Ergebnisrevision. Keine Neuberechnung der ursprünglichen Prognose.

### Erforderliche Angaben und Herkunft

| Bereich | Geplanter Nachweis |
|---|---|
| Identität | Turnier, konkrete Runde und Begegnung einschließlich Teilpartie, beide Teams mit vier eindeutig zugeordneten Spielern, Wertungsstatus gewertet oder ungewertet |
| Eingangsstand | Individuelle Spielstärken und Unsicherheiten vor der Begegnung, insbesondere μ und σ, eindeutige Skalierung und Herkunft des verwendeten Zustands |
| Kontext | Tatsächlich gespielte Disziplin, Turnierformat, Bedenkzeit soweit vorhanden, konkrete Paarungsvariante, möglichst Algorithmusversion, manuelle Eingriffe und ggf. Rückfallebene |
| Berechnung | OpenSkill-Modell, Modellversion und vollständige verwendete Konfiguration, Gewinnwahrscheinlichkeit je Team, Prognosetyp und Erstellungszeitpunkt |
| Ergebnis | Tatsächlicher Ausgang, Zeitpunkt der ersten Meldung, gesonderte Kennzeichen für administrativ, kampflos und korrigiert, nachvollziehbare Änderungen mit Zeitangaben |
| Spielzeit | Tatsächlicher Zeitpunkt nur bei zuverlässiger Quelle, sonst unbekannt. Terminvorgabe, Prognose, Meldung und Abschluss nicht gleichsetzen. |
| Herkunft | Vorab gespeichert, nachträglich rekonstruiert oder fehlend klar unterscheiden. Die Zeitquelle der alten Spalte played_at berücksichtigen. |

### Migration, Datenschutz und Abnahme

- Alte Prognosen, Eingangs- und Endzustände, Konfigurationen und Historien unverändert erhalten. Historische Abschlussrekonstruktionen bleiben als solche erkennbar. Fehlende Prognosen bleiben fehlend. Bei laufenden Altturnieren nur sicher noch nicht begonnene Begegnungen prospektiv aufnehmen. Bei fehlender Nachweisbarkeit keine Vorabprognose vortäuschen.
- Speicherung und Freigabe gegen parallele Zugriffe absichern. Bei einem Speicherfehler keine scheinbar erfolgreiche Freigabe oder erfundene Prognosezeit. Vor Entwicklung das Verhalten bei Abbruch, Neuansetzung und Wiederanlauf festlegen.
- Mit festen Teams, einmaliger Losung, Random, allen Monster-Varianten und mehrteiligen K.-o.-Duellen jeweils gewertet und ungewertet prüfen. Vor erster Ergebniseingabe den gespeicherten Stand nachweisen. Sieg beider Seiten, Wiederholung, Korrektur, administrative Entscheidung, kampfloses Ergebnis, Ausfall und doppelten Abschluss testen. Freilose ohne Gegner erzeugen keine künstlichen Spiele.
- Gleiche Eingangsstände müssen dieselben Wahrscheinlichkeiten liefern. Vier Spieler, komplementäre Wahrscheinlichkeiten und plausiblen Zeitablauf prüfen. Nach Korrektur muss die ursprüngliche Prognose unverändert sein. Bei ungewerteten Turnieren Vorher-Nachher-Vergleich aller regulären Wertungsdaten durchführen.
- Prognosedaten enthalten verknüpfbare IDs. Zugriffsrechte, Zweck, Aufbewahrung und Datenminimierung vor Aufnahme der neuen Felder klären. Keine ungeprüfte Ausgabe in öffentlichen Ansichten oder Exporten. Ab 1.1.0 die Herkunft einschließlich Korrekturen vollständig sichern, übertragen und wiederherstellen. Ab 1.2.0 mit detaillierteren Paarungsprotokollen verknüpfen.

## Fragestellungen ab 1.4.0

- **Stichprobe** Vorabprognosen und rekonstruierte Daten getrennt behandeln. Nach Wertungsstatus unterscheiden. Kampflose und rein administrative Ergebnisse ausschließen, Korrekturen kennzeichnen und je Begegnung nur ein gültiges Ergebnis zählen.
- **Kalibrierung** Erwartete und beobachtete Siege nach Wahrscheinlichkeitsbereichen samt Stichprobengrößen vergleichen. Beispielhaft prüfen, ob Teams mit einer Prognose um 70 Prozent ähnlich häufig gewinnen. Brier-Score und Kalibrierungskurve als mögliche Maße bewerten.
- **Stärkeunterschied** Bei ähnlicher prognostizierter Gewinnchance und vergleichbarer Gegnerstärke Teams mit kleinem und großem internem Wertungsabstand vergleichen. Unsicherheit, Erfahrung und Bedenkzeit berücksichtigen.
- **Partnerwechsel und Verfahren** Wiederholte und wechselnde Partnerschaften, Gegnerkontakte, feste Teams, Random und die Monster-Varianten getrennt betrachten. Den Einfluss des Auslosungsverfahrens auf die Auswahl der Begegnungen beachten.
- **Zuverlässigkeit** Prognosegüte nach Spielzahl und Unsicherheit im Zeitverlauf untersuchen. Modellwechsel und Korrekturen gesondert ausweisen. Wiederholt beteiligte Spieler und Turniere nicht als unabhängige Beobachtungen zählen. Aus bloßen Zusammenhängen keine Ursachen ableiten.

Die eigentliche Analyse, die Auswahl statistischer Verfahren und die Oberfläche sind erst für 1.4.0 vorgesehen.
