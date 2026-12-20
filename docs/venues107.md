# Veranstaltungsorte ab 1.0.7

Unter **Veranstaltungsorte** können Benutzer mit Backendzugang und Serienverwaltung
(`core.manage` und `matemate.organize`) Orte suchen, anlegen, bearbeiten und deaktivieren.
Nur deaktivierte Einträge lassen sich mit zusätzlichem `core.delete` löschen.
Interne Anmerkungen sind ausschließlich im Bearbeitungsformular des Verzeichnisses sichtbar.

Bei der Turnieranlage ist kein Ort vorgeschrieben. **Gespeicherten Ort übernehmen**
kopiert beim Speichern die aktuelle öffentliche Adresse aus dem Verzeichnis.
**Individuell eingeben oder bearbeiten** erlaubt eigene Angaben. Wer das Verzeichnis
verwalten darf, kann dabei einen neuen Eintrag speichern. Die Turnierleitung kann
den Ort vor Abschluss auch im Frontend ändern, erneut übernehmen oder über
**Kein Veranstaltungsort** entfernen. Bei veröffentlichten Turnieren sind Name,
Raum, Adresse, Webseite und Anfahrt öffentlich. Dort nur öffentliche Daten eintragen.

In der Serie zuerst den Standardort speichern. **Neues Turnier in dieser Serie**
öffnet die Anlage mit der Vorauswahl **Standardort der Serie übernehmen**.
Diese Auswahl lässt sich überschreiben oder entfernen. Die Zuordnung wird zusammen
mit dem Turnier gespeichert. Beim nachträglichen Verknüpfen bestehender Turniere
bleibt deren Ort unverändert.

## Speicherung und Aktualisierung

`#__matemate_venues` enthält das Verzeichnis. Die Installation und das SQL-Update
legen die Tabelle mit InnoDB an. Das Installerskript ergänzt fehlende Spalten
`venue_snapshot` bei Serien und Turnieren. Leere und bisherige Datensätze bleiben
ohne Ort. Beide Kopien sind unabhängig. Bei einem Umzug den Ort zentral ändern
und bei Bedarf in der Serie sowie in künftigen Turnieren ausdrücklich neu übernehmen.
Das JSON enthält ausschließlich die öffentlichen Felder aus `Venues::FIELDS`.
Auch eine spätere Terminverwaltung kann dieselbe Validierung und Kopierfunktion
verwenden. Es werden keine externen Karten- oder Kalenderdienste eingebunden.
