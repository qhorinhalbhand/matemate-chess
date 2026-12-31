# Manuelle Abnahme 1.1.4 auf dem Testserver

## A bis D · zuerst den Fehler aus 1.1.3 nachstellen

Auf einer isolierten Installation mit gesicherter Datenbank und 16 aktiven Testspielern arbeiten. Joomla 6.2.2 oder höher, Kompatibilitätsplugin aus, PHP 8.5.14 und MySQL mit InnoDB. Testmails vor der ersten Anmeldung an eine kontrollierte Adresse umleiten. Browser, Sprache, Inhaltsbreite, Rolle und Paketprüfsumme protokollieren.

- [ ] **B** Im Backend Turniere → Neu → Mannschaft wählen. „PSV Mannschaftsturnier 2027“, 02.01.2027, 18:30 Uhr, 5+3, vier Bretter, Rundenturnier, 2/1/0, Veröffentlichung und Kalender aktivieren. Noch keine Teilnehmer anlegen. Speichern. Erwartet wird ein geplantes Turnier mit leerem Pool.
- [ ] **D** Abgemeldet Turnierliste, Detail und Januar 2027 im Vereinskalender prüfen. Titel, Datum und Beginn müssen übereinstimmen. Veröffentlichung zurücknehmen und dieselben Links als Gast prüfen. Anschließend wieder freigeben.
- [ ] **A** Als berechtigter Turnierleiter im regulären Frontend öffnen. Vier Bretter und Spielerpool müssen sichtbar sein. Ein Zweierformular für Tandem wäre ein Abbruchgrund. 16 Spieler markieren und gemeinsam hinzufügen. Die Seite bleibt geöffnet. Erwartet werden 16 im Pool, 0 zugeordnet, 16 frei, vier mögliche volle Teams. Bei einer Fehlermeldung Uhrzeit, Benutzerrolle und Schritte festhalten.
- [ ] **C** Zufallsvorschau zweimal erzeugen, die 16 Namen je einmal zählen. Dann die Vorschau nach Spielstärke wählen und übernehmen. Vier Kader zu je vier Spielern prüfen. Nach Team 1 filtern, dann freie Spieler prüfen. Erwartet werden vier bzw. null Einträge.
- [ ] **A/C** Runde 1 auslosen. Zwei Mannschaftsbegegnungen und acht Brettpartien erwarten. Bei abwechselnden Farben an allen Brettern Weiß gewinnen lassen. Jede Begegnung endet 2 zu 2. Die Tabelle zeigt je Team 1 MP und 2 BP. Eine Eingabe vor dem Rundenwechsel korrigieren und zurückstellen. Ergebnisse einzeln ohne Seitenwechsel speichern.
- [ ] **D** Runden 2 und 3 ebenfalls mit Weißsiegen durchführen. Nach dem letzten Ergebnis abschließen. Sechs Begegnungen und 24 Brettpartien, je Team 3 MP und 6 BP. Öffentliche Abschlusstabelle, Archiv, Ausdruck und Projektion mit der Turnierleitung vergleichen. Die Serienprüfung unter G mit genau diesem Turnier durchführen.

## A · Rechte und Fehlermeldungen

- [ ] Mit Ergebnishelfer ohne Spielerleserecht ein Aliasturnier öffnen. Im Dokument und in der Antwort dürfen keine Klarnamen oder internen Entscheidungsgründe auftauchen. Unberechtigte Kaderänderungen müssen scheitern.
- [ ] Ein Turnier mit leerem Kader auslosen und eines mit offenem Ergebnis fortsetzen. Die Meldung soll jeweils die fehlende Voraussetzung benennen.
- [ ] „Polizeisport-Verein Duisburg 1920 e. V.“ in der Spielerauswahl prüfen. Keine buchstabenweisen Umbrüche. Tabulator und sichtbaren Fokus bei hellem und dunklem Design prüfen.

## B · Editor

- [ ] System nacheinander auf Schweizer System, Gruppen mit K.-o. und Rundenturnier stellen. Rundenzahl, Gruppen, Quote und Entscheidungskette nur im passenden Modus erwarten. Eigene Farbfolge WBWB eingeben und Sitzvorschau prüfen.
- [ ] Zeit, Ort, Funktionsträger und Kalenderangaben ändern, speichern und erneut öffnen. Ungewerteten Modus kontrollieren. Für festes Tandem den Tandemeditor verwenden.

## C · Kader

- [ ] Zweites Turnier mit vier leeren Mannschaften anlegen. Spieler einzeln und gemeinsam aufnehmen. DSB, FIDE und Gast mit synthetischen Testdaten erproben. Doppelaufnahme muss verhindert werden.
- [ ] Vereins- und Serienteam kopieren. Ersatzspieler ergänzen. Einen Stammspieler gegen den Ersatz tauschen und die früheren Aufstellungen sowie die Ursprungskader vergleichen.
- [ ] Bei 17 Spielern auf vier Mannschaften verteilen. Kein Spieler darf doppelt auftauchen. Fehlende Wertungszahlen und die Reihenfolge der Ersatzspieler prüfen.

