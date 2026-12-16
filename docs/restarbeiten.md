# Restarbeiten aus RC4 und 1.0.0

[Roadmap](roadmap.md) · [RC4-Matrix und Checkliste](tests-rc4.md) · [Stable-Prüfprotokoll](tests-1.0.0.md)

Stand 16. Dezember 2026. Die Kennungen beziehen sich auf die RC4-Matrix. **Fehlt** bezeichnet eine noch nicht umgesetzte Funktion. **Teilweise** bezeichnet vorhandene Funktionen mit Grenzen. **Prüfung** ist ein fehlender Nachweis. **Fehler** setzt einen belegten Defekt voraus. **Optimierung** und **Langfristig** markieren optionale Verbesserungen und spätere Vorhaben. Bei Sicherheitsproblemen, Datengefährdung oder kritischen Funktionsfehlern hat die Korrektur Vorrang vor allen Zielversionen.

## Funktionen und Grenzen

| Bezug | Art | Nächster Schritt und Ziel |
|---|---|---|
| A.3 | Teilweise | 1.4.0 Regelstände und Quellen versioniert nachführen. Automatische Regeländerungen zurückstellen, weil sie laufende oder historische Wettbewerbe verfälschen könnten. Änderungen ausdrücklich prüfen und freigeben. |
| A.5, A.6 | Langfristig | 1.5.0, bei Bedarf 2.0.0. Strenges Dutch, Referenzabgleich und Beschleunigung gemeinsam prüfen. Bis dahin ausdrücklich gesperrt. |
| A.7, A.8 | Teilweise | 1.5.0 Korrekturverlauf zur Schiedsrichterdokumentation erweitern. Folgepartien nach Rückzug und ungespielte Runden regelgerecht behandeln. |
| A.9 | Teilweise | 1.5.0 Fehlende Feinwertungen einschließlich Cut, Median und Gegnerschnitt je zulässigem Format mit Referenzfällen prüfen. |
| A.11, A.12 | Teilweise | 1.5.0 Mehrstufige Kontrollen validieren und aus der Veranstaltercheckliste eine Ausschreibung erzeugen. |
| A.14 | Fehlt / Langfristig | 1.1.0 TRF. Vorbereitung einer möglichen Anerkennung erst zum Meilenstein 2.0.0. |
| B.2 | Teilweise | 1.2.0 Zulässige Formate für selbst gebildete und einmalig geloste Teams ergänzen. Keine beliebigen Kombinationen auf Kosten sportlicher Regeln. |
| C.4 | Teilweise | 1.2.0 Weitere Whist-Felder. Ganze und kurze Pläne sowie Ausfälle getrennt prüfen. Ungeprüfte Größen weiter ablehnen. |
| C.6 | Teilweise | 1.2.0 Suche robuster und schneller machen. Suchlimit von erwiesener Unmöglichkeit unterscheiden. Reproduzierbare Fehlfälle sofort prüfen. |
| C.8 | Optimierung | 1.2.0 Wiederholungen und Last pro Spieler reduzieren. Kein unbedingter Optimalitätsbeweis bei unvertretbarer Laufzeit. |
| C.12 | Teilweise | 1.4.0 Turnierübergreifende Qualitätsanalyse. [Datenlücken](planung-openskill.md) bereits ab 1.0.1 klären. |
| C.13 | Teilweise | 1.2.0 Entscheidungen, Alternativen und Gründe nachvollziehbar protokollieren. Vollständige Suchspuren nur bei angemessenem Speicherbedarf und Datenschutz. |
| D.3 | Prüfung | 1.0.1 Kritische Editorabläufe prüfen. 1.2.0 Phasenkopien, Vorrunde, Platzierungen und Finalfolgen im Browser abdecken. |
| D.6 | Teilweise / Prüfung | 1.2.0 Stichkämpfe bei mehreren Gleichständen und mehreren Qualifikationsplätzen erweitern. Ergebnis- und Statistikzuordnung prüfen. |
| D.7 | Teilweise | 1.2.0 Automatisches Nachrücken über die nächste Auslosung hinaus synchronisieren. Keine laufenden Paarungen umschreiben. |
| D.8 | Prüfung | 1.2.0 Feste Tandemteams mit einfachem Finale und möglichem Wiederholungsfinale bis zum Abschluss praktisch abnehmen. |
| D.9 | Fehlt | 1.2.0 Weitere Kombinationen aus Gruppen, Qualifikation, Hauptbaum, Platzierungen und Trostphase jeweils vor Freigabe prüfen. |
| E.1, E.3 | Teilweise | 1.3.0 Bedingte Duelltermine nach Korrekturen aktualisieren. Spätere Sieger, parallele Phasen, Räume und Kapazitäten in Konfliktprüfung einbeziehen. |
| E.4 | Teilweise | 1.3.0 Assistent und Ressourcenplanung um Vorschläge für Sonderphasen, Dauer, Tageslimits und Anzahl der Spieltage erweitern. Manuelle Termine schützen. |
| E.5 | Prüfung / Teilweise | 1.1.0 Kalenderabos, Einzeltermine und externe Clients prüfen. Änderungen, Absagen, Dubletten, Zeitumstellungen und restriktive Browser berücksichtigen. |
| F.1 | Teilweise | 1.4.0 Eindeutig belegte historische Disziplinen zuordnen. Uneindeutige Altpartien bleiben unbekannt. Keine rückwirkende Wertungsänderung. |
| F.3 | Teilweise | 1.2.0 Vorlagen bearbeiten und löschen. Übernommene Turnierkonfigurationen bleiben unverändert. |
| F.4 | Fehlt | 1.1.0 Verlustfreier Turnierexport und Wiederimport einschließlich Beziehungen, Wertungen und Historien. |
| G.2 | Prüfung | Ab 1.0.1 dauerhaft beide Sprachfassungen, Tastatur, Kontrast, schmale Displays, reale Mobilgeräte und Joomla-Templates abdecken. |
| G.3 | Teilweise | Ab 1.0.1 Rollen prüfen. Granulare Rechte bei Kalender, Export, Sperren, Staffelleitung und Bildern jeweils mit der Funktion einführen. |
| H.2, H.5 | Prüfung | 1.0.1 und bei jeder Migration weitere Altformate und vollständige Wiederherstellung testen. Frühere Inkompatibilitätssperren bleiben bestehen. |

