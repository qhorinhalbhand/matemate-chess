# Abhängigkeiten und Aufwand bis 2.0.0

[Roadmap](roadmap.md) · [Restarbeiten](restarbeiten.md)

Dies ist eine relative Einschätzung für die Planung. „Hoch“ bedeutet mehrere gekoppelte Funktionen und eigene Abnahmeszenarien. „Sehr hoch“ umfasst mehrere eigenständig prüfbare Bereiche. „Ungewiss“ kennzeichnet offene externe, fachliche oder technische Voraussetzungen. Daraus folgen keine Termine oder Zusagen.

| Ziel | Aufwand | Abhängigkeiten und sinnvolle Reihenfolge |
|---|---|---|
| 1.0.1 | Mittel bis hoch | Erst Vereinsrückmeldungen und bisherige Prüfgrenzen bewerten. Kritische Fehler vor Bedienkomfort. Die Prognosesicherung benötigt eine eigene Abnahme für den Zeitpunkt vor dem Ergebnis, konkurrierende Eingaben und Bestandsdaten. Die Anzeige lässt sich getrennt prüfen. |
| 1.1.0 | Sehr hoch | Zuerst Datenaustausch, Identitäten und Sicherung festlegen. Danach Termindaten, Jugendfilter und Chess960 einbinden. Erst dann endgültige Export-, PDF- und Kalendertests. Zulässige TRF-Formate und Verhalten externer Kalender sind noch zu bewerten. |
| 1.2.0 | Sehr hoch | Vorlagen und Ergebnishistorie vor neuen Phasen absichern. Gruppen, Teams, Übergänge und Sperren auf derselben Teilnehmerverwaltung aufbauen. Tandemoptimierung separat mit reproduzierbaren Feldern prüfen. Zusätzliche Whist-Konstruktionen sind mathematisch ungewiss. |
| 1.3.0 | Sehr hoch | Mannschaftsturniere aus 1.2.0 und Orte, Rechte und Kalender aus 1.1.0 zusammenführen. Erst Kader, Saison und Staffelleitung klären, dann Spieltage, Konflikte und Ressourcen. Profilbilder können unabhängig davon abgenommen werden. |
| 1.4.0 | Hoch bis sehr hoch, teilweise ungewiss | Aussagekraft hängt von früher Datenerfassung und Stichprobengrößen ab. DSB-Portal, DWZ-Export und Zugriffsbedingungen vor Zusagen prüfen. Strenge Regeln unabhängig von der Schnittstelle verbessern. |
| 1.5.0 | Sehr hoch, ungewiss | Regelprofile und Referenzfälle vor Freischaltung erweitern. Dutch und Beschleunigung getrennt von den nutzbaren Regelverbesserungen abnehmen. Falls erforderlich auf 2.0.0 verschieben. |
| 2.0.0 | Noch nicht belastbar schätzbar | Abhängig von Dutch, externen Schnittstellen, Voraussetzungen für Anerkennung und Audit sowie tatsächlich erforderlichen Architekturänderungen. Vorab Kompatibilität, Datenübernahme und Abnahme festlegen. |

## Arbeitsabschnitte

Die Zielversionen bleiben bestehen. Die Abschnitte dienen der internen Prüfung. Eine Änderung der Prioritäten oder Verteilung auf weitere Minor-Releases erfordert Rücksprache.