## D · Öffentlichkeit

- [ ] Vor, während und nach dem Turnier als Gast und als Turnierleiter vergleichen. Freilose, Berliner Wertung, Korrekturen und Sieger sollen zusammenpassen. Zusätzlich ein Jugendturnier mit geschützter Sichtbarkeit prüfen.

## E · Kampfnamen

- [ ] Stammdaten öffnen. Zehn Themen mit je 120 Einträgen erwarten. Eigenes Thema, Sammelerfassung, Suche, Deaktivierung und Mehrfachzuordnung prüfen. Beim Zählen gemeinsam verwendete Namen nur einmal berücksichtigen.
- [ ] Nur Kampfnamen auswählen, Weihnachten und Winter kombinieren. Profilnamen, manuelle Vergabe, Fixieren, Neuauslosung und Wiederherstellung testen. Mit zwei Namen und vier Spielern den nummerierten Überlauf prüfen. Nach Katalogänderung und Reparaturinstallation müssen bestehende Vergaben erhalten bleiben.

## F · Teamnamen

- [ ] Im Mannschaftseditor individuelle und zufällige Teamnamen aktivieren. Einen Namen ändern, fixieren und neu laden. Einen identischen Namen bei einem zweiten Team probieren. Erwartet werden eine Ablehnung und unveränderte Besetzungen.
- [ ] Dieselbe Prüfung mit festen Tandempaaren durchführen. Monster-DYP und wechselnde Partner dürfen keine dauerhaften individuellen Teamnamen erhalten.

## G · Serien

- [ ] Eine Einzelserie und eine Teamserie mit je drei geplanten Turnieren und 15 Punkten für Platz 1 veröffentlichen. Das erste Turnier in beide Serien aufnehmen. In der Teamserie die vier Teams ausdrücklich anlegen und zuordnen. Bei geteiltem ersten Rang und ohne Bonus 16 Einzel- und vier Teamwertungen zu je 15 Punkten erwarten.
- [ ] Zweites Turnier mit Ersatzspielern verknüpfen, vorhandene Teamidentitäten wählen, ein Team umbenennen. Keine zweite Identität und keine Punkte für ungenutzte Ersatzspieler erwarten. Strenge Stammregel gegen geänderte Aufstellung testen. Streichwertung und Teilnahmebonus separat einschalten.
- [ ] Einzelturnier in eine Teamserie einzuhängen versuchen. Es darf keinen Serienplatz belegen.

## H · Voranmeldungen

- [ ] Joomla-Mailversand konfigurieren. Im Komponentenbereich Testmail einschalten und eine kontrollierte Testadresse setzen. Zwei intern erfasste Anmeldungen mit verschiedenen Testadressen, Limit 1, Verifikation, automatische Freigabe, Warteliste und Nachrücken testen. Ausschließlich der Testempfänger darf Nachrichten erhalten.
- [ ] Link per GET aufrufen. Erst der Bestätigungsknopf darf den Status ändern. Link erneut anwenden und nach 24 Stunden testen. Zweite Anmeldung bestätigen. Die erste zurückziehen und automatisches Nachrücken kontrollieren. Anschließend mit manueller Freigabe und zwei gleichzeitig geöffneten Sitzungen wiederholen.
- [ ] Wunschname vor der Freigabe privat. Nach Freigabe zusätzlich Einwilligung und Anzeigeoption prüfen. Keine E-Mail-Adresse öffentlich. Anwesenheit und Startlistenübernahme erst nach tatsächlicher Prüfung markieren.
- [ ] Separater Kalendertermin mit drei Plätzen. Eine Person mit zwei Begleitpersonen füllt das Limit. Es dürfen keine Spieler oder Mitglieder entstehen. Testversand bewusst fehlschlagen lassen und Rückmeldung prüfen.

## I · Betrieb

- [ ] 375, 768, 1366 und 1920 Pixel jeweils hell und dunkel, Seitenleiste geöffnet und geschlossen. Filter, Scrollposition, Tastatur, Formulare und lange Vereinsnamen prüfen.
- [ ] Zwei Ergebnishelfer auf verschiedenen und danach auf demselben Brett testen. Verbindung während des Speicherns unterbrechen. Vor einem neuen Versuch den gespeicherten Stand prüfen.
- [ ] Neuinstallation und Direktupdate einer belegten Kopie von 1.1.0 getrennt prüfen. Identisches Paket erneut installieren. Rollen, Verlauf, Datenbestände und deaktiviertes Kompatibilitätsplugin vergleichen.

Für jede Abweichung Arbeitspaket, Schritte, Soll, Ist und anonymisierten Screenshot notieren. Keine Bestätigungslinks, Zugangsdaten oder privaten Angaben im Fehlerbericht.
