# RC4 – Paarungen mit wechselnden Partnern

## Regeln und Grenzen

Die bisherige einmalige Losbildung fester Teams ersetzt keinen Partnerwechsel. Bei Random werden die aktiven Spieler nach Auswahl der Freilose über eine zufällige, per Seed reproduzierbare Permutation in Vierergruppen geteilt. Auch identische Begegnungen sind zulässig.

Bei den drei dynamischen Monster-Varianten vergleicht Rotation die sortierten Teams in kanonischer Reihenfolge. Für n Spieler gibt es 3 × C(n,4) verschiedene Begegnungen. Division durch die Zahl voller Tische und Abrunden ergibt eine Obergrenze. Einzelne Verläufe können früher enden.

1. Nur die aktive Liste wird gepaart. Die letzten regulären Freilose sind gesperrt. Genau n mod 4 weitere Spieler erhalten ein Freilos. Die Suche prüft zuerst Kombinationen mit den kleinsten bisherigen Freiloszahlen, absteigend als Vektor verglichen. Bei Gleichstand bevorzugt sie schlechtere Ränge bzw. niedrigere Punkte und lost bei Gleichheit.
2. Pro Freilosprofil werden alternative Teams, Tische und Freilose per Backtracking gesucht. Die erlaubte Zahl wiederholter Partnerschaften steigt schrittweise von null. Automatische Wiederholungen sind möglich, wenn eine ungünstigere Freilosverteilung droht. Bei ausgeschöpften Partneroptionen ohne solche Alternative ist die ausdrückliche Freigabe erforderlich. Seltenere, nicht unmittelbar wiederholte und individuell weniger belastete Partnerschaften werden lokal bevorzugt.
3. Classic mischt Partner und bestraft bisherige Gegnerkontakte quadratisch. Balanced kombiniert hohe mit niedrigen Startwertungen und berücksichtigt die bisherige durchschnittliche Partnerstärke. Tische werden nach Nähe der OpenSkill-Prognose zu 50 %, Wertungsabstand, mittlerer Gegnerstärke und Gegnerwiederholungen ausgewählt. Die Prognose nutzt ausschließlich den Rückgabewert probability von OpenSkill::rate mit eingefrorenen Zuständen. Ohne vollständiges Modell dient im isolierten Test der Wertungsabstand als Ersatz. Swiss führt die bisherige Monster-DYP-Idee fort. In Runde eins kommen stärkste und schwächste Spieler zusammen, danach hohe und niedrige Punktzahlen mit Wertung als zweitem Schlüssel. Die Teams treffen bevorzugt auf Teams mit ähnlicher Punktsumme. Gegnerwiederholungen bleiben unbewertet.
4. Die erste zulässige Lösung beendet die Suche. Sportliche Detailziele werden lokal optimiert, ein globales Optimum ist nicht garantiert. Nach 200 000 Suchschritten wird mit eigener Fehlermeldung abgebrochen. Dieser Abbruch beweist keine Unmöglichkeit. Das Rundenprotokoll enthält Seed, Rückfallebene, Anzahl Wiederholungen, weitere Freilose, Bestätigung und Zahl der Rücksprünge. Bei Random sind Wiederholungen keine Rückfallentscheidungen.

## Whist

