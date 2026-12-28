# Vereinsmannschaften in 1.1.0

## Neuerungen in 1.1.0

Vor der Saison [Ranggruppen und Brettanzahl](aufstellung110.md) festlegen, für Jugendmannschaften die Altersklasse wählen. Ein Mannschaftskader ist für Termine optional. [Automatische Dauer, Farben und Gegnerstammdaten](vereine110.md) sparen Eingaben.

## Eine Saison einrichten

Die Spielleitung legt unter **Vereinsmannschaften → Saisons** eine Bezeichnung, Beginn, Ende und Bezugsjahr an. Wer selbst eine Mannschaft starten soll, braucht die aktive [Rolle Mannschaftsführer mit O29](rechte110.md). Ein Joomla-Konto mit Frontend-Zugang genügt. Die Rollenverwaltung muss aktiviert sein. Eine vorherige Bindung an eine Mannschaft ist für diesen Auftrag nicht erforderlich.

1. Im Frontend **Meine Mannschaften → Mannschaften** öffnen. Mannschaftsname und Saison wählen. Liga ist Freitext. Bei Selbstanlage wird das Konto automatisch zuständig. Die Spielleitung kann Leitung und Stellvertretung zuweisen.
2. Heimspielort, übliche Uhrzeit und Bedenkzeit einmal hinterlegen. Links mit Bezeichnung und vollständiger URL eintragen und mit den Pfeiltasten anordnen. Der Kalender ist zunächst ausgeschaltet.
3. **Spieler** öffnen, nach Namen suchen und die gewünschten Personen markieren. Die Vorauswahl ist nach DWZ sortiert. Rolle und Reihenfolge sind optional. Nicht markierte Personen werden beim Speichern aus dieser Mannschaft entfernt. Die optionale Mitgliederkartei wird nicht vorausgesetzt.
4. **Spieltermine** öffnen. Datum und Gegner eintragen, bei Bedarf auf Auswärts umstellen. Den nächsten Spieltag hinzufügen oder eine Zeile duplizieren. Bei einer Kopie auch das Datum prüfen. Für neun Spieltage acht Zeilen ergänzen und den gesamten Spielplan einmal speichern. Die Schaltfläche zum Sortieren ordnet nach Startzeit. Das Entfernen wird erst mit dem Speichern wirksam.
5. Unter **Details und Anreise** Treffpunkt, Reise, Raum, abweichende Uhrzeiten und Hinweise pflegen. Die voraussichtliche Dauer bestimmt bei bekannter Startzeit das Kalenderende. Sie ist unabhängig von der Schachbedenkzeit. Auswärtsspielorte lassen sich auswählen, neu speichern oder frei angeben.
6. Unter **Verfügbarkeit** für den jeweiligen Spieltag Offen, Verfügbar, Verhindert oder Unsicher eintragen. Nach Verschiebung die Verfügbarkeit erneut erfragen. Bei parallelen Änderungen den aktuellen Stand neu laden und Einträge abgleichen.

## Kalender und Saisonwechsel

Die Voreinstellung kann pro Spiel überschrieben werden. Nur öffentliche Spiele gelangen in öffentliche Feeds. Für die Mannschaftsansicht braucht ein Spieler eine eindeutige aktive Kontoverknüpfung und einen Platz in der Mannschaft. Die Leitung allein ist kein Nachweis. Ohne eindeutige Zuordnung bleibt der Termin geschützt. Interne Hinweise, Treffpunkt und Anreisedaten werden nicht in die öffentliche Beschreibung übernommen. Für öffentliche Informationen das gesonderte Feld verwenden.

Über **Bearbeiten → In neue Saison übernehmen** die nächste Saison und gewünschte Daten auswählen. Liga, Links, Beschreibung und Kalenderfreigabe bewusst übernehmen. Die Mannschaftsidentität bleibt gleich, die Spieltage werden nicht kopiert. Befristete RC7-Zuweisungen müssen neu erteilt werden. Frühere bloße Veröffentlichungswünsche ohne bestätigte Kalenderfreigabe erteilen keine Freigabe. Unter Archiviert kann eine archivierte Mannschaft wiederhergestellt werden. Endgültiges Löschen benötigt gesonderte Rechte und Bestätigung.

## Daten und Grenzen

Die vorhandenen Datensätze team, season, entry und fixture in #__matemate_club_records speichern Vereinsidentität, Saison, saisonabhängige Eigenschaften und Termine. Das Feld payload enthält unter anderem Führung und Rechteausnahmen, optionale Spielerlisten, Verfügbarkeiten, Farben, Links und Sichtbarkeit. Kalenderereignisse sind über die Spiel-ID verknüpft. Änderungen laufen mit Versionskontrolle in einer Transaktion. Keine destruktive Migration.

Seit RC8 sind verbindliche Meldelisten, Regelprofile, NRW-Rangnummern, Kadergrenzen, Ersatz- und Festspielprüfungen, Nominierungen, Freigaben und Verbandsrunden deaktiviert. Die Vereinsliste dokumentiert organisatorische Zuordnungen. Die Spielberechtigung beim Verband ist getrennt zu prüfen. Historische Daten und Regeltests bleiben erhalten.
