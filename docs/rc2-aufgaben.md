# MateMate Chess 1.0.0 RC2 – Aufgabenliste

Stand 13.12.2026 · Umgesetzt auf dem RC2-Prüfbranch. [Tests und Einschränkungen](tests-rc2.md). RC1 ist laut Betreiber auf beiden Servern installiert. Bis zur stabilen Version finden Vereinstests ausschließlich auf dem Testserver statt.

- [x] **1. Öffentliche Spielerdaten je Profil einschränken.** Bisherige Anzeige, nur Vorname oder Ausblenden im öffentlichen Spielerverzeichnis und in allgemeinen Ranglisten ermöglichen. Bei ausgeblendeten Personen in Turnierranglisten nur den ersten Buchstaben des Vornamens zeigen. Backend und berechtigte Turnierleitung behalten die vollständige Ansicht. Direkte Profilaufrufe, Links, Paarungen, Serien, Archive, gespeicherte Namen und Cache auf unbeabsichtigte Offenlegung prüfen.
- [x] **2. Runden in der Frontend-Turnierleitung einklappen.** Beim Öffnen nur die aktuelle beziehungsweise letzte Runde ausklappen. Frühere Runden bleiben aufklappbar. Ergebnis- und Korrekturrechte erhalten.
- [x] **3. Checkboxen vereinheitlichen.** „Für neue Turniere verfügbar“ und „Für U- und Ü-Preise berücksichtigen“ im Backend mit gleichem Stil, gleicher Ausrichtung und klickbaren Beschriftungen darstellen. Beide Optionen unabhängig speichern. Hell- und Dunkelmodus prüfen.
- [x] **4. Turnierkommentar ergänzen.** Optionalen Kommentar in jeder Disziplin und jedem Modus beim Anlegen und Bearbeiten ermöglichen. Sicher ausgeben, leere Bestandswerte unterstützen.
- [x] **5. Automatische Paarungen korrigieren.** Beim Bearbeiten dieselbe Auswahl wie bei manueller Paarung verwenden. Bereits zugeteilte Personen aus anderen Auswahlfeldern entfernen, bei Aufhebung wieder anbieten und aktuelle Zuordnung im eigenen Feld sichtbar lassen. Doppelbelegung auch beim Speichern verhindern. Freilose und Pausen mitprüfen.
- [x] **6. Joomla-Menüeintrag für laufende Turnierserien.** Eigener Menüeintragstyp für die Liste aller laufenden veröffentlichten Serien. Geplante, abgeschlossene, archivierte und unveröffentlichte Serien ausschließen. Leere Liste, Direktaufruf und Menüführung prüfen.
- [x] **7. Eröffnungsliste pflegen.** Pro Eintrag zwei Felder für Name und Zugfolge variabler Länge. Beispiel „Evans-Gambit“ mit „1. e2–e4 e7–e5 2. Sg1–f3 Sb8–c6 3. Lf1–c4 Lf8–c5 4. b2–b4“. Sonderzeichen und längere Varianten unverändert erhalten.
- [x] **8. Disziplin Vorgabeturnier.** Schweizer System mit klassischen Bedenkzeitvorschlägen und Setzliste nach DWZ oder klassischer ELO. Optional zwei unmittelbar aufeinanderfolgende Partien mit vertauschten Farben. Je Runde gilt eine neue gemeinsame Eröffnung für alle Bretter. Die Vorgabe im Kommentarfeld hat Vorrang. Bei leerer Vorgabe zufällig aus der Liste unter Punkt 7 wählen. Die gewählte Eröffnung je Runde festhalten, damit Neuladen, Änderungen der Liste und Farbwechsel die Vorgabe nicht ändern.
- [x] **9. K.-o. mit festem Setzbaum überarbeiten.** Einzelheiten und Testfälle unten.
- [x] **10. Rundenzahl und Zeitplanung entkoppeln.** Einzelheiten und Testfälle unten.
- [x] **11. „Schachturniere“ auf Notebookbreiten.** Frontend-Überschrift ohne störenden Umbruch darstellen. Auf schmalen Ansichten weder Text abschneiden noch horizontales Scrollen verursachen. Mit Seitenleiste, Vereinslogo und vergrößerter Schrift prüfen.

## 9. Gesetztes K.-o.-System

Für jede Teilnehmerzahl ab zwei den kleinsten Zweierpotenz-Baum wählen, der das Feld aufnimmt. Standardmäßig nach der ausgewählten Turnierwertung absteigend setzen. Die stärksten gesetzten Personen erhalten zuerst die freien Plätze als Freilos. Bei vollständigem Baum ergeben sich Erstrundenpaare mit Setznummernsumme Baumgröße plus eins. Die stärksten zwei können sich frühestens im Finale begegnen, die stärksten vier im Halbfinale und die stärksten acht im Viertelfinale.

