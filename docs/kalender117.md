# Vereinskalender ab 1.1.0-rc.7

Die [Bedienung von Liste, Monat und Termindetails](kalender116.md) bleibt erhalten.

## Menüfilter einrichten

Im Joomla-Menü den Typ **Vereinskalender** wählen. Für einen Jugendkalender unter **Zielgruppe** Kinder und Jugendliche auswählen. Für Jugendturniere zusätzlich **Veranstaltungsart → Turnier** wählen. In einer Gruppe genügt ein Treffer, zwischen Gruppen müssen alle Bedingungen zutreffen. Eine leere Auswahl schränkt die Gruppe nicht ein. Eigene Kategorien der vier Standardgruppen erscheinen in der entsprechenden Auswahlliste.

**Mannschaft** bezeichnet die Terminkategorie. **Vereinsmannschaften** und **Spielzeiten** beschränken die Liste auf die wirklich zugeordneten Mannschaftsspiele. Dafür ist eine bestehende Mannschaftsmeldung mit verknüpftem Spieltag erforderlich. Ohne Spielzeitfilter gilt die Mannschaft über alle Spielzeiten. Die Auswahl verwendet UUIDs statt Namen. Team- und Saisonnamen zur Konfiguration erfordern O01 oder Komponentenadministration. Für alle Mannschaftsspiele genügt die Terminquelle Mannschaftsspiel.

Unter **Erweitert** bleiben bisherige Kategoriefilter und eigene Gruppen verfügbar. Diese Einstellungen wirken zusätzlich. Erforderliche Gruppen setzen mindestens eine Zuordnung der Veranstaltung zu jeder gewählten Gruppe voraus. Beim Umbau eines älteren Menüpunkts die alten Filter prüfen. Vor dem Speichern gibt es keine Live-Trefferzahl.

Menübedingungen gelten serverseitig für Liste, Monat, Archiv, Einzelaufruf und ICS mit derselben Menü-ID. Besucherfilter können das Resultat nur weiter einschränken. Ein Menüfilter ersetzt keine Sichtbarkeitsregel. Öffentlich freigegebene Veranstaltungen bleiben gegebenenfalls über andere Menüpunkte sichtbar.

## Farben

Bei einer Veranstaltung einen HEX-Wert wie `#138A69` eingeben oder den Farbwähler verwenden. **Automatisch** leert das Eingabefeld. Unter den Ausnahmen eines Abschnitts hat die Einzelfarbe Vorrang. Danach gelten Veranstaltungsfarbe, Kategoriefarbe und schließlich Grau. Tagesdetails, Liste und Monatsansicht verwenden dieselbe Reihenfolge. Status und Absagen werden zusätzlich durch Text gekennzeichnet.

Für Serien gilt die Veranstaltungsfarbe, solange eine einzelne Wiederholung keine eigene Farbe hat. Über **Diesen und folgende Termine** oder **Alle künftigen Termine** kann eine geänderte Einzelfarbe zusammen mit den Zeiten auf passende Wiederholungen übertragen werden. Die Vorschau und Bestätigung gelten wie bei der Zeitübernahme. Abweichende Farben bleiben geschützt. Für eine ganze Serie kann die gemeinsame Veranstaltungsfarbe direkt geändert werden.

## Verknüpfungen

Unter den Verknüpfungen ein veröffentlichtes Turnier oder eine veröffentlichte Serie auswählen. Die Vorschau zeigt die tatsächlichen verfügbaren Daten. Den Titel leer lassen, damit der Name der Quelle folgt. Einen eigenen Titel für eine abweichende Anzeige eintragen. Der Kurztitel bleibt davon unabhängig. Die Quelle selbst wird nicht geändert.

