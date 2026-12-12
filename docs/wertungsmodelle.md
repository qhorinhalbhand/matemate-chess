# Wertungsmodelle für Tandem und Chess960

Die reinen PHP-Klassen OpenSkill und Glicko2 unter com_matemate/admin/src/Shared benötigen weder Datenbankzugriff noch Joomla, Python oder externe Dienste. Sie erwarten validierte Spielerdaten und Konfigurationen. Alle Berechnungen verwenden Fließkommazahlen doppelter Genauigkeit. Die Ausgabe in ganzen Punkten ist kein zulässiger Ersatz für diese Zustände. Beide Modelle sind unabhängig von DWZ, klassischer, Rapid- und Blitz-ELO.

## Tandem-ELO

Grundlage sind [Weng und Lin (2011)](https://www.jmlr.org/papers/v12/weng11a.html) und [OpenSkill.py 6.2.0](https://pypi.org/project/openskill/6.2.0/), dort [BradleyTerryFull](https://openskill.me/en/stable/_modules/openskill/models/weng_lin/bradley_terry_full.html). Die PHP-Portierung beschränkt sich auf zwei Zweierteams ohne individuelle Gewichte, ohne Balance-Modifikation und ohne Unentschieden. Die MIT-Lizenz von Vivek Joshy ist als [LICENSE-OpenSkill.txt](../com_matemate/LICENSE-OpenSkill.txt) beigefügt. Python dient ausschließlich dem Vergleichstest.

Die öffentliche Skala lautet R = 1500 + 40 (μ − 25), invers μ = 25 + (R − 1500)/40. Der Faktor 40 multipliziert auch die Standardabweichung. Für 350 Punkte Anfangsunsicherheit ergibt sich σ = 8,75 statt 25/3 in der Bibliothek. Der additive Offset fällt im Vergleich gleich großer Teams weg. Die Modellkonstanten bleiben unabhängig von dieser Wahl bei β = 25/6, τ = 25/300 und κ = 0,0001. Eine Differenz von 40 Punkten entspricht einer Einheit μ. Die Skala liefert keine Gleichsetzung mit einer offiziellen FIDE-Wertung.

Die erste gewonnene Partie entscheidet für das ganze Team. Beide Partner erhalten denselben Ergebnistyp. Es gibt keine Sonderwertung für ein Brett. In der beschriebenen Vereinsvariante sind Figurenanforderungen, allgemeine Zeitmanagementhinweise und Aufforderungen zum Warten oder Einstellen des Spielens erlaubt. Konkrete Zugempfehlungen und unmittelbar mattsetzendes Einsetzen sind verboten. Eine theoretische Abwehrmöglichkeit genügt, auch wenn die Verteidigungsfigur noch fehlt. Die Wertungsengine nimmt nur das festgestellte Mannschaftsergebnis entgegen.

### Prognose und Update

1. Vor dem Ergebnis ergibt sich D als Summe der μ von Team A abzüglich der Summe von B. Das Zwei-Team-Verfahren predict_win liefert Φ(D / √(Σσ² + 2β²)) mit der Standardnormalverteilungsfunktion Φ. Die Summe umfasst alle vier Spieler. Für B gilt die Gegenwahrscheinlichkeit. Die PHP-Reihe für Φ nutzt die Terme x, x³/3, x⁵/(3·5), …, multipliziert die Summe mit der Normaldichte und addiert 0,5. Ab |x| = 8,3 wird auf 0 bzw. 1 begrenzt.
2. Erst beim Update kommt die reguläre Dynamik hinzu. Für jeden Spieler gilt v = σ² + τ². Mit c = √(Σv + 2β²) verwendet Bradley-Terry die logistische Wahrscheinlichkeit p = 1/(1 + exp(−D/c)). Deshalb sind die Prognose und die Update-Wahrscheinlichkeit auch bei identischen Eingangsdaten im Allgemeinen verschieden.
3. Für Team A ist s gleich 1 bei Sieg und 0 bei Niederlage. Für B werden s und p jeweils durch ihren Gegenwert ersetzt. Mit γ = √(Σv des eigenen Teams)/c folgen μ′ = μ + (s − p)v/c und σ′² = v · max(κ, 1 − vγp(1 − p)/c²). Die Varianz des Teams kürzt sich in der ungewichteten Variante aus den individuellen Anteilen an den Teamänderungen heraus. Unsichere Partner können daher größere Änderungen erhalten.
4. Eine Begegnung verwendet genau einen gemeinsamen Eingangszustand. In der nächsten Runde gelten die aktualisierten Zustände. Disjunkte Begegnungen haben keine gemeinsamen Eingaben, die durch das jeweils andere Ergebnis geändert werden könnten.

## Chess960-ELO

Eigenständige Umsetzung von [Mark Glickman, Example of the Glicko-2 system](https://www.glicko.net/glicko/glicko2.pdf). Eine Wertungsperiode enthält alle gespielten Partien eines Turniers. Alle Gegner stammen aus demselben Ausgangsstand. Vor der Summation werden die Partien nach Gegnerwertung, RD und Ergebnis sortiert. Startwerte sind RD = 350, Volatilität σ = 0,06 und Systemkonstante τ = 0,5. Hier bezeichnet σ die Volatilität, bei OpenSkill dagegen die Unsicherheit.

Mit h = 173,7178, μ = (R − 1500)/h und φ = RD/h gilt für Gegner j

- gⱼ = 1 / √(1 + 3φⱼ²/π²)
- Eⱼ = 1 / (1 + exp(−gⱼ(μ − μⱼ)))
- I = Σgⱼ² Eⱼ(1 − Eⱼ) = 1/v
- S = Σgⱼ(sⱼ − Eⱼ) = Δ/v mit sⱼ aus {0, 0,5, 1}.

Schritt 5 löst die Gleichung für x = ln(σ′²) nach dem korrigierten Illinois-Verfahren einschließlich f(C) f(B) ≤ 0. Die Implementierung multipliziert Zähler und Nenner des Bruchs mit I². Dadurch muss sie bei sehr kleinen Informationswerten kein großes v bilden. Die Intervalltoleranz ist 10⁻⁶. Ein Fehlschlag der Nullstellensuche löst eine Ausnahme aus. Nach der regulären Dynamik gilt V = 1/(1/(φ² + σ′²) + I), R′ = R + hVS und RD′ = min(RDmax, h√V). Die Obergrenze ist standardmäßig 350.

Für das Beispiel mit 1500/200/0,06 gegen 1400/30 (Sieg), 1550/100 und 1700/300 (beides Niederlagen) ergibt sich ohne Zwischenrundung R′ ≈ 1464,05067, RD′ ≈ 151,52 und σ′ ≈ 0,059996. Das Papier nennt rund 1464,06. Der Test lässt gegenüber dieser gerundeten Angabe 0,01 Punkte zu und prüft zusätzlich den Wert ohne Zwischenrundung.

## Inaktivität

Die Methode inactivity nimmt **zusätzliche** Perioden entgegen. Bei Abstand t und Zeitbasis T (Standard 90 Tage) ist die Eingabe max(0, t/T − 1). Die erste Periode ist in der regulären Dynamik des folgenden Updates enthalten. Bei 135 Tagen kommen 0,5 zusätzliche Perioden hinzu, bei 180 Tagen eine. Der Zeitanteil wird nur einmal auf den Eingangszustand angewendet. Fehlt ein vorheriges Spiel, gibt es keinen Zuschlag. Diese zeitliche Übertragung auf Vereinsturniere ist eine Projektentscheidung.

Für n Zusatzperioden wächst die Tandemvarianz um nτ² bis zur Inaktivitätsgrenze, standardmäßig 8,75². Für Chess960 wächst RD² um n(hσ)² bis RDmax². Die bisherige Volatilität gilt für die inaktiven Perioden, die neu berechnete für die aktive Periode. Die Punktschätzung bleibt unverändert. OpenSkill behält zusätzlich seine reguläre Dynamik pro Begegnung. Mit dem kleinen Standard-τ ist der Zeiteffekt dort gering. Eine leere Glicko-2-Partieliste erzeugt kein neues Rating. Inaktive Zeit wird erst bei tatsächlicher Teilnahme berücksichtigt.

## Reproduzierbare Prüfungen

Aus dem Projektverzeichnis mit PHP 8.3 und für den Referenztest zusätzlich Python mit openskill==6.2.0 ausführen.

    php tests/rating-models.php
    python tests/openskill-reference.py
    php tests/rating-simulation.php

Alternativ akzeptiert das Python-Skript den absoluten PHP-Pfad als Argument. Gegen OpenSkill.py 6.2.0 ergaben 512 Testbegegnungen mit je acht Zustandswerten und einer Prognose eine maximale absolute Abweichung von 7,11 × 10⁻¹⁵. Enthalten sind beide Siegrichtungen, verschiedene Partnerstärken und Unsicherheiten sowie abweichende Parameter. Die Toleranz beträgt 10⁻¹⁰.

Die Simulation verwendet 24 synthetische Spieler mit wahren Stärken von 1155 bis 1845 in 30er-Schritten und gleichem Startwert 1500. Der Zufallsstartwert ist 9616. Die Tandem-Siegchance folgt einer logistischen Kurve mit Skalenparameter √2 · 40β auf den Summendifferenzen. Chess960 nutzt die logistische Elo-Erwartung mit Basis 10 und Divisor 400, fünf Runden je Periode. Die Simulation erzeugt ausschließlich Siege und Niederlagen. Remis prüft der separate Rechentest.

| Modus | 20 Runden | 100 Runden | 400 Runden |
|---|---:|---:|---:|
| Monster-DYP | 0,7261 / 223,24 | 0,9440 / 212,86 | 0,9875 / 92,80 |
| Feste Partner | 0,3831 / 229,18 | 0,4060 / 210,68 | 0,4125 / 191,62 |
| Chess960 | 0,8412 / 114,55 | 0,9815 / 39,91 | 0,9877 / 33,19 |

Jede Zelle enthält Pearson-Korrelation und Wurzel des mittleren quadratischen Fehlers in Punkten. Bei häufig wechselnden Partnern stimmt die geschätzte Reihenfolge nach vielen Runden gut mit der vorgegebenen Stärke überein. Der verbleibende Punktefehler zeigt, dass eine hohe Korrelation keine exakte Kalibrierung garantiert. Bei dauerhaft festen, bewusst heterogenen Paaren erhalten Partner mit gleichen Startwerten identische Updates. Der individuelle Beitrag ist allein aus diesen Teamergebnissen nicht identifizierbar. Ein synthetischer Lauf belegt keine Vorhersagegüte für reale Vereinsdaten.
