# Turnierorganisation ab MateMate Chess 1.0.1

## Beginn und Spieltage

Bei der Neuanlage ist die Ortszeit am Spielort erforderlich. Das gilt auch beim Erstellen einer Trostrunde. Im Backend lassen sich die Angaben unter **Turnierbeginn, Bedenkzeit und Verantwortliche ändern** anpassen.

| Eingabe | Voranmeldezeit | Öffentliche Anzeige |
| --- | ---: | --- |
| 17:00 | 30 Minuten (Vorgabe) | Anmeldung ab 17:00 · Beginn ab 17:30 |
| 14:00 | 0 Minuten | Beginn ab 14:00 |
| 31.12.2026 um 23:45 | 30 Minuten | Anmeldung ab 23:45 · Beginn ab 01.01.2027 00:15 |

Die Voranmeldung gilt für die Anmeldung vor Ort. Sie beeinflusst die Online-Anmeldung nicht. Der Assistent unter **Spieltage planen** übernimmt den errechneten Beginn sofort. Bei mehreren Tagen verwendet er ab dem zweiten Spieltag die eingegebene Uhrzeit ohne Zuschlag. Eine individuell überschriebene Uhrzeit im Assistenten gilt für alle vorgeschlagenen Tage.

Eine Änderung der Uhrzeit oder der Minuten verschiebt bestehende Runden nicht. Prüfe deshalb den Rundenplan. Passe bei Bedarf einzelne Termine an oder erzeuge einen neuen Vorschlag, prüfe die Vorschau und bestätige das Ersetzen vor dem Speichern. Bereits gespielte Runden bleiben geschützt.

## Turnierverantwortliche

Klappe die gewünschte Rolle auf. Für die Turnierleitung und acht Schiedsrichterrollen kannst du jeweils Name, E-Mail und Telefon unabhängig eintragen. Dazu ist kein Konto erforderlich. Leere alle Felder der Rolle und speichere, um sie zu entfernen.

Bei veröffentlichten Turnieren sind eingetragene Namen öffentlich sichtbar. E-Mail und Telefon sind zunächst privat. Gib jeden Kontaktweg einzeln frei und prüfe beim Wechsel einer Person die gesetzten Häkchen. Ohne sichtbare Angaben entfällt der Abschnitt.

## Punkte korrigieren

In der Spielleitung sowie im Backend ändern die Pfeiltasten und die Schaltflächen den Wert um jeweils 0,5 Punkte. Direkte Eingaben wie −0,25 (mit Tastaturminus) oder 1.75 sind weiterhin mit bis zu zwei Nachkommastellen möglich. Die Begründung wird öffentlich angezeigt. Es gelten weiterhin die vorhandenen Berechtigungen und Turnierregeln.

## Aktualisierung von 1.0.0

Die Tabelle `#__matemate_tournaments` erhält `registration_minutes` (Vorgabe in der Datenbank 0) und `officials` (optionales JSON in einer Textspalte). Für vorhandene Turniere bleiben Ortszeit, Spieltage und Rundenzeiten unverändert. Ohne hinterlegte Uhrzeit erscheint weiterhin nur das Datum. Der interne Importpfad ohne Formularart und ohne Zeitfeld kann historische Datensätze weiterhin ohne Uhrzeit anlegen. Neue Turnierformulare schlagen 30 Minuten vor. Ortszeiten werden wie im Spieltagsplan als lokale Uhrzeiten ohne Umrechnung in die Browserzeitzone behandelt.
