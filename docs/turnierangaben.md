# Spieltage und Preise

Die Ortszeit des Veranstalters gilt ohne Zeitzonenumrechnung. Alle Modi erlauben freie Bedenkzeiten und mehrtägige Termine. Der erste Spieltag muss dem Turnierdatum entsprechen. Pro Zeile folgen auf TT-MM-JJJJ die Rundenzahl und optional Startzeiten in aufsteigender Reihenfolge. Ein Bindestrich hält eine Zeit offen.

    09-01-2027 3 09:00 - 15:30
    16-01-2027 2 10:00 14:00

Runde 2 bleibt hier ohne feste Uhrzeit. Die Daten erscheinen in der Turnieransicht.

## Zeitplanung ab RC2

Bereits vor der ersten Anmeldung können Zeitfenster eingetragen werden. Bei Rundenturnieren und K.-o. ist eine Prognose möglich. Im Einzel die erwartete Spielerzahl, beim Tandem die voraussichtliche Teamzahl angeben. Die Vorschau im Formular dient zur Planung. Beim Speichern wird die Prognose getrennt vom tatsächlichen Bedarf aufbewahrt.

Bei jeder Änderung der Meldeliste oder Teamaufstellung zeigt die Turnierverwaltung den neu berechneten Bedarf. Feste Teams zählen erst nach ihrer Zusammenstellung. Für Zufallsteams zählt die Anzahl möglicher vollständiger Paare. Eine ungerade Spielerzahl beim Tandem muss vor dem Start bereinigt werden. Für Rundenturniere mit gerader Feldgröße n werden n−1 Runden benötigt, mit ungerader Größe n Runden. Im Doppelrundenturnier verdoppelt sich die Anzahl. K.-o. benötigt so viele Runden wie der vollständige Baum Ebenen hat. Doppelpartien innerhalb einer Begegnung benötigen kein weiteres Zeitfenster. Schweizer Turniere und Monster-DYP mit wechselnden Partnern bleiben manuell planbar. Einen separaten Monster-DYP-Rundenturniermodus gibt es derzeit nicht.

Solange das Feld für eine Berechnung zu klein ist, zählt für die Vorschau die Prognose oder die Zahl der angegebenen Fenster. Bei hinreichend großem Feld bestimmt der aktuelle Bedarf die Zuordnung in Eingabereihenfolge. Fehlende Termine erscheinen automatisch als offene Runden am Ende des Plans. Im Feld „Spieltage planen“ Datum und Uhrzeit ergänzen. Überzählige Termine bleiben im Eingabefeld erhalten und werden in der Turnierverwaltung als ungenutzt markiert. Vergrößert sich das Feld wieder, rücken diese Termine automatisch in den Plan zurück. Das gilt auch bei manueller Änderung der Rundenzahl.

Der öffentliche Plan ist bis zur ersten Auslosung vorläufig. Fehlende Termine oder Uhrzeiten erfordern beim Start eine ausdrückliche Bestätigung, auch bei manueller Paarung. Die erste Auslosung legt die Rundenstruktur fest. Termine dürfen im Backend bis zum Turnierabschluss weiterhin ergänzt werden. Vorhandene RC1-Termine und gespeicherte Runden bleiben erhalten. Im Schweizer System und bei Monster-DYP bleibt eine bewusste Änderung der Rundenzahl im bisherigen Rahmen möglich.

## Preise

Im Preisbereich hat jede aktive Kategorie eine eigene Priorität. Den höchsten Wert zuerst vergeben, je Person maximal einen Preis. Optional Geldbetrag samt Währung oder Sachpreis angeben. Prioritäten bleiben intern. Für Jugend- und Seniorenpreise gilt ab 1.0.4 das [Bezugsjahr](guide.md) mit einschließlich gezähltem Grenzjahrgang. Individuelle Jahrgangsgrenzen gelten weiterhin unmittelbar. Das Häkchen im Spielerprofil kann die Teilnahme an beiden Alterskategorien ausschließen. Diese Einstellung vor dem Turnierabschluss kontrollieren. Wertungspreise nutzen die passende Anmeldewertung.
