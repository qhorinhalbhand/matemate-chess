# 1.1.0-rc.5 · Installation und Vereinsabnahme

Nur auf dem Testserver prüfen. Joomla 6 ab 6.2.2, Web-PHP ab 8.5.0, MySQL ab 8.0.13 mit InnoDB. Vorher Sprache und Zugänge, Dateisicherung und vollständigen Datenbankabzug kontrollieren. MateMate-Archiv zusätzlich herunterladen. Keine Rückkehr zu einer älteren Version durch bloßes Einspielen dieses Archivs. Laufende Turniere vorher beenden.

## Aktualisieren

1. Deutsch und Englisch vor Installation als gewünschte Joomla-Sprachen einrichten. Joomla installiert Sprachdateien nur für vorhandene Sprachverzeichnisse.
2. Unter Softwareupdates RC wählen und in Joomla die Mindeststabilität Release Candidate setzen. Cache der Erweiterungsupdates leeren und erneut suchen. Alternativ das Installations-ZIP nach SHA-256-Vergleich über die Joomla-Erweiterungsverwaltung installieren.
3. Das Dashboard muss 1.1.0-rc.5 anzeigen. Joomla- und Browsercache leeren. Browserfenster des Beamers neu öffnen. Stable bleibt auf 1.0.7.
4. Teilnehmer, vergangene Ergebnisse, Serien, Rechte, Kalenderpositionen, Mannschaftslisten und den Freigabestatus alter Chess960-Stellungen vergleichen.

## Praktische Abnahme

- [ ] Mit regulärer Turnierleiterrolle anmelden. Zugeordnetes Turnier öffnen, fremdes Turnier gegenprüfen. F06, E18, D02, D13 und D14 getrennt entziehen und neu prüfen.
- [ ] [Chess960](chess960-114.md), Schweizer Vereinsmodus, 20 Personen, fünf Runden, 10+3. Zufall je Runde, ohne Wiederholung, Freigabe mit Paarungen. Nr. 518 ist zulässig, sofern nicht ausgeschlossen.
- [ ] Runde 1 zunächst privat auslosen, bewusst Nr. 869 setzen und bestätigen. Nur die befugte Leitung sieht die Stellung. Weiß von links nach rechts Dame, Turm, Läufer, Läufer, König, Turm, Springer, Springer.
- [ ] Gast und [Beamer](screen106.md) gleichzeitig offen lassen. Paarungen freigeben. Diagramm, Nummer, Lesbarkeit, Vollbild und Seitenwechsel am echten Beamer prüfen. In Runde 2 darf die alte Stellung nicht als aktuell erscheinen.
- [ ] Ergebnisse korrigieren, eine Person zurückziehen, Turnier abschließen. Notfallunterlagen und Diagramme als PDF speichern. Sicherung auf geeigneter Kopie zurückspielen. Alle fünf Nummern und Ergebnisse vergleichen.
- [ ] [Anmeldung](registration115.md) mit interner Person, DSB, FIDE, beiden Kennungen, Namensgleichheit, Umlauten, ehemaligem Mitglied und manueller Neuanlage prüfen. Doppelklick und gleichzeitige Anmeldung versuchen. Kein neuer öffentlicher Eintrag oder automatischer Vereinseintritt.
- [ ] Blitz, Rapid und Chess960 in der Serie prüfen. Streichresultat, Bonus, Preise, Turnierlinks und Kalender kontrollieren. TRF16 nur für geeignete Einzelturniere verwenden und im Zielprogramm öffnen.
- [ ] Zwei Saisons, vier Mannschaften mit 8/8/4/4 Brettern, Wechsel der Führung, Stellvertretung, geschützte Plätze, Ersatz und parallele Nominierungen testen. Privatnotizen in öffentlichen Ansichten ausschließen.
- [ ] Smartphone, Tastatur, Hell/Dunkel und beide Sprachen ausprobieren. Bei Fehlern Rolle, Ansicht, Zeitpunkt und anonymisierten Screenshot an #94 geben. Sicherheitsbefunde vertraulich melden.

## Entscheidung vor Stable

| Einstufung | Offene Punkte |
|---|---|
| Releaseblocker | Eine ausdrückliche Stable-Freigabe fehlt. Datenverlust, unberechtigter Zugriff oder abweichende Stellungen würden die Freigabe unabhängig von grüner CI sperren. |
| Vor Stable zu beheben | Bestätigte Regressionen aus der Abnahme. Sprachreste und Kontrastabweichungen in tatsächlich genutzten Masken dokumentieren und kritisch bewerten. |
| Vor Stable durch Betreiber zu prüfen | Vereinsrollen, Testkopie, Geräte, reale Drucker, TRF-Zielprogramm, Backup und Wiederanlauf. #24, #26, #28–33 separat nachweisen. |
| Bekannte Einschränkung | Keine lückenlose Prüfung aller Rechte-, Termin-, Geräte- und Sprachkombinationen. Keine zusätzlichen Stammdatenfelder für FIDE-Titel und Nationalverband. Große Kataloge und spätere Schweizer Runden gesondert beobachten. |
| Spätere Version | Vollständiges FIDE-Dutch, allgemeine Mannschaftsturniere und Ligabetrieb gemäß Roadmap. |

Ein weiterer RC ist sinnvoll, wenn die Abnahme wesentliche Änderungen an Spielbetrieb, Migration, Rechten oder Veröffentlichung erfordert.
