# Turniere korrigieren

Im Backend oder in der Turnierleitung das Turnier öffnen. **Turnier umbenennen** ändert nur den Titel und den Änderungszeitpunkt. Die ID in vorhandenen Links, Teilnehmer, Serien und Wertungen bleiben erhalten. Abgeschlossene und archivierte Turniere können Administratoren mit core.admin im Backend umbenennen.

## Format wechseln

1. Einen ungespielten Entwurf oder eine noch nicht gestartete veröffentlichte Runde zuerst in der Rundenverwaltung ausdrücklich zurücknehmen. Bei einem festen Plan gilt die Rücknahme für den gesamten ungespielten Plan. Bei K.-o. ist nur die erste unbegonnene Runde ohne abhängiges Trostturnier, Stichkampfergebnisse oder Folgerunden rücksetzbar.
2. **Disziplin und Austragungsformat ändern** öffnen und eine gültige Kombination wählen. Im strengen Profil ist der Wechsel gesperrt. Die bisherigen Einschränkungen beim Profilwechsel gelten weiter.
3. Vor der Bestätigung prüfen, ob Teams neu gebildet werden müssen. Der Wechsel zwischen Einzel, festen Teams, zugelosten Teams und wechselnden Partnern entfernt unvereinbare Teambildungen. Die angemeldeten Spieler, manuelle Setzwerte und Punktkorrekturen bleiben erhalten. Beim Verlassen eines Vorgabeturniers entfällt die Eröffnungsplanung.
4. Setzung, Feinwertungen, Rundenzahl, Zeitkontrolle und Wertungsmodus vor dem Auslosen prüfen. Der Zeitplan bleibt erhalten. Die Planungshilfe verwendet beim erneuten Aufruf die aktuelle Konfiguration. Neue Tandem- und Chess960-Formate aus einem extern gewerteten Einzelmodus starten intern gewertet. Eine bestehende explizite Entscheidung für ungewertet bei Tandem oder Chess960 bleibt erhalten. Der Wertungsmodus kann vor dem Start geändert werden.

Die Komponente prüft Berechtigung und POST-Token, sperrt den Turnierdatensatz und prüft Version, Spielstatus und Abhängigkeiten vor dem Speichern. Bei zwischenzeitlichen Änderungen die Seite neu laden. Die Setzung wird aus den Anmeldewerten neu berechnet. Kompatible Ranglisten- und Informationsspalten bleiben in ihrer Reihenfolge bestehen. Neue K.-o.-Formate erhalten Vorgaben, beim Wechsel innerhalb eines Einzel-K.-o. bleiben unter anderem Platzierung und Qualifikation erhalten.

## English

Use **Rename tournament** to keep existing links and records. Completed events require an administrator in the backend. Before changing discipline or format, explicitly withdraw the untouched draw if allowed. Changing the team structure can dissolve incompatible teams while keeping registered players. Check seeding, tie-breaks, schedule and rating mode before starting. Strict events, started games and dependent brackets are protected.
