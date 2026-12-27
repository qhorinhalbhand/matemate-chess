# Spieler anmelden · RC5

Vor der ersten Auslosung in der Turnierleitung **Spieler anmelden** wählen. Das funktioniert im Frontend ohne Backendzugang. Die Anmeldung steht bei einem geplanten, nicht archivierten Turnier zur Verfügung. Für Unterturniere und bereits ausgeloste feste Teams gelten weiterhin die normalen Teilnahmebedingungen.

1. Mindestens zwei Zeichen eingeben. Vor- und Nachname funktionieren in beliebiger Reihenfolge, auch als Teile eines Namens. Für eine Kennung die vollständige DSB-Kennung oder FIDE-ID eingeben. Alternativ nach dem Verein im Hauptdatensatz suchen. Die Suche läuft nach kurzer Pause oder mit der Eingabetaste. Mit der Quellenauswahl lassen sich die Treffer eingrenzen.
2. Zuerst die internen Treffer prüfen. Bei Namensgleichheit Verein, Wertungen und gegebenenfalls Jahrgang vergleichen. Der Jahrgang ist an B04 gebunden. Ohne B20 wird kein inaktives internes Profil angezeigt. Bei unklarer Zuordnung die Spielerverwaltung hinzuziehen.
3. **Anmelden** benutzt das bestehende Profil. **Übernehmen und anmelden** erstellt einen aktiven Gast mit verborgenem Profil und speichert die externen Kennungen. Stimmen die FIDE-Kennung eines DSB-Eintrags und eine FIDE-ID überein, erscheinen beide Quellen zusammen. Ein vorhandener Link hat Vorrang. Die Turnierleitung kann bestehende Stammdaten und Verknüpfungen hier nicht bearbeiten.
4. Bei einer Person ohne Kennung **Manuell neu anlegen** öffnen, Vor- und Nachnamen eingeben und bestätigen. Bei Namensgleichheit entscheidet die Spielerverwaltung. Dafür dort zuerst die Profile prüfen und über die vorhandene Katalogverwaltung ausdrücklich verknüpfen oder getrennt anlegen.
5. Die Live-Suche bleibt auf der Seite. Nach einer erfolgreichen Übernahme lädt MateMate die Teilnehmerliste und Auslosungsoptionen neu und fokussiert das Suchfeld. Bereits gemeldete Personen haben keine zweite Anmeldeschaltfläche.

## Daten und Grenzen

Die Suche verwendet ausschließlich die [lokal importierten Kataloge](katalog.md). Ohne Katalog bleiben interne Suche und manuelle Anlage nach Berechtigung möglich. Die Ansicht zeigt höchstens 15 interne und je 10 externe Treffer vor dem Zusammenfassen. Bei sehr großen Katalogen kann die Suche nach Namens- und Vereinsteilen länger dauern. Zusatzvereine aus weiteren Mitgliedschaften stehen über die Katalogverwaltung zur Verfügung.

Bei einer Neuanlage werden die vorhandenen Namen, der Verein, das Geburtsjahr, die DWZ und positive Standard-, Rapid- und Blitz-Wertungen übernommen. Ein vollständiges Geburtsdatum wird bei dieser Übernahme weder ausgegeben noch gespeichert. Im bisherigen Datenmodell gibt es keine Felder für den FIDE-Titel und den nationalen Verband pro Person. Der beim Import gewählte Länderfilter ist keine verlässliche Verbandsangabe für eine Person.

Eine spätere Katalogaktualisierung lässt die Links bestehen. Veränderungen mit der [Katalogverwaltung](katalog.md) prüfen und bestätigen. Positive niedrigere Werte können übernommen werden. Fehlende Werte allein löschen keine vorhandene Wertung. Die Anmeldung führt keinen nachträglichen Abgleich historischer Setzwerte oder Mannschaftsaufstellungen durch.

Bei einem Konflikt die Suche wiederholen und die Teilnehmerliste prüfen. Parallele Schreibvorgänge verwenden die vorhandene Schreibsperre. Anlage, Verknüpfungen und Aufnahme in die Teilnehmerliste erfolgen in einer Transaktion. Inaktive Personen müssen vor einer erneuten Anmeldung in der Spielerverwaltung geprüft werden.

## Abnahme mit synthetischen Testdaten

Mit einem regulären Turnierleiterkonto ein zugewiesenes Turnier öffnen. Ein internes Profil, getrennte DSB- und FIDE-Treffer, einen gemeinsamen Treffer und einen Gast manuell anmelden. Gleichnamige, internationale und inaktive Personen prüfen. Die Anmeldung in einem zweiten Fenster wiederholen. Die Liste darf jede Person nur einmal enthalten. Die Spielerverwaltung prüft Gaststatus, Profilsichtbarkeit und dauerhafte Links. Mit einem Schiedsrichterkonto nur suchen. Bei einem fremden Turnier darf kein Zugriff möglich sein. Zusätzlich ohne importierte Kataloge prüfen.

Die automatisierten Szenarien stehen in tests/integration/registration115.php, tests/registration115.py und tests/integration/role-scenarios.py. Der eigenständige Browsertest verwendet simulierte JSON-Antworten. Die Rollenprüfung verwendet die installierte Joomla-Komponente im isolierten CI-System.

## Lokaler Prüflauf RC5

In der isolierten Joomla-Testinstallation mit synthetischen Datensätzen und einem regulären Frontend-Turnierleiter wurden fünf Anmeldungen gespeichert. Ein Profil war intern vorhanden, je ein Treffer kam aus DSB und FIDE, ein Treffer besaß beide Kennungen und eine Person wurde manuell erfasst. Die Suche trennte zwei gleichnamige Profile und zeigte dem Turnierleiter kein inaktives internes Profil. Die Tastatureingabe für „Mueller“ fand „Müller“. Der Datenbankabgleich bestätigte die Teilnehmerzahl sowie Gaststatus, verborgenes Profil, fehlendes vollständiges Geburtsdatum, beide Kennungen und die DWZ- und Elo-Werte des gemeinsamen Treffers.

Die Prüfung erfolgte auf der installierten englischsprachigen Testversion mit nachgezogenen Komponenten- und Mediendateien. Sie ersetzt die Prüfung des endgültigen ZIP-Pakets nicht. Die Screenshots der Suchtreffer wurden bei 375, 768, 1366 und 1920 Pixeln visuell geprüft. Unter 992 Pixeln werden die Spalten je Treffer untereinander angezeigt. Eine absichtlich fehlgeschlagene Aufnahme und die Rücknahme der Anlage samt beider Kennungen wurden im SQLite-Integrationstest geprüft. Der Doppelklicktest läuft mit simulierten JSON-Antworten.
