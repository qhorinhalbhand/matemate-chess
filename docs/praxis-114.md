# RC4 im Vereinsbetrieb

## Rollen und Mannschaften

1. Als Administrator unter Benutzer & Rechte den Joomla-Benutzer oder die Gruppe und das Profil Spielleiter wählen. Geltungsbereich und wirksame Rechte prüfen. Vor Aktivierung eine zweite Administration und die Rückfallmöglichkeit prüfen. [Rechte](rechte110.md)
2. Unter Spielerkonten eine eindeutige Verbindung über die jeweiligen IDs herstellen. Die Namensgleichheit genügt nicht. Im Spielerbestand die Mitgliedschaften prüfen. Höchstens 250 markierte Personen gemeinsam ändern. Leere Datumsfelder bleiben unverändert. Eintritt und Spielrecht separat belegen.
3. Unter Vereinsmannschaften die Saison mit Anfang, Ende und Bezugsjahr anlegen. Mannschaft mit Nummer, Wettbewerb und Brettanzahl melden. Bei Übernahme die Vorschau, Mitgliedschaften und den aktuellen Regelstand kontrollieren. Zeitkontrolle einschließlich Inkrement und weiterer Stufen als Text eintragen. Beginn, Karenz und geplante Dauer separat angeben.
4. Mannschaftsführung auswählen, Spieler und Joomla-Konto prüfen, Zeitraum und Stellvertretung festlegen. Kontaktfreigabe und automatische Rechte bewusst wählen. Zeitgrenzen nach UTC prüfen. Den Zugriff mit einem eigenen Mannschaftsführerkonto gegen eine fremde Mannschaft testen.
5. Als Mannschaftsführer die Mannschaftsliste oder den Kader vorbereiten. Nach DWZ und Elo suchen. Die öffentliche Sichtbarkeit ist für aktive Mitglieder unerheblich. Bei Unklarheiten den Spielleiter um Prüfung bitten.
6. Als Spielleiter die Gesamtrangliste öffnen. Die DWZ-Vorbelegung ergänzt freie Stammplätze. Pfeile oder Ziehen und Zielauswahl verwenden. Durchschnittswerte kontrollieren. Platz schützen markieren und speichern. Vor Verschiebungen einen bestehenden Schutz erst separat entfernen und speichern.
7. Spieltag anlegen. Gegner, Datum, Uhrzeit und Heim- bzw. Auswärtsspiel prüfen. Eine gemeinsame Verbandsrunde innerhalb derselben Wettbewerbsgruppe bei Verlegungen beibehalten. Verfügbarkeit je Spalte speichern. Vorläufige Antworten sind keine Nominierung.
8. Liste einreichen und durch Berechtigte prüfen, intern freigeben und aktivieren. Vorläufige Antworten kontrollieren. Ersatz aus tieferen Mannschaften anfragen, Antwort, Rangfolge und Terminüberschneidungen prüfen. Tatsächlichen Einsatz separat dokumentieren. [Mannschaftsregeln](mannschaften-113.md)

## Turnierbetrieb