1. **1.1.0** Zuerst Sicherung und Wiederimport mit Referenzbestand, danach Kalenderliste und Archiv mit Rechten, anschließend Altersfilter und Chess960 sowie PDF, TRF und ICS. Wiederherstellung mit allen Erweiterungen erneut testen. Bei Überlastung zuerst die optionale Monatsansicht und komplexe Terminserien zurückstellen. Nur nach Rücksprache, dann genügt eine Kopierfunktion als Einstieg. Maßgeblich sind [A bis F](planung-1.1.0.md#vereinbarte-entwicklungsabschnitte).
2. **1.2.0** Bestehende K.-o.- und Tandemfälle stabilisieren. Gruppenübergänge und Mannschaftswettbewerbe anschließend getrennt erproben. Aufwendige Optimierungen erst nach Messung des praktischen Nutzens ausweiten.
3. **1.3.0–1.5.0** Liga, Profilbilder, Analysen und externe Schnittstellen getrennt abnehmen. Nicht verfügbare Fremdschnittstellen oder eine unvollständige Paarungsengine dürfen die bestehenden Vereinsverfahren nicht beeinträchtigen.

## Spielerprofilbilder für 1.3.0

- Optionaler Upload, Austausch und Löschen im Backend. Ohne Bild einen neutralen Avatar verwenden. JPEG, PNG und WebP unterstützen. Offene, breit lesbare Formate und geeignete Joomla-Funktionen bevorzugen.
- Größere Bilder zulassen, Ausrichtung vor dem Zuschnitt berücksichtigen. Nach Möglichkeit einen interaktiven quadratischen Ausschnitt anbieten. Alternativ automatisch quadratisch beschneiden. Ergebnis stets auf 400 × 400 Pixel skalieren, ohne Verzerrung oder starre Vorgabe der Eingangsgröße.
- Dateityp und Bildinhalt serverseitig validieren, Uploadgröße und Bildabmessungen begrenzen, sicher neu kodieren und unnötige EXIF- und GPS-Daten entfernen. Konkrete Grenzen und verfügbare Bildverarbeitung auf dem Zielhosting vorab prüfen.
- Interne und öffentliche Sichtbarkeit getrennt konfigurieren. Die Anzeige im Frontend ist abschaltbar. Bei Minderjährigen bleibt die öffentliche Anzeige standardmäßig aus und erfordert eine bewusste Freigabe. Bestehende Profilbeschränkungen auch bei direktem Bildabruf, Vorschaubildern und Caches beachten.
- Bilder und Zuordnungen in Sicherung und Wiederherstellung einbeziehen. Spielerexport optional mit Bildern. Änderung, Löschung und Wiederherstellung einschließlich Berechtigungen prüfen.

## Daueraufgaben für jede Version

- **Priorisierung** Sicherheitsprobleme, Schäden an Datenintegrität und kritische Funktionsfehler unabhängig von der Roadmap zuerst behandeln. Fehler, Korrektur und erneuten Test nachvollziehbar festhalten.
- **Betrieb und Daten** Funktionen und gemeinsame Datenquellen wiederverwenden. Updates müssen Vereins- und Turnierdaten, Spieler, Rollen, Wertungshistorien und Konfigurationen erhalten. Neue Strukturen bei Sicherung, Export, Import und Wiederherstellung berücksichtigen. Migrationen, Abbrüche und vollständige Rücksicherungen mit künstlichen Daten testen.
- **Sicherheit** Joomla-Rechte pro Aktion fortschreiben. Direkte Aufrufe, Berechtigungsgrenzen, CSRF-Schutz, Eingaben, Ausgabe, Uploads, vertrauliche Daten und Minderjährigenschutz prüfen. Offene Standards und Formate bevorzugen. Abhängigkeiten vermeiden oder Lizenz, Sicherheit und Wartbarkeit prüfen.
- **Tests und Bedienung** Automatisierte Regressionstests und praktische Abnahme erweitern. Gleichzeitige Eingaben, Last, Laufzeit und Speicherverbrauch messen. Deutsche und englische Ausgabe, Tastatur, Barrierefreiheit, Kontrast, Hell- und Dunkelmodus, kleine Bildschirme und mobile Geräte prüfen.
- **Freigabe** [GitHub-Planung](planung-github.md), Dokumentation, bekannte Einschränkungen, Changelog und [rollierende Backend-Anzeige](planung-1.0.1.md) bei jedem Release abgleichen. Installationspaket, Integrität, Update-Schutz, Stable- und RC-Kanal testen. Experimentelle oder teilweise unterstützte Verfahren nicht als vollständig FIDE-konform ausweisen.

MateMate Chess bleibt auf Schachturniere sowie den schachspezifischen Vereins- und Mannschaftsbetrieb ausgerichtet. Allgemeine Mitgliederbuchhaltung, Beitragsverwaltung und vergleichbare kaufmännische Aufgaben gehören nicht zum Produkt.
