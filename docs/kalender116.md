# Vereinskalender in 1.1.0 RC6

## Termine finden

In der **Liste** öffnet ein Klick auf die Zeile oder die Eingabetaste die Details. Der vollständige Titel verlinkt auf die Einzelansicht. Die Schaltfläche **Datum** kehrt die chronologische Reihenfolge um. Das **Archiv** beginnt mit dem jüngsten vergangenen Termin. Unter **Monat** führen die Pfeile zum Nachbarmonat. Monat und Jahr lassen sich auch direkt auswählen. Mit **Heute** geht es zum aktuellen Monat.

Der Kalender beginnt montags. In breiten Spalten stehen bis zu drei Termine pro Tag. Über **weitere** oder die Tagesnummer öffnet sich die Tagesliste. Auf schmalen Seiten, auch neben Seitenleisten, ersetzen Punkte die Balken. Ein Pfeil am nächsten Tag steht für einen laufenden Termin. Ein Ende um genau Mitternacht belegt den Folgetag nicht.

Die Suche berücksichtigt Titel, Kurztitel, Beschreibung, Ort und Kategorien. Innerhalb einer Gruppe reicht eine Übereinstimmung. Zwischen verschiedenen Gruppen müssen alle Bedingungen erfüllt sein. Einzelne Filter mit **×** entfernen oder **Zurücksetzen** verwenden. Bei einem Monatswechsel bleiben die Filter erhalten. Das öffentliche ICS-Abo übernimmt die gewählten Kategorien und den Suchbegriff. Es enthält keine gruppeninternen Termine oder internen Kontaktangaben.

## Termine pflegen

In den Komponentenoptionen das kurze **Datumsformat** und die **Zeitzone des Vereinskalenders** wählen. Voreingestellt sind 01-01-27 und Europe/Berlin. Ein Wechsel der Zeitzone interpretiert die vorhandenen Ortszeiten neu und beeinflusst deren UTC-Werte in ICS. Vorher mit den Abonnenten abstimmen.

Den **Kurztitel** bei Bedarf zusätzlich eintragen. Im Kalender und im Modul bleibt der vollständige Titel in den Details beziehungsweise über den Terminlink erreichbar. Beim Bearbeiten einer Kategorie eine Farbe wählen. Die kleinste Reihenfolgenummer gewinnt. Bei Gleichstand hat die Veranstaltungsart Vorrang, danach die kleinere Kategorie-ID. Ohne aktive Kategorie gilt Grau. Bestehende Standardkategorien erhalten Vorschlagsfarben, bis eine eigene Farbe gespeichert wird.

Bei 19:00 bis 02:00 setzt der Editor das Ende automatisch auf den Folgetag. Bei Änderung auf 23:00 geht es zurück auf den Starttag. Ein ausdrücklich gesetztes Enddatum bleibt erhalten. Bei gleichen Uhrzeiten das Enddatum ausdrücklich auf einen späteren Tag setzen. Eine automatisch ermittelte Dauer über 16 Stunden bestätigen. Maßgeblich ist die verstrichene Zeit, auch bei einer Zeitumstellung.

In **Weitere Spieltage und Abschnitte** einen Eintrag aufklappen. Einzeländerungen bleiben auf diesen Abschnitt beschränkt. Bei echten Wiederholungen lassen sich Uhrzeiten mit Vorschau und Bestätigung auf diesen und folgende oder auf alle zukünftigen passenden Termine übertragen. Vergangene und bereits begonnene Termine, abweichende Zeiten, Orte, Bezeichnungen, Notizen und Status bleiben ausgenommen. Für eine Verlegung das Datum einzeln ändern. Einen entfallenden Wiederholungstermin als **Abgesagt** markieren. Dadurch erhalten Abonnenten eine Stornierung mit derselben UID.

Für Kategorien gelten H17 oder bei Mannschaften H18, für geänderte Termine H08, für Absagen H09 und für Wiederholungen H11 bis H13 zusätzlich zu den bisherigen Bearbeitungs- und Veröffentlichungsrechten. Wiederholungen werden weiter als einzelne Abschnitte mit stabiler Kennung gespeichert. Farben und Kurztitel ergänzen die vorhandenen JSON-Daten. Eine Änderung der Tabellen und eine Neuberechnung historischer Daten sind nicht erforderlich.