1. Unter Turniere zwischen Übersicht und Neu wählen. Aus Vorlage oder leer starten. Zeit, Spieltage, Ort, Wertung und Veröffentlichung in der Zusammenfassung prüfen. Eine [Chess960-Stellung](chess960-114.md) erst nach Kontrolle freigeben.
2. Unter Teilnehmer den dauerhaften Rücktritt aufklappen, Wirkung ab der nächsten noch offenen Auslosung prüfen, gegebenenfalls einen internen Grund eintragen und bestätigen. Bei festen Paaren betrifft dies beide Spieler. D08 ist von der Pause D07 getrennt. Vor der nächsten Auslosung kann die Korrektur den vorherigen Aktivstatus wiederherstellen. Danach greifen Sperren. Bereits ausgeloste Partien bei Bedarf ausdrücklich kampflos melden. Vorab festgelegte Berger-Pläne, Whist, K.-o.-Bäume und strenge Regelprofile erlauben keinen pauschalen automatischen Rücktritt. Keine stillen Umbauten.
3. Unter PDF / TRF die gewünschte Unterlage wählen. Im neuen Fenster über Strg+P das Ziel Als PDF speichern und A4 auswählen. Bei breiten Tabellen Querformat prüfen. Für Seitenzahlen gegebenenfalls Kopf- und Fußzeilen des Browsers aktivieren. Interne Unterlagen nur geschützt speichern. Die öffentliche Druckfunktion verwendet ausschließlich die sichtbare Turnierseite mit deren Namensschutz.
4. Notfallunterlagen nach jeder Auslosung lokal sichern. Die Runden enthalten die Gegner- und Farbhistorie bzw. Tandempartner, Ergebnisse und Freilose. Offene Ergebnisse von Hand ergänzen. Vor dem Fortsetzen Punkte und Gegner abgleichen. Keine automatische oder amtliche FIDE-Auslosung auf Papier.
5. TRF16 im abgeschlossenen Einzelturnier wählen. Die Datei lokal prüfen. Es findet keine Übermittlung statt.

## Formate und Datenschutz

[TRF16 der FIDE](https://www.fide.com/FIDE/handbook/C04Annex2_TRF16.pdf) dient dem Austausch. Unterstützt sind Einzel-Schweizer, einfache und doppelte Einzel-Rundenturniere für Klassik, Blitz und Rapid mit einer Begegnung pro Person und Runde. Keine K.-o.-Phase, Doppelpartien innerhalb derselben Runde, Sonderdisziplinen oder Tandem. Startnummern folgen der gespeicherten Berger-Folge bzw. der Setzliste. FIDE-Werte stammen aus der Anmeldung, IDs aus aktuellen expliziten FIDE-Verknüpfungen. Leere IDs bleiben leer. Keine erfundenen Verbände, Geburtsdaten oder Schiedsrichter. Fehlende Pflichtangaben vor jeder externen Verwendung nachprüfen. Kein amtlicher Meldebericht. Namen werden für das 33-Byte-Feld vereinfacht und gekürzt. Nicht zuordenbare Zeichen werden durch ? ersetzt. U bezeichnet ein ausgelostes Freilos, Z eine Runde ohne Paarung. + und - bezeichnen kampflose Ergebnisse. Zeilen enden in CRLF.

Die Druckausgabe verwendet das lokale Vereinsbranding, Systemschriften, Unicode-Schachzeichen und den PDF-Druck des Browsers. Keine neue Bibliothek, keine Schriftdateien und keine externe Schnittstelle. Druckerabhängige Unterschiede sind möglich. Interne Ansichten verlangen die jeweiligen K-Rechte sowie Zugang zum Turnier und zu Teilnehmernamen. Vereinsunterlagen verwenden O28.

## Datenmodell und Transfer

Keine neuen Tabellen erforderlich. Die vollständige lokale Sicherung enthält die Chess960-Daten in opening_plan, Rücktritt und Korrekturen in decisions_json sowie tournament_active. Die Mannschaftsdaten einschließlich Links, Aufstellungen, geschützter Listenplätze, Spielbedingungen, Verfügbarkeiten und befristeter Führung liegen in club_records. Automatische Rechte werden aus der lokalen Ernennung abgeleitet. Kontoverknüpfungen und Rechte bleiben lokal. Bei einer Wiederherstellung mit geänderten Berechtigungsdaten die Rechteprüfung beachten.

Portable Turnier- und Serienarchive übernehmen nur veröffentlichte Chess960-Nummern und den sportlichen Rücktrittsstatus ohne interne Gründe und Benutzerkennung. Importierte Historien sind schreibgeschützte Dokumente. Druckausgaben werden bei Bedarf erzeugt. Eine vollständige externe Joomla-Sicherung einschließlich aller Logos bleibt erforderlich.
