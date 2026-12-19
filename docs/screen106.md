# Beamer-Ansicht · Presentation view

## Deutsch

1. Im Frontend mit Turnierleitungsrechten anmelden, die Turnierleitung aufrufen und das Turnier auswählen. **Beamer-Ansicht öffnen** öffnet einen eigenen Tab. Diesen auf den zweiten Bildschirm ziehen und **Vollbild** wählen. Esc beendet das Vollbild.
2. Unter **Beamer steuern** im ursprünglichen Tab die Darstellung wählen. Automatisch folgt die Anzeige den freigegebenen Runden. Zwischen den Runden erscheint die Rangliste, nach Abschluss das Endergebnis mit vergebenen und offenen Preisen. Bei einem vorab ausgelosten Rundenturnier hat die laufende Runde Vorrang, danach die erste offene Runde. Entwürfe sind auch bei manueller Auswahl gesperrt.
3. Über **Paarungen** oder **Kombiniert** lässt sich eine freigegebene Runde fest einstellen. Punkte in Klammern gelten vor dieser Runde. Ein Strich kennzeichnet fehlende historische Daten. Die Rangliste zeigt auch bei historischen Paarungen den aktuellen Stand. Vor Turnierabschluss zeigt der Modus **Endergebnis** die aktuelle Rangliste. Wertungszahlen und vorhandene Prognosen sind anfangs ausgeblendet.
4. Bei langen Listen läuft alle zehn Sekunden die nächste Seite. Das Intervall lässt sich ändern oder auf **Manuell** stellen. Die beiden Seitentasten oder die Pfeiltasten im Beamerfenster blättern weiter. In schmalen Fenstern wechseln kombinierte Tabellen seitenweise.
5. Die Steuerung benötigt denselben Browser, dasselbe Profil, dieselbe Website und aktivierten lokalen Speicher. Sie speichert nur Anzeigeoptionen je Konto und Turnier. Nach dem Wechsel des Kontos die Beameransicht schließen und neu öffnen. Bei einer Verbindungswarnung können die sichtbaren Daten veraltet sein. Die Anzeige versucht selbstständig, die Verbindung wiederherzustellen.

## English

Open the event under tournament management, select **Open presentation view**, move that tab to the second screen and select **Full screen**. Use **Presentation controls** in the original tab. Automatic mode follows released pairings, shows current standings between rounds and includes prizes once the event is complete. Draft rounds are unavailable. Manual selection pins a round for pairings, while standings remain current. Parentheses show pre-round points, with a dash for unavailable history. Ratings and forecasts are initially hidden.

Large lists rotate every ten seconds by default. Change the interval or choose **Manual** and use the page buttons or arrow keys. Narrow screens alternate combined tables. Use the same browser profile and website with local storage enabled. Close the display before changing accounts. A warning marks stale data during outages. Updates resume automatically.

## Technical notes

The component-only page and raw feed share the manage route with presentation=1. Each request checks the authenticated Joomla identity before event lookup, including unpublished events. The component accepts management permissions, core.admin or core.manage together with core.edit. The display uses the current privacy policy for participant names. Browser settings cannot publish data or mutate tournament records. The read-only feed validates mode and round and excludes drafts. Every three seconds it checks a revision based on the tournament, display options and per-event SQL aggregates. Unchanged responses skip player, pairing and standings reconstruction. The digest is a change detector only. Access loss clears the display on a 401, 403 or 404 response.

Run `php tests/presentation.php` and `python tests/presentation.py` with Playwright Chromium installed. The latter uses synthetic data and mocked HTTP responses.
