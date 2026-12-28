# Individuelle Turnierspieltage ab 1.1.0-rc.8

## Sechs Freitage planen

1. Im Turnier die Spieltage öffnen und „Wiederkehrende Spieltage“ wählen. Im Bereich „Planungshilfe“ den 08.01.2027 als Start und den 30.07.2027 als letzten Tag angeben.
2. Sechs Runden, höchstens eine Runde pro Tag, Beginn 19:15 Uhr, geschätzte Rundendauer 300 Minuten und Pause 0 einstellen. Das späteste Ende bleibt leer. Die Vorschau zeigt 00:15 Uhr am Folgetag.
3. „Monatlich am gleichen Wochentag“ mit Abstand 1 wählen. Das Startdatum bestimmt den zweiten Freitag. „Termine vorschlagen“ zeigt den 08.01., 12.02., 12.03., 09.04., 14.05. und 11.06.2027.
4. Auswahl prüfen und „Übernehmen“ anklicken. Damit wird der Entwurf im Formular geändert. Erst nach dem Speichern ist er dauerhaft hinterlegt. Bei vorhandenen Spieltagen die Gegenüberstellung prüfen und die Änderung bestätigen.
5. Turnier erneut öffnen. Die Dauer lässt sich für vorgeschlagene Runden einzeln korrigieren. In der Turnieransicht und ihrem Ausdruck steht bei einem Ende am Folgetag auch dessen Datum. Für eine öffentliche Kalenderquelle muss in der Turnierübersicht unter „Webfreigabe“ der Wert „Öffentlich“ stehen. Der sportliche Status wird separat angezeigt.

## Wiederholungen und Grenzen

- Täglich oder alle X Tage zählen ab dem Startdatum. Wöchentlich, alle zwei Wochen oder alle X Wochen beziehen sich auf die Montag bis Sonntag laufende Woche des Starts. Ohne Auswahl gilt der Wochentag des Starts. Mehrere Wochentage sind möglich.
- Bei beiden Monatsvarianten gilt der Abstand in Monaten. Beim gleichen Kalendertag bleibt die Tageszahl erhalten. Beim gleichen Wochentag bleibt dessen Position im Monat erhalten. Fehlt der 31. oder der fünfte Freitag, entfällt dieser Monat. Der nächste Abstand zählt weiterhin vom ursprünglichen Startmonat.
- „Letzter Tag“ begrenzt die Startdaten der Wiederholungen. Die Runden eines solchen Termins dürfen über Mitternacht hinauslaufen. Eine Runde nach Mitternacht bekommt einen Eintrag unter ihrem tatsächlichen Startdatum. Mehrere Runden am selben Datum teilen sich einen Eintrag.
- „Spätestes Ende“ begrenzt die Belegung pro Termin. Für 00:15 Uhr nach einem Beginn um 19:15 Uhr zusätzlich „Ende am Folgetag“ markieren. Ohne Vorgabe gilt keine Mitternachtsgrenze. Runden, die sonst in die längere Pause hineinreichen, beginnen erst nach der Pause. Anfang und Ende dieser Pause müssen am selben Tag liegen. Die Pause in Minuten zwischen den Runden kann auch über Mitternacht reichen.
- Maßgeblich ist die Zeitzone des Vereinskalenders, standardmäßig Europe/Berlin. Anmeldung, Dauer und Minutenverschiebungen berücksichtigen verstrichene Minuten. Am 28.03.2027 ergibt 01:30 Uhr plus 90 Minuten in Berlin 04:00 Uhr. Nicht existente oder doppeldeutige lokale Rundenstarts erfordern eine andere Uhrzeit. ICS enthält eindeutige UTC-Zeitpunkte.
- „Termine verschieben“ kann einen ganzen Spieltag über eine Datumsgrenze bewegen. Würden die Angaben dadurch auf zwei Tage verteilt, zuerst getrennte Spieltage anlegen und die betroffenen Runden verschieben. Dadurch bleibt die Zuordnung von Tagesnotizen und Zusatzterminen eindeutig.
- Bei zu kurzem Zeitraum, ungültigen Zeiten oder Überschneidungen erscheint der Grund in der Planungshilfe. Ein gescheiterter Vorschlag ändert den bisherigen Plan nicht. Bis zu 255 Zeitfenster und 1 bis 1440 Minuten je geschätzter Rundendauer sind möglich.

## Speicherung und Prüfung

Die vorhandenen Datums- und Zeitfelder bleiben erhalten. Die optionale Liste `durations` in den Tagesmetadaten von `round_times` enthält geschätzte Minuten je Runde. Alte Daten ohne Dauer bleiben lesbar und bekommen keine erfundene Endzeit. Änderungen an begonnenen und abgeschlossenen Runden bleiben gesperrt.

`php tests/schedule.php` prüft Speicherung, erneutes Lesen, Zeitumstellungen, Schutz vor Überschneidungen, Darstellung und ICS. `python tests/schedule.py` bedient die PHP-Formulare in Chromium mit Browserzeitzone America/Chicago. Enthalten sind der obige Betreiberfall, Monats- und Jahreswechsel, Pausen, Fehlerfokus, erneutes Bearbeiten und die Tabelle der Webfreigaben. Der Formularlauf nutzt synthetische Daten und prüft die PHP-Serialisierung ohne Joomla-Datenbank.