Das reguläre Datum und die Anmeldezeit dienen als Rückfall, wenn keine verwertbaren Spieltage vorhanden sind. Anmeldebeginn plus Voranmeldezeit ergibt den Turnierbeginn. Bei mehreren Spieltagen werden nur datierte Tage mit Runden oder öffentlichen Aktivitäten gezeigt. Verfügbare Rundenzeiten stehen in der Beschreibung. Ohne bekannten Abschluss nach dem letzten Beginn wird keine Endzeit ergänzt. Nur öffentlich verfügbare Angaben werden projiziert.

Zum dauerhaften Trennen **Verknüpfung lösen** markieren und speichern. Die dann veröffentlichten Abschnitte werden als manuelle Daten übernommen. Die Verknüpfung kann nur mit H15 und H08 gelöst werden. Ein erneuter Wechsel der Quelldaten wird danach nicht mehr berücksichtigt. Vor dem Speichern den Umfang kontrollieren, da bisher ruhende manuelle Abschnitte dabei ersetzt werden.

### Befund aus RC6

Das Kurzformat TT-MM-JJ stellt den 8. Januar 2027 als `08-01-27` und den 1. August 2027 als `01-08-27` dar. Die Tests bestätigen beide ISO-Daten getrennt. Es gab zwei reproduzierbare Ursachen für fehlende Kalendereinträge. Ein angefangener, aber undatierter Spieltageplan unterdrückte den Rückfall auf das Turnierdatum. Außerdem schloss eine separat verknüpfte Veranstaltung den zugehörigen Serientermin vor der Sichtbarkeits- und Filterprüfung aus. RC7 verwendet die tatsächlich verwertbaren Tage und bevorzugt einen sichtbaren Einzeltermin erst nach diesen Prüfungen. Welcher Befund den konkreten Betreiberfall erklärt, lässt sich ohne dessen Datensatz nicht sicher sagen.

## Interne Ablage

Die Übersicht öffnet die aktuellen und bevorstehenden Veranstaltungen. Serientermine bleiben bis zum letzten laufenden oder künftigen Abschnitt hier. Undatierte Entwürfe bleiben auffindbar. Die Übersicht zeigt nächstes Datum und Zahl weiterer Abschnitte, Sichtbarkeit, Status sowie Hinweise zu fehlenden Daten und ausschließenden Menüfiltern. Der Hinweis auf ein unveröffentlichtes Turnier setzt das passende Leserecht voraus. Menühinweise berücksichtigen die für das Konto erreichbaren Menüebenen und die festen Quellen- und Kategorienfilter. Sie simulieren keine Besucheranmeldung oder eigene Suchbegriffe.

Zeitraum, Jahr, Monat, Kategorie, Quelle, Sichtbarkeit, Status, Suchbegriff und Seitengröße wählen und die Suche ausführen. Abgelaufene Termine sind unter **Vergangen** erreichbar. Für **Intern archivieren** ausschließlich noch nicht abgelegte Zeilen auswählen. Unter **Archiv** die gewünschten Zeilen markieren und **Wiederherstellen** wählen. Konflikte führen zum Abbruch der gesamten Auswahl. Verknüpfte Mannschaftsspiele werden weiterhin im Spieltag verwaltet und sind von der Sammelablage ausgenommen.

## Daten und Prüfung

Die Ergänzungen `color`, `parts[].color`, `custom_title` und `archived` nutzen das vorhandene Kalender-JSON. Es entstehen keine neuen Tabellen. Die lokale Sicherung umfasst dieses JSON sowie die neuen Menüfilter. Die interne Ablage ändert weder Veranstaltungstermine noch öffentliche Freigabe, UID oder ICS-Revisionsnummer. Historische Kalenderdaten müssen nicht neu berechnet werden.

Die Regressionstests liegen in `tests/calendar117.php`, `tests/calendar116.php`, `tests/calendar-visibility.php` und `tests/integration/calendar116.py`. Zur Abnahme in Joomla einen Jugendkalender und einen nach Mannschaft gefilterten Menüpunkt öffnen, die zugehörigen Abos kontrollieren, eine Farbabweichung ändern, eine Verknüpfung verschieben und die interne Ablage mit anschließender Wiederherstellung testen.
