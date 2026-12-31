# Manuelle Abnahme 1.1.3

Prüfplan für den isolierten Testserver. Alle Kästchen sind offen. Fehlende Funktionen als blockiert protokollieren. Für jeden Lauf Paket-Hash, Benutzerrolle, Browser, Bildschirmbreite und Abweichungen notieren.

## A · Navigation
- [ ] Zwei Joomla-Menüs anlegen. Im ersten nur Turniere und Kalender aktivieren, im zweiten die Navigation ausblenden. Als Gast und als Turnierleiter aufrufen, Itemid und Rücksprung prüfen.
- [ ] Global alle individuellen Punkte ausschalten und speichern. Auf leer bleibende Auswahl prüfen. Geschützte Ziele direkt als Gast testen.

## B · Kalender
- [ ] Einen Heimkampf mit Kurztitel U16 und einen öffentlichen Blitzabend eintragen. Automatische Turnieranzeige umschalten und Liste, Detail und ICS auf Dubletten prüfen.
- [ ] Eine PDF hochladen, ersetzen und entfernen. Umbenannte Textdatei ablehnen. Nach Entzug der Freigabe den alten Download als Gast erneut aufrufen.

## C · Mannschaftsseiten
- [ ] Team Nord für zwei benachbarte Spielzeiten kopieren. Ein Menü auf automatische Saison, ein zweites auf die alte Saison setzen. Kader nur im zweiten Eintrag freigeben. Namen, Ligaverweis, Termine und Saison am Stichtag prüfen.
- [ ] Sichtbarkeit eines Spielers entziehen und HTML sowie Direktlink als Gast kontrollieren.

## D · Turnierleitung
- [ ] 20 Spieler nacheinander mit Suche, Pfeiltaste und Enter anmelden. Fokus, Doppelklick, Gast, Abmeldung und Pause prüfen. Browser-Netzwerkprotokoll erhalten.
- [ ] Mit zwei Konten verschiedene Bretter gleichzeitig melden. Danach dasselbe Brett widersprüchlich melden und den Konflikt prüfen. Bei langsamer Verbindung Filter und ungespeicherte Eingaben beobachten.

## E · Beamer
- [ ] Acht Teilnehmer, K.-o., zwei Partien je Duell. Beide Partien mit Weißsieg werten, Stichkampf und Sieger prüfen. Bei 1366 und 1920 Pixeln Baum und Seitenwechsel kontrollieren.

## F · Mannschaftsturniere
- [ ] Vier Teams mit vier Brettern und einem Ersatzspieler als Rundenturnier mit 2/1/0 anlegen. Rangfolge erhalten, Brett zwei auslassen und Ersatz nachrücken lassen. Doppelte Besetzung ablehnen. Kader später ändern und alte Aufstellungen vergleichen.
- [ ] Im K.-o. aus Teamsicht Sieg, Remis, Remis, Niederlage eintragen. Erwartet werden 2 zu 2 und Berliner Wertung 6,5 zu 3,5. Vier Remis ergeben 5 zu 5 und erfordern den nächsten Entscheidungsschritt.
- [ ] Farben WSWS einstellen. Sitzfolge spiegeln und danach Weiß auf dieselbe Tischseite setzen. Brettgewichte und Wertung müssen unverändert bleiben.
- [ ] Zusätzlich 6×3 doppelrundig, 8×4 Blitz-K.-o., 12×6 und 13×4 Schweizer System sowie 16×4 Gruppen mit K.-o. prüfen. Freilose, kampflose Ergebnisse, Abschluss und Ausdruck abgleichen.

## G · Tandem
- [ ] Acht feste Paare doppelrundig spielen lassen. Pro Gegner zwei Begegnungen und unveränderte Teams prüfen.
- [ ] Monster-DYP mit 17 Spielern über 17 Runden simulieren. Pausen, Partner und Gegner je Spieler zählen. Mit 16 Spielern über 15 Runden vergleichen.

## H · Installation und Regression
- [ ] Auf getrennten Kopien frisch installieren und von befüllter 1.1.0 aktualisieren. Identisches Paket erneut installieren. Vor und nach jedem Schritt compat6 aus, Bestand, Rechte, Archiv und Wertungen kontrollieren.
- [ ] Bei 18, 32, 40, 64 und 100 Teilnehmern Klick bis Bestätigung, übertragene Bytes und Neuladungen mit derselben Konfiguration unter 1.1.2 vergleichen.
