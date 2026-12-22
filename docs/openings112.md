# Eröffnungen und Veranstaltungsorte

Unter **Stammdaten** öffnen die Aktionen jeweils einen einzelnen Eintrag. Suche, Sortierung und Seitenwahl filtern die Listen. Bei Eröffnungen durchsucht die Suche auch den ausgeblendeten Teil längerer Zugfolgen. **Duplizieren** lädt den bisherigen Inhalt als neue Eröffnung. Erst **Eröffnung hinzufügen** legt die Kopie an. ECO ist optional und reicht von A00 bis E99.

Die Eingabe beginnt in der Grundstellung. Beispiele sind `1.e4 e5 2.Sf3 Sc6 3.Lc4` und `1. e4 e5 2. Nf3 Nc6 3. Bc4`. B bedeutet in der Automatik englischer Läufer. Für ein ausdrückliches Bauernkürzel B bitte Deutsch wählen. Bei Fehlern nennt die Vorschau den Halbzug und zeigt die letzte gültige Stellung. Ungeprüfte Altbestände bleiben bis zur erfolgreichen Prüfung beim Speichern gekennzeichnet. Bei unveränderter alter Zugfolge bleibt eine Namenskorrektur möglich. Die Löschbestätigung zeigt den Namen. Bereits gespeicherte Stellungen sind davon unabhängig.

Bei Orten sind Statuswechsel und Löschen getrennte Vorgänge. Deaktivierte Orte entfallen bei der Auswahl. Löschen erfordert eine Bestätigung mit dem aktuellen Namen. Die vorhandenen Adresskopien in Serien und Turnieren bleiben bestehen.

## Quellen und Lizenz

Die serverseitige Vorschau und die Speicherprüfung verwenden lokal [onspli/chess v0.2.0](https://github.com/onspli/chess/tree/a8749162fbacac5fc2d3080dd47465f13f5b4a6a/src), MIT, © 2021 Ondřej Šplíchal. Lizenztext im Paket unter `admin/src/Shared/Onspli/LICENSE.txt`. Übernommen wurden die Klassen für Stellung und Zugprüfung mit eigenem Namensraum, Joomla-Zugriffsschutz und Anpassungen an PHP 8.5 für String-Inkrement und Leerfeldzählung. Der PGN-Parser wird nicht benötigt. Die SVG-Figuren in `media/js/diagram.js` sind projektinterne Zeichnungen unter der Projektlizenz. Es gibt keine externen Dienste oder Downloads zur Laufzeit.
