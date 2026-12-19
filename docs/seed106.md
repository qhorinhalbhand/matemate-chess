# Setzwertungen

Bei neuen Turnieren im Vereinsmodus ist „Disziplin mit Ersatzwertungen“ voreingestellt. Der Standardwert ist 1200. Die Turnierleitung kann die Reihenfolge bis zur ersten Runde ändern. Bei individueller Reihenfolge die gewünschten Quellen genau einmal wählen und die übrigen Felder leer lassen. „Nur Disziplinwertung“ steht dabei für die Wertung der aktuellen Disziplin. Bei Vorgabeturnieren gelten die Prioritäten von Klassik.

| Disziplin | Reihenfolge vor manueller Schätzung und Standardwert |
| --- | --- |
| Klassik | Klassik, DWZ, Rapid, Blitz |
| Rapid | Rapid, Klassik, DWZ, Blitz |
| Blitz | Blitz, Klassik, Rapid, DWZ |
| Chess960 | Chess960, DWZ, Klassik, Rapid, Blitz |
| Tandem | Tandem, DWZ, Klassik, Blitz, Rapid |

Die Modi für eine einzelne Quelle zeigen fehlende Werte ausdrücklich an. In der Teilnehmerliste unter „Manuelle Schätzung“ einen Wert von 1 bis 5000 eingeben. Ein leeres Feld entfernt die Schätzung. Bei Einzelquellen füllt sie ausschließlich Lücken. Automatische Ersatzwerte werden nie als Profilwert oder als Wert für einen Ratingpreis übernommen.

Die Setzung nutzt bei internen Wertungen gespielte Begegnungen auch während der vorläufigen Phase. Ohne Begegnung gilt ein abweichender, von Hand gepflegter Startwert als interne Schätzung. Der übliche Startwert 1500 und neue automatisch aus anderen Wertungen geschätzte Chess960-Startwerte werden übersprungen. Für ältere Profile fehlen Herkunftsdaten. Ein früher automatisch geschätzter, von 1500 abweichender Wert kann daher als interne Schätzung erscheinen. Eine absichtlich manuell gewählte 1500 lässt sich durch die Turnierschätzung angeben.

Die Anmeldung speichert Wert, Quelle und internen Status unabhängig von den Profilen. Änderungen der Setzregeln verwenden ausschließlich diesen Datenstand. Bei festen Teams zählt der Mittelwert, bei wechselnden Partnern nutzt die Auslosung die Einzelwerte. Die Modellzustände, Prognosen und Ranglisten außerhalb des Turniers bleiben getrennt. Der Turnierleiter kann im Vereinsmodus Schätzungen auch nach Beginn korrigieren, solange kein K.-o.-Plan vorliegt und das Turnier offen ist. Bestehende Paarungen bleiben stehen. Das Protokoll zeigt alte und neue Werte mit Quellen, UTC-Zeit und Benutzer-ID.

Das unterstützte strenge Berger-Profil verwendet ausschließlich die Disziplinwertung. Fehlende Werte kann die berechtigte Leitung vor Beginn nach Schätzung des Hauptschiedsrichters ergänzen. Ein Wechsel des Regelmodus setzt die Prioritäten zurück. Eine automatische Übernahme von Klassik für Rapid oder Blitz erfolgt im strengen Profil nicht. Die konkrete Ausschreibung ist zu prüfen. Siehe [FIDE C.04.2 Abschnitt 2.1](https://handbook.fide.com/chapter/GeneralHandlingRulesForSwissTournaments202602) und [Rapid- und Blitz-Wertungsbestimmungen](https://handbook.fide.com/chapter/B02RBRegulations2024). Die Setzung ersetzt keine Meldung an einen Verband.

Die Installation und der wiederholbare Installer ergänzen die Teilnehmerfelder seed_rating, seed_source, seed_manual, seed_internal und seed_audit sowie automatic_960 im Spielerprofil. Die Konfiguration liegt in rating_policy. Bestehende Turniere ohne neue Konfiguration und direkte ältere API-Aufrufe mit pairing_source behalten die bisherige Logik. Es erfolgt keine rückwirkende Neusetzung.

## Prüfen

- php tests/seed-rating.php prüft alle Prioritäten, Nullwerte und Einschränkungen.
- php tests/rating-service.php prüft mit SQLite unter anderem die Änderung einer Profilwertung, erneute Setzung aus den Anmeldedaten, Schätzungen, Protokoll und Abschlusssperre.
- Bei einer Joomla-Aktualisierung die Setzreihenfolge eines laufenden Altturniers vor und nach dem Update vergleichen. Bei Neuanlage eine Person ohne Rapid mit DWZ anmelden, Quelle prüfen, auf Einzelquelle wechseln und die Schätzung speichern. Die öffentliche Liste zeigt den Wert und die Quelle. Das Protokoll ist nur für die Leitung sichtbar.
