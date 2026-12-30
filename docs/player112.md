# Spielerbearbeitung in 1.1.2

## Ursache und Eingabeprüfung

In Joomla 6.2.2 gibt `Joomla\Input\Input::__call()` bei fehlendem Schlüssel ohne Vorgabe `null` weiter. Der bisherige Test lieferte für `getInt()` stattdessen 0 und entzog dem Testkonto `core.admin`. Erst mit dem geänderten Test ließ sich der Absturz in `CatalogPanel::duplicates()` reproduzieren. Die Anzeige liest die Dubletten-ID einmal mit Vorgabe 0. Das bedeutet „kein Vergleich“. Die POST-Aktion zum Zusammenführen verlangt weiterhin eine gültige Auswahl, Berechtigungen, Bestätigung und einen aktuellen Vergleich.

Geprüft wurden die PHP-Aufrufe in Administration, Website und Installer. Bei den einparametrigen Zugriffen wurden insbesondere die Weitergabe an typisierte Methoden, Vergleiche und Rücksprungziele geprüft. Die beiden `getPath()`-Aufrufe im Installer gehören zum Installationsadapter. Bei den Datenbankzugriffen wurden direkte Übergaben von `loadResult()`, `loadObject()` und `loadAssoc()` sowie fehlende Spieler, leere Vergleichsergebnisse und der LEFT JOIN auf Katalogdaten geprüft. Diese Prüfung ist eine Codeprüfung mit gezielten Tests und kein Beweis für alle möglichen Eingaben.

| Fall | Behandlung |
|---|---|
| Anlegen von Ort, Eröffnung oder Kalenderkategorie | Fehlende ID bedeutet neuer Datensatz (0) |
| Eröffnungsvorschau | Fehlende Notation verwendet die automatische Erkennung |
| Festes Team, Paarungskorrektur | Optionaler Teamname bleibt leer, kein Freilos entspricht ID 0 |
| Feinwertung | Leere Vorlagenangaben auch bei der Rechteprüfung als leer behandeln |
| Anmeldesuche | Fehlender Suchbegriff oder Filter liefert keine Treffer |
| Rücksprung in Rechte- und Datenverwaltung | Fehlende Abschnitte und Register vor dem URL-Kodieren als leere Zeichenkette behandeln |
| Mitgliedschaft, Sichtbarkeit, erwartete Revisionen | Fehlende Eingaben bleiben von expliziten Änderungen unterscheidbar |

## Regressionstests

- `php tests/player-render-smoke.php` prüft die Administratoransicht ohne Auswahl und mit Null sowie ein Konto ohne Zusammenführungsrecht.
- `php tests/optional-input112.php` und `php tests/calendar-visibility.php` reproduzierten sechs weitere Typfehler bei ausgelassenen Feldern vor der Korrektur.
- `php tests/calendar-auto.php`, `php tests/schema111.php` und `php tests/catalog.php` prüfen unter anderem automatische Kalenderanzeige, Änderungen der Kategorien, Vorgaben bei der Migration und DSB-Formate.
- `python tests/integration/player112-browser.py http://127.0.0.1:18080 --synthetic-local-test` läuft in der isolierten Joomla-CI mit den dort gesetzten Testzugangsdaten. Das Skript ersetzt den synthetischen DSB-Bestand. Es vergleicht und vereinigt Testprofile, lädt CSV-Daten hoch, übernimmt eine Person und einen vollständigen Verein und prüft nach Änderungen und erneutem Öffnen die Verknüpfungen und die beiden öffentlichen Ansichten.

Der Layouttest misst in Chromium bei 375, 768, 1366 und 1920 Pixeln die Breiten, Abstände und Ausrichtung in beiden Farbschemata. Er prüft die englischen Beschriftungen im gerenderten Joomla-Formular und setzt für die zweite Messung die Texte der deutschen Sprachdatei in dieselben Labels ein. Das ersetzt keine vollständige deutschsprachige Joomla-Installation.