Den gesamten Baum vor Beginn fixieren. Sieger übernehmen auch nach Überraschungssiegen die vorgesehene Position. Freilose führen automatisch weiter und erzeugen weder gespielte Partien noch Wertungsänderungen. Als Alternativen zufällige und manuelle Startsetzung sowie optionales erneutes Setzen nach jeder Runde anbieten. Den Baum responsiv in Backend und Frontend darstellen. Bestehende Einzel- und Doppelpartievarianten, Entscheidungsregeln, Rechte und Wertungssysteme berücksichtigen.

**Abnahmebeispiel mit 153 Personen.** Der 256er-Baum hat 103 Freilose für die Plätze 1–103. Die 25 Vorrundenbegegnungen reichen von 104 gegen 153 über 105 gegen 152 bis 128 gegen 129. Danach verbleiben 128 Personen. Insgesamt acht Runden und 152 auszutragende Begegnungen. Begegnungen und einzelne Partien bei Doppelpartien getrennt zählen.

Automatisiert unter anderem 2, 3, 5, 7, 8, 9, 15, 16, 17 und 153 Personen prüfen. Für jedes Feld Freilose, eindeutige Belegung, früheste Begegnungen, Siegerpfade, Ausscheiden, optionale Neusetzung und genau eine siegreiche Person kontrollieren.

## 10. Runde und Zeitfenster getrennt planen

- Vor der Auslosung aus aktuellem Teilnehmer- oder Teamstand automatisch berechnen. Beim einfachen Rundenturnier mit geradem Feld eine Runde weniger als Teilnehmer, bei ungeradem Feld ebenso viele Runden wie Teilnehmer. Doppelrundenturnier mit doppelter Rundenzahl. K.-o. nach Baumtiefe. Monster-DYP auf eine tatsächlich berechenbare Rundenturniervariante prüfen. Schweizer System weiterhin manuell.
- Vor Meldeschluss und Paarungserstellung planen können. Bei automatischen Modi eine erwartete Feldgröße als Planungsgrundlage erlauben. Bei An- und Abmeldungen den Ist-Bedarf aktualisieren. Im Backend Prognose, tatsächliche Rundenzahl, geplante, fehlende und überschüssige Zeitfenster unterscheiden.
- Zusätzliche Runden ohne Datum und Uhrzeit ergänzen. Überzählige Fenster als ungenutzt erhalten. Vorhandene Termine weder überschreiben noch löschen. Wechsel zwischen geraden und ungeraden Feldgrößen sowie über Zweierpotenzgrenzen in beide Richtungen testen.
- Im Frontend vorläufigen und endgültigen Plan unterscheiden und offene Termine kennzeichnen. Vor dem Start bei Lücken warnen und nach ausdrücklicher Bestätigung den Start ermöglichen. Nach endgültiger Auslosung oder Turnierbeginn die Rundenstruktur vor unkontrollierten automatischen Änderungen schützen.
- Bestehende RC1-Termine einschließlich mehrerer Runden pro Tag, getrennter Spieltage und optionaler Uhrzeiten verlustfrei übernehmen. Alle Einzel- und Tandemmodi sowie bestehende Regeln für Nachmeldungen und Pausen berücksichtigen.

## Festgelegte Regeln

1. Im öffentlichen Verzeichnis und der allgemeinen Rangliste zeigt „nur Vorname“ den Vornamen. „Ausgeblendet“ entfernt den Eintrag. In Wettbewerben, Paarungen und Serien erscheint im ersten Fall der Vorname, im zweiten nur die Initiale. Beide eingeschränkten Profile haben keine öffentliche Detailseite.
2. Der Turnierkommentar ist öffentlich. Jede Runde hat ein separates Vorgabefeld. Ohne Vorgabe wird ohne Wiederholung aus der Eröffnungsliste gezogen. Ist die Liste erschöpft oder leer, muss die Turnierleitung eine Vorgabe eintragen oder die Liste ergänzen.
3. Bei gleicher K.-o.-Wertung entscheidet einmalig das Los. Personen ohne Wertung folgen zuletzt. Die optionale Neusetzung verwendet die ursprünglichen Setznummern.

## Bereits geplante Abnahme

Fehler aus dem Betrieb auswerten, Stabilität und Bedienung prüfen und vor Änderungen Regressionstests ergänzen. RC1-Update mit künstlichen Daten, Neuinstallation, Wiederherstellung, Rechte, Daten- und Historienerhalt unter Joomla 5.4.7 und unterstützten 6.x-Versionen testen. Der RC-Kanal soll RC2 anbieten, Stable soll Vorabversionen auslassen. Installationen bleiben manuell.
