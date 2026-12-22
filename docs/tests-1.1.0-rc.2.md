# MateMate Chess 1.1.0-rc.2 · Prüfprotokoll

[PR und verbindliche Prüfergebnisse](https://github.com/qhorinhalbhand/matemate-chess/pull/96/checks) · [Testserver-Abnahme](abnahme-112.md) · [Restarbeiten](https://github.com/qhorinhalbhand/matemate-chess/issues/94)

Ausschließlich synthetische Daten. Lokaler Browserlauf auf Joomla 6.2.2, PHP 8.5.14, MySQL und Chromium. Die CI ermittelt zusätzlich die aktuelle stabile 6.x und dedupliziert gleiche Versionen. Maßgeblich für die genaue Plattform, Migration und den geprüften Commit ist das jeweilige Actions-Protokoll. Kein Zugriff auf Vereinsinstallationen.

| RC1-Befund | Nachweis und Grenze |
| --- | --- |
| 1 Rechte | 15 Profile und 220 Aufgaben als Matrix. rights-browser und role-scenarios prüfen getrennte Sitzungen, Helfer, Jugend, Kalender, Administration, Entwurf, Aktivierung und Rückkehr. Die Vorschau simuliert keine gesamte Joomla-Anfrage mit Objektzustand. |
| 2 Datenverwaltung | desk-browser klickt alle fünf Reiter an. Die Importprüfung zeigt bis zu 50 Beispiele. Archivtests prüfen Wiederholung, Integrität und Abbruch. Konflikte blockieren, keine feldweise Zusammenführung. Zeitplanung benötigt externen Cron. |
| 3 Einstellungen | Rechte ohne automatischen Systemwechsel. Direkte Aufrufe, Fremdobjekt, fehlendes Token und Turnierabschluss mit und ohne E16 in role-scenarios. Kein Einzelkontentest für jede Matrixzelle. |
| 4 Navigation | Datenreiter bei 375, 768 und 1440 Pixeln im Atum-Test. Niedrigste Textkontraste 8,80 zu 1 hell und 8,49 zu 1 dunkel. Kein vollständiges WCAG-Audit. |
| 5 Orte | masters-browser prüft Neuanlage, Statuswechsel, Löschsperre und Bestätigung. joomla-venues prüft historische Adressen und Serie. |
| 6 Eröffnungen | masters-browser prüft leere Liste, 35 und 100 Einträge, Suche, Bearbeitung, Duplikat und Löschung. Diagramm, Spezialzüge, illegaler Zug, Korrektur und erneutes Laden. |
| 7 Sprache | DE und EN mit Joomla im lokalen Test der Datenreiter und Vorlagen. Rohschlüsseltest im Eröffnungseditor. Ältere Turnierseiten enthalten weiterhin deutsche Texte in englischen Sitzungen. |
| 8 Vorlagen | desk-browser prüft Reihenfolge, Standard, Kopie, Löschen und Anlage eines Turnierentwurfs. Die globale Beamerkonfiguration bleibt zentral. Übernommene Spezialregeln am Entwurf prüfen. |

Beide Eingaben der Italienischen Partie ergaben `r1bqkbnr/pppp1ppp/2n5/4p3/2B1P3/5N2/PPPP1PPP/RNBQK2R b KQkq - 3 3`. Im Browser wurden Läufer c4, Springer f3 und c6 sowie das Zugrecht über die Stellung geprüft.

calendar-browser prüft getrennte Abschnitte, Sichtbarkeit, Gruppen, Gastzugriff, Direktabrufe, Monatslücke, gefilterte ICS, stabile Kennungen, Absage, zwei Modulinstanzen und Rücknahme. Keine externen Clienttests in Outlook, Apple, Google oder Thunderbird. Keine automatische Veröffentlichung eines Moduls auf einer Vereinsseite.

## Freigabe und Folgeprüfungen

Die CI installiert neu und verwendet Originalpakete von 1.0.7 und RC1 mit synthetischen Daten. Der Vergleich prüft alle zuvor vorhandenen Spalten der erfassten MateMate-Tabellen über sortierte Zeilenprüfsummen. Getrennte RC1-Szenarien prüfen den bisherigen Modus und vorhandene Zuordnungen. Das Kompatibilitätsplugin muss vor und nach deaktiviert sein. Der Release-Entwurf wird zusätzlich vor Veröffentlichung separat geprüft.

Bis RC3 die Vorlagenvererbung bei Mannschaftsaufträgen, den Entzug von Rechten in externen Joomla-Gruppen und die Anbindung von Mannschaftslinks prüfen. RC4 ergänzt Chess960-Stellungen, PDF, TRF und Rücktritt. Bis RC5 verbleiben der vollständige Sprach- und Barrierefreiheitsdurchgang, praktische Rollenabnahme aller Kombinationen, externe Kalenderprogramme, Last, Wiederanlauf und eine vollständige Wiederherstellungsprobe mit Medien und individuellen Joomla-Modulpositionen. Historische Importe bleiben ohne Ratingwirkung. Die Stable-Freigabe erfolgt getrennt.