## Noch zu prüfende Abläufe

Die [ursprüngliche Abnahmeliste](tests-rc4.md#manuelle-abnahme-auf-dem-testserver) bleibt die praktische Grundlage. Ein verfügbarer automatisierter Test ersetzt keine noch ausstehende Praxisprüfung.

| Bezug | Zeitpunkt | Prüffall und erwartetes Ergebnis |
|---|---|---|
| I.1 | Jede Version | Bestehende PHP-, Browser-, Referenz- und Integrationstests erweitern, Ergebnisse und ausgelassene Prüfungen dokumentieren. |
| I.2 | 1.0.1, 1.5.0 | Berger mit vier und fünf Personen, Freirunde, kampflose Ergebnisse, Rückzug, Korrekturgrund und Sperre nach Auslosung. Später unabhängige Regel- und Dutch-Referenzen. |
| I.3 | 1.0.1 | Vereins-Rapid 10+3 über sieben Runden, gerade und ungerade Felder, Nachmeldung, Pause, Rückkehr, Korrektur, Buchholz, SB, Gleichstände und tatsächlich verwendete Jugend-, Alters-, Frauen- und Wertungspreise prüfen. |
| I.4 | 1.0.1, 1.2.0 | Sieben Runden Monster 5+0 mit 13 bis 18 Personen. Freilose mit 0, ½ und 1, keine direkten Folgefreilose, Bestätigungen, acht Feinwertungen, Partnerwechsel, feste Teams, Random und Whist mit 8/9 Personen. Fachliche Zweitprüfung ergänzen. |
| I.5 | 1.2.0, 1.4.0 | Vergleich mit den [810 bisherigen Simulationen](rotation-rc4.md). Laufzeit, Suchabbrüche und Verteilung messen. Prognosekalibrierung getrennt prüfen. |
| I.6 | 1.0.1, 1.2.0 | K.-o. mit 5 und 13 Personen, feste Setzung und Neusetzung, Bronze, Trost, Stichkampf, gerade und ungerade Teamduelle. Anschließend vollständige Varianten aus D prüfen. |
| I.7 | 1.1.0, 1.3.0 | Termin verschieben, Konflikt erzeugen, Stichkampf auslösen und zurücknehmen, Kalender erneut einlesen. Weder Dubletten noch veränderte Paarungen oder Wertungen. |
| I.8 | Ab 1.0.1 | Abschlüsse und Archivierung gewerteter und ungewerteter Turniere vergleichen. Genau eine zulässige Ratingänderung je Abschluss, keine Doppelverbuchung oder Veränderung fremder Historien. |
| I.9 | Ab 1.0.1 | Neuinstallation, Update mit finalem Paket, Abbruch, Neuinstallation über zurückbehaltene Tabellen und Rücksicherung auf leerer Instanz bis zum Login. Menüs, Medien, ACL, Termine, Serien, Preise und Historien vergleichen. Weitere unterstützte PHP-, Joomla- und Datenbankkombinationen ergänzen. |
| I.10 | Ab 1.0.1, Audit ggf. 2.0.0 | Zwei gleichzeitige Meldungen, veraltete Formulare, doppelte Abschlüsse und Änderungen an laufenden Turnieren unter InnoDB. Geschützte Aktionen mit und ohne Berechtigung und Token prüfen. Jugendprofile auch in Serien, Exporten und Turnierbäumen schützen. Externes Audit gesondert planen. |

## Abgleich früherer Dokumente und tatsächlicher Fehler

- **K.1 und L, M, N** Die damaligen Veröffentlichungsschritte sind erledigt. [RC4](releases/1.0.0-rc.4.md) und [Stable](releases/1.0.0.md) sind erschienen. [1.0.0](tests-1.0.0.md) übernahm RC4 fachlich unverändert. Die 22 Tabellen je geprüfter Installation blieben beim Update gleich. Die Freigabe schließt keine unbelegten Praxistests. Die Auswertung des Vereinsbetriebs folgt mit 1.0.1. Die Nachweise für das frühere [Release-Gate](planung-github.md) bleiben separat nachvollziehbar.
- **Bestätigte und behobene Fehler** Die Schutzprüfung nach Rückzug wurde vor RC4 ergänzt. Die falsche Erwartung eines Kanalwechsels im Browser-Test wurde korrigiert. Der anonyme Abruf der Release-Liste scheiterte am API-Limit. [PR 23](https://github.com/qhorinhalbhand/matemate-chess/pull/23) korrigierte die Veröffentlichung der Updatequellen. Als Regressionen weiter prüfen. Aus den dokumentierten Lücken ergibt sich kein weiterer belegter, noch offener kritischer Defekt.
- **Frühere Planung** Die [Beta-Entscheidungen](beta16-entscheidungen.md), [Migrations- und Wertungshinweise](wertungen-16.3.md), [RC1-Anforderungen](rc1-anforderungen.md), [RC2-Aufgaben](rc2-aufgaben.md) und [RC3-Abnahme](tests-rc3.md) sind historische Quellen. Regeln für Serienabschluss, Bonus und geteilte Preise bei Übertragung mit 1.1.0 erhalten. Abweichende Vereinsregeln vor Änderung klären. Keine Beta-Migration oder stille Änderung bereits abgeschlossener Tabellen.
- **Frühere Prüfgrenzen** Aus den [Beta-Tests](beta16-testbericht.md), [Wertungstests](testbericht-16.3.md), [Katalogtests](testbericht-beta18.md), [Beta-19-Tests](testbericht-beta19.md), [RC1](tests-rc1.md) und [RC2](tests-rc2.md) bleiben Hostinglimits, Katalogvollimporte, Ausfall während Migrationen, Rechtekombinationen, Zeitzonen, Cache, Endgeräte und Template-Anpassungen als Dauerprüfungen. Lasttests mit künstlichen Beständen in realistischer Größe. Externe Katalogformate und Betriebsgrenzen vor DSB-Anbindung in 1.4.0 erneut bewerten.
- **Ältere Funktionsbeschreibungen** Der spätere Stand in [RC4](tests-rc4.md) hat Teile der Berichte zu [Duellen](duels-rc3.md), [Rangfolgen](rankings-rc3.md), [Trostrunden](trostrunden.md) und [Terminen](schedule-rc3.md) überholt. Vorlagen speichern, phasenbezogene Duelle, Nachrücken und bedingte Termine existieren bereits. Die Tabelle nennt die verbleibenden Grenzen.

## Fachliche Fragen aus früheren Planungen

- **Serien, 1.1.0** Vor dem Datenexport die heutigen Regeln für Teilnahmebonus bei Streichresultaten, Mehrfachzuordnungen, Sichtbarkeit und Abschluss an Beispielen bestätigen. Abgeschlossen oder archiviert ist nicht automatisch unveränderlich. Eine zusätzliche endgültige Sperre und die alternative Normalisierung nach gespielten Partien bleiben ohne fachlichen Beschluss zurückgestellt, weil beides bestehende Serienergebnisse beeinflussen könnte.
- **Parallele Wertungsserien, ab 1.0.1** Die bestehende Reservierung pro Person und Wertungsmodell unter Parallelzugriff testen. Neue Regeln für dauerhaft überlappende Serien bleiben zurückgestellt, bis Reihenfolge und Behandlung nachträglicher Ergebnisse festgelegt sind.
- **Spielzeit und Partnerbindung, 1.0.1 und 1.4.0** Ab 1.0.1 die tatsächliche Spielzeit nur bei verlässlicher Angabe getrennt von der Meldezeit speichern. Bei der späteren Analyse berücksichtigen, dass die individuellen Beiträge dauerhaft gleicher Partner aus gemeinsamen Ergebnissen nur eingeschränkt trennbar sind.
