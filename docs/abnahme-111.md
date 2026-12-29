# 1.1.1 auf dem Testserver prüfen

Bitte nur künstliche Daten oder eine abgeschottete Testkopie verwenden. Keine Produktivinstallation. Fehler mit Rolle, Ansicht, Sprache, Browser, Bildschirmbreite und anonymisierten Beispielen unter [#111](https://github.com/qhorinhalbhand/matemate-chess/issues/111) oder [#112](https://github.com/qhorinhalbhand/matemate-chess/issues/112) melden.

## Installation

- [ ] Joomla 6 ab 6.2.2, PHP 8.4 oder 8.5 und MySQL ab 8.0.13 mit InnoDB prüfen. Installationsdatei und SHA-256 vom Pre-Release vergleichen.
- [ ] Einmal frisch installieren. Danach auf separater Kopie mit Daten aus 1.1.0 testen. Dateien und Datenbank zusammen sichern, laufende Turniere beenden, Paket direkt installieren. Keine Deinstallation.
- [ ] Spielerzahlen, Mitgliederdaten, Mannschaften, Turnierhistorien, Berechtigungen und alte Kalenderverknüpfungen vergleichen. Die Übersicht muss 1.1.1 Pre-Release anzeigen. Für die nächste Teststufe wieder von 1.1.0 ausgehen.

## Kalender

- [ ] Veröffentlichtes Blitzturnier mit Termin anlegen. „Im Vereinskalender anzeigen“ steht auf Ja. Liste, Monatsblatt, Modul, Detail und ICS als Gast vergleichen. In einer Kopie und einer Vorlage auch die Einstellung Nein prüfen.
- [ ] Zwei Runden an einem Tag, einen zweiten Spieltag und ein Ende nach Mitternacht eintragen. Erwartet wird ein Eintrag pro Spieltag. Beginn, Ort und Dauer ändern, zweiten Spieltag entfernen und Abo aktualisieren.
- [ ] Turnier einer veröffentlichten Serie mit Farbe und Kategorien zuordnen. Danach am Turnier eine andere Farbe wählen. In einem Jugendmenü und im allgemeinen Kalender die Filter vergleichen.
- [ ] Einen redaktionellen Termin verknüpfen, Titel und Beschreibung ergänzen. Turnier verschieben, absagen, ausblenden und wieder einblenden. Status und redaktionelle Angaben kontrollieren. Bei einer privaten, archivierten oder gruppenbeschränkten Verknüpfung darf keine neue öffentliche Kopie entstehen.
- [ ] Abgeschlossene Ergebnisse und vergangene Termine im Archiv prüfen. Ein löschbares Testturnier entfernen. Die automatische Anzeige entfällt, die verknüpfte Redaktion bleibt als archivierter Entwurf erhalten.

## Spieler

- [ ] Für vier reguläre Testspieler alle Kombinationen der beiden Schalter speichern. Ausgeloggt suchen und die Profiladresse direkt aufrufen. Nur Verzeichnisfreigabe erlaubt ein vollständiges Profil, sofern die Namensfreigabe dies ebenfalls erlaubt. Eine reine Ranglistenfreigabe zeigt keinen Profillink.
- [ ] Schutzregeln für Jugendliche, nur Vorname und ausgeblendete Spieler erneut prüfen. Als Turnierleiter auch komplett ausgeblendete verfügbare Spieler anmelden. Paarungen, Einzel- und Serienergebnisse prüfen.
- [ ] Mit berechtigtem Konto im Backend nach Sichtbarkeit filtern, mehrere Spieler auswählen und nur einen Schalter ändern. Im zweiten Tab ein zuvor geöffnetes Profil speichern. Eine veraltete Freigabe darf den neuen Stand nicht ersetzen. Mit eingeschränktem Konto gegenprüfen.
- [ ] Bei 375, 768, 1366 und 1920 Pixeln auf gut erreichbare Schalter, Tastaturbedienung, Kontrast, Übersetzungen und überlaufende Texte achten.

## Zuständigkeiten und Grenzen

Die Anzeige liest die veröffentlichten Turnierdaten beim Abruf. Kalendertexte und lokale Ergänzungen bleiben im Kalender. Die Serie liefert Vorgaben für die automatische Anzeige, explizite Einstellungen am Turnier gehen vor. Bei mehreren veröffentlichten Serien hat die erste nach ID Vorrang. Ein manuell abgetrennter Termin kann nach Verschieben eigenständig bleiben. Abgelöste Termine vor der Veröffentlichung prüfen.

Abonnements verwenden für verknüpfte und automatische Turniertage dieselbe Kennung. Ältere manuelle Verknüpfungen wechseln ihre bisherige Kennung einmalig. Bei Dubletten erst die Quelle aktualisieren und ggf. das Abo neu verbinden. Eine ungültige Ortszeit beim Wechsel zur Sommerzeit kann als Datum ohne Startzeit erscheinen.

Bestehende Spieler erhalten beide Schalter auf Ja. Das ändert die bisherigen Datenschutzregeln nicht. Der Aktivstatus bleibt separat. Für austretende Spieler beide Schalter nach Bedarf ausdrücklich ausschalten. Die spätere öffentliche Voranmeldung soll Gäste mit beiden Schaltern auf Nein anlegen. Sie ist noch nicht verfügbar.
