# OpenSkill · Datenprüfung und Analyseplanung für 1.4.0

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

## Frühzeitige Sicherung der Datenbasis

| Ziel | Geplanter Schritt |
|---|---|
| 1.0.1 | Prüfungen für alle gewerteten Varianten planen und nach Freigabe ausführen. Eindeutigkeit, vier verschiedene Spieler, Vorherzustände, Wahrscheinlichkeiten, nachträgliche Ergebniskorrekturen und Mehrfachabschluss prüfen. Fehlende zugesagte Protokolle als Fehler behandeln. |
| 1.0.1, fachliche Entscheidung | Festlegen, ob auch ungewertete Turniere und vor Spielbeginn fixierte Prognosen benötigt werden. Zweck, Sichtbarkeit und Aufbewahrung klären. Bei Beschränkung auf gewertete Turniere den möglichen Auswahlfehler dokumentieren. |
| 1.1.0, vor Festlegung des Exportformats | Ergänzende Erfassung von Disziplin, Paarungsvariante und -version, manuellen Änderungen, stabiler Reihenfolge, Zeitquelle und Prognosetyp vorsehen. Sofern freigegeben, gesonderte Prognosen für ungewertete Spiele speichern. Dabei weder offizielle Spielerwerte noch Zähler, Unsicherheiten oder Ratinghistorien verändern. |
| 1.1.0–1.2.0 | Prognosen, Parameter, Identitäten und Rundenzuordnungen verlustfrei sichern und wiederherstellen. Mit erweiterten Paarungsprotokollen verknüpfen. Fehlende Altwerte als unbekannt kennzeichnen. Rekonstruktionen separat ausweisen. |

Diese Reihenfolge ist ein Planungsvorschlag. Neue Datenerhebung braucht vorab eine Entscheidung. Prognosedaten enthalten verknüpfbare Spieler-IDs und gehören in geschützte Auswertungen. Öffentliche Ansichten und reguläre Exporte dürfen sie nicht ungeprüft freigeben.

## Fragestellungen ab 1.4.0

- **Kalibrierung** Erwartete und beobachtete Siege nach Wahrscheinlichkeitsbereichen samt Stichprobengrößen vergleichen. Beispielhaft prüfen, ob Teams mit einer Prognose um 70 Prozent ähnlich häufig gewinnen. Brier-Score und Kalibrierungskurve als mögliche Maße bewerten.
- **Stärkeunterschied** Bei ähnlicher prognostizierter Gewinnchance und vergleichbarer Gegnerstärke Teams mit kleinem und großem internem Wertungsabstand vergleichen. Unsicherheit, Erfahrung und Bedenkzeit berücksichtigen.
- **Partnerwechsel und Verfahren** Wiederholte und wechselnde Partnerschaften, Gegnerkontakte, feste Teams, Random und die Monster-Varianten getrennt betrachten. Den Einfluss des Auslosungsverfahrens auf die Auswahl der Begegnungen beachten.
- **Zuverlässigkeit** Prognosegüte nach Spielzahl und Unsicherheit im Zeitverlauf untersuchen. Modellwechsel und Korrekturen gesondert ausweisen. Wiederholt beteiligte Spieler und Turniere nicht als unabhängige Beobachtungen zählen. Aus bloßen Zusammenhängen keine Ursachen ableiten.

Die eigentliche Analyse, die Auswahl statistischer Verfahren und die Oberfläche sind erst für 1.4.0 vorgesehen.
