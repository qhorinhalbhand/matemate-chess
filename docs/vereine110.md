# Gegnerische Vereine, Bedenkzeiten und Farben · 1.1.0

## Spielorte wiederverwenden

Unter **Stammdaten → Veranstaltungsorte** die Hallen mit Adresse und Raum anlegen. Unter **Stammdaten → Gegnerische Vereine** den Verein einmal eintragen. Nur sein Name ist erforderlich. Optional sind Kürzel, ZPS-Nummer, Homepage, interne Bemerkungen und bis zu drei verschiedene aktive Spielorte. Die Übersicht durchsucht Vereinsnamen, Kürzel und ZPS. Zum Löschen den Verein erst deaktivieren und dann die Rückfrage bestätigen.

Die vorhandenen Stammdatenrechte gelten auch hier. I02 erlaubt den Aufruf, I03 bis I06 steuern Anlage, Änderung, Status und Löschung. I01 erlaubt die Auswahl der Spielorte. Interne Bemerkungen sind nur mit I08 lesbar und zusätzlich mit I09 bearbeitbar. Die Mannschaftseingabe erhält ausschließlich aktive Vorschläge mit Name, Kürzel, ZPS und nutzbaren Ortsverweisen. Änderungen an Stammdaten ersetzen weder gespeicherte Gegnernamen noch gespeicherte Ortsangaben. Diese bleiben selbst nach dem Löschen des Vereins erhalten.

## Den Spielplan erfassen

1. Heimspielort, Zeit, Bedenkzeit, Farbe und Kalenderfreigabe in der Mannschaft festlegen.
2. Unter **Spieltermine** im Gegnerfeld den Vereinsnamen suchen, etwa „SC Moers“. Eine Mannschaftsnummer kann direkt ergänzt werden, etwa „SC Moers II“. Ein freier Name ist ebenfalls möglich.
3. Neue Heimspiele verwenden den eigenen Ort. Bei Auswärtsspielen mit einem bekannten Ort setzt die Auswahl diesen ein. Bei mehreren Orten sind Vorschläge mit ★ gekennzeichnet. Die Auswahl bleibt frei. Ein manuell gewählter oder bereits gespeicherter Ort bleibt beim Bearbeiten erhalten. Unter **Details und Anreise** sind abweichende Ortsangaben möglich.
4. Eine neue Begegnung ist zunächst bestätigt. Die Sichtbarkeit bleibt davon unabhängig. Die Vorgabe „Wie Mannschaft“ übernimmt auch spätere Änderungen der Kalenderfreigabe. Eigene Freigaben bleiben erhalten.
5. Die Zeilen gemeinsam speichern. Für den gewählten Ort wird eine Kopie der öffentlichen Adressfelder gesichert. Bereits angelegte Termine behalten Uhrzeit, Dauer und eigene Bedenkzeit.

## Dauer und Kalenderende

Die Schätzung rechnet mit 60 vollständigen Zügen, beiden Spielern und gleichzeitig spielenden Brettern. Bei 30 Sekunden Zuschlag pro Zug erhält jeder Spieler in dieser Schätzung 30 zusätzliche Minuten. Die Brettanzahl hat keinen Einfluss auf das Ende. Bei mehreren Stufen werden die bis einschließlich Zug 60 erreichten Zeitgutschriften berücksichtigt.

| Eingabe | Dauer | Ende bei 19:15 Uhr |
|---|---:|---|
| 60 min | 120 min | 21:15 |
| 90 min | 180 min | 22:15 |
| 90 min + 30 s | 240 min | 23:15 |
| 90/40 + 30/Rest + 30 s | 300 min | 00:15 am Folgetag |

Die letzte Zeile steht für 90 Minuten für 40 Züge, danach 30 Minuten Rest und ab dem ersten Zug 30 Sekunden Inkrement. Bei freien, mehrdeutigen Angaben die Dauer selbst eintragen. Eine manuelle Dauer bleibt auch nach einer Änderung der Bedenkzeit erhalten. **Automatisch berechnen** aktiviert wieder die Schätzung. Das Kalenderende verwendet die eingestellte Kalenderzeitzone. Ohne Uhrzeit oder bekannte Dauer wird kein Ende erfunden.

## Farben

Per Tabulatortaste einen der acht Farbtöne oder die eigene Farbauswahl erreichen. Mit Leertaste oder Eingabetaste den Farbton wählen. Alternativ ist das Feld für eine HEX-Angabe verfügbar. **Automatisch** setzt die Auswahl zurück. Eine individuelle Terminfarbe hat Vorrang vor der Mannschaftsfarbe, danach folgen die Kategorie und die automatische Vorgabe. Bei Terminserien haben Abweichungen einzelner Termine Vorrang vor der Serienfarbe.

## Datenhaltung

Die Vereinsstammdaten liegen als Datensätze der Art `opponent` in `#__matemate_club_records`. Nur Orts-IDs verweisen auf die zentrale Verwaltung. Gespeicherte Spieltermine sind unabhängig von der Quelle. Die vollständige Komponentensicherung umfasst diese Tabelle. Bei einer gleichzeitigen Änderung verhindert der Revisionsabgleich das Überschreiben des neueren Stands.

---

# Opposing clubs, clocks and colours

In **Master data**, add venues first. Under **Opposing clubs**, enter a club name and optionally its abbreviation, ZPS identifier, website, internal notes and up to three active venues. Disable a club before deleting it. Venue permissions I01–I06 govern selection and maintenance. I08 and I09 protect private notes. Existing fixtures keep their own opponent name and venue snapshot.

Pick a club in the opponent field or enter any name. Add a team suffix as needed. Home games suggest the home venue. Away games suggest a unique location or mark alternatives with ★. A manual selection is preserved. New fixtures are confirmed by default. Calendar visibility is separate.

The duration estimate uses 60 full moves and both clocks, regardless of board count. For instance, **90/40 + 30/Rest + 30 s** estimates five hours, including increment from move one. A 19:15 start ends at 00:15 the next day. Enter a manual duration for other controls or select **Estimate automatically** to resume estimation.

Select a preset or a custom colour with the keyboard or mouse. HEX input is optional. **Automatic** clears the override. Fixture colour precedes team colour, category and default. An occurrence can override its series.