Grundidee der [zyklischen Whist-Konstruktionen](https://combinatorialpress.com/article/jcmcc/Volume%2019/vol-19-paper%209.pdf) ist das Verschieben einer Startrunde in einer endlichen Gruppe. Eigene Implementierung und selbst erzeugte numerische Startreihen, keine übernommenen Tabellen, Programme oder zusätzlichen Laufzeitbibliotheken. Die Startreihen entstanden offline durch Vertauschungen mit Minimierung fehlender Partner- und Gegnerdifferenzen. Für gerade n bleibt eine Position fest, die übrigen rotieren modulo n−1. Bei ungeradem n rotiert das Freilos mit. Für neun Spieler werden zwei Koordinaten modulo drei unabhängig verschoben. Wo u² = −1 modulo n lösbar ist, bilden x und −x ein Team gegen ux und −ux, jeweils ein Tisch pro Viererbahn. Die Partnerdifferenzen ±2x und die Gegnerdifferenzen (1±u)x durchlaufen die benötigten Restklassen, da 2 und 1±u Einheiten sind.

Unterstützt werden alle 4k und 4k+1 von 4 bis 33. Darüber hinaus akzeptiert die Engine bis 128 die ungeraden Größen mit obiger Quadratwurzel. Andere Größen werden abgelehnt. Jede Ausgabe prüft vorher den vollständigen Spielplan auf Rundenzahl, Besetzung, Freilose, einmalige Partner und zweifache Gegner. Die einmaligen Partner schließen identische Begegnungen aus. Kürzere Pläne wählen schrittweise die Runde mit den wenigsten bereits bekannten Gegnerpaaren. Freilose bleiben verschieden. Weder gekürzte noch durch Ausfall veränderte Pläne genießen die Vollständigkeitsgarantie. Für den Ist-Vergleich nur die tatsächlich ausgetragenen Begegnungen validieren.

## Reproduktion

Vom Repository-Stamm mit PHP 8.3 ausführen.

    php tests/rotation.php
    php tests/rotation-simulation.php

Die Simulation umfasst 8, 13, 14, 15, 16, 17, 18, 19, 23 und 24 Spieler. Bei Whist entfallen nicht unterstützte Felder. Je Feld werden sechs Seeds mit 0, ½ und 1 Freilospunkt kombiniert. Jeder dritte Seed spielt fünf, die anderen sieben Runden. Bei Seeds 5 und 6 fehlt im dynamischen Feld Spieler 2 in Runde 3. Ungerade Seeds verwenden 900 + 45i, gerade 1400 + 8i als Spielstärke für Spieler i. Sigma beträgt 4 + (i mod 4). Zufallsentscheidungen folgen der unveränderten OpenSkill-Siegprognose. Die Simulation belässt alle Modellwerte auf dem Startstand.

|Modus|Turniere|Partner erneut|Gegner erneut|Teamdifferenz|Abstand zu 50 % in Prozentpunkten|Runden ab Ebene 2|ms pro Turnier|
|---|---:|---:|---:|---:|---:|---:|---:|
|Random|180|0,903|3,356|109,7|14,40|0,20|1,6|
|Classic|180|0,021|2,071|109,8|14,34|1,05|2,9|
|Balanced|180|0,025|3,204|36,7|5,39|0,80|6,2|
|Swiss|180|0,001|3,261|59,7|8,22|0,88|3,5|
|Whist|90|0|2,430|99,9|13,25|0|3,9|

Wiederholungen zählen pro Person und Turnier, die Teamdifferenz ist der absolute Abstand der Teamdurchschnitte. Laufzeiten sind lokale Messwerte ausschließlich für die Auslosung. Kein Suchfehler, keine aufeinanderfolgenden Freilose, in dieser Stichprobe auch bei Random keine identischen Begegnungen. Die CSV-Ausgabe enthält zusätzlich mittlere Minima und Maxima der Freilose, Spannweiten der durchschnittlichen Partner- und Gegnerstärken, den Anteil punktgleicher oder alleiniger Spitzenplätze des stärksten Spielers und die Siegquote des schwächsten Spielers.

Classic streute die Gegner am besten. Balanced erzielte die engsten Prognosen, hatte aber bei durchschnittlicher Partnerstärke eine größere Spannweite als Classic (235 gegenüber 162 Punkten). Der stärkste Spieler erreichte bei Swiss in 23 %, bei Balanced in 13 % der Fälle die Punktespitze einschließlich Gleichständen. Diese Modellbeobachtungen erlauben keine Aussage über reale Gewinnchancen, langfristige Ratinggenauigkeit oder eine beste Freiloswertung. Die Whist-Stichprobe unterscheidet sich zusätzlich durch Feldgrößen und konstante Verfügbarkeit.

## Rangfolge und Freilose

Die Verfahren sind Vereinsregeln. Für BYP, einmalig geloste Teams und Random gelten Punkte, Buchholz und Sonneborn-Berger. Die Freilosvorgabe beträgt dort 1 Punkt, bei Monster ½ Punkt. Zur Auswahl stehen 0, ½ und 1. Freilose bewirken keine Spielstärkeänderung.

Monster sortiert zuerst nach Turnierpunkten. Danach folgen in dieser Reihenfolge

1. tatsächlich gewonnene Spiele,
2. Buchholz als Summe der Punkte beider Gegner pro gespielter Begegnung,
3. inverse Partner-Buchholz als Summe der Partnerpunkte, niedriger zuerst,
4. Sonneborn-Berger als Gegnerpunktsumme aus gespielten Siegen,
5. Überperformance als gespielte Siege minus Summe der OpenSkill-Erwartungen aus eingefrorenen Ausgangswerten,
6. mittlere Partnerwertung, niedriger zuerst,
7. mittlere Gegnerwertung, höher zuerst,
8. Siegquote aus gespielten Partien.

Wiederholte Kontakte zählen mehrfach. Die Partnerpunktsumme hängt auch von der Anzahl gespielter Begegnungen ab. Kampflos, Freilose und administrative Gutschriften erzeugen keine gespielte Begegnung. Sie können die Turnierpunkte und damit indirekt die Gegner- und Partnersummen beeinflussen. Bei gleicher Reihenfolge aller Werte wird der Rang geteilt. Die Statistik der Turnierleitung unterstützt die Kontrolle der Rückfallebenen. Spielstärke und Tabellenwertung sind getrennt.
