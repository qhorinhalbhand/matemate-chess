# Testbericht für 1.0.0-beta16.3

9. Dezember 2026 · Ausgangspunkt codex/beta16 bei 77b13ad · ausschließlich lokale synthetische Daten

## Ergebnis

Alle 16 PHP-Testdateien liefen mit Exitcode 0 durch. Das Protokoll enthält 369 PASS-Zeilen und keine FAIL-Zeile. Zusätzliche numerische Assertions und Simulationen zählen nicht einzeln mit. 50 PHP-Dateien bestanden die Syntaxprüfung, 10 XML-Dateien ließen sich parsen. Das installierbare ZIP enthält 56 Dateien einschließlich Manifest, Update-SQL und MIT-Lizenz. Der Vergleich mit dem Komponentenverzeichnis war bytegleich.

SHA-256 des Installationspakets ist 81644C745630C340262BDC40A47039F591E16B8895589528F149A81E6DC46C54.

## Mathematik und Langzeitverhalten

- OpenSkill.py 6.2.0 gegen PHP, 512 Begegnungen mit je neun Werten. Maximale absolute Differenz 7,11 × 10⁻¹⁵ bei Toleranz 10⁻¹⁰. Geprüft wurden auch Skalierung, Team- und Spielerreihenfolge, disjunkte Bretter, extreme Stärkeunterschiede, Unsicherheiten und Inaktivität.
- Glickmans Beispiel ergibt 1464,0506705393, RD rund 151,52 und Volatilität rund 0,059996. Die Differenz zur gerundeten Angabe 1464,06 ist kleiner als 0,01 Punkte. Weitere Fälle umfassen Remis, überraschende Siege, umgekehrte Reihenfolge, leere Perioden und Inaktivität.
- Simulation über 400 Runden mit 24 synthetischen Personen je Szenario. Korrelation und mittlerer quadratischer Fehler mit gezogener Wurzel in Punkten betrugen bei Monster-DYP 0,9875 und 92,80, bei Chess960 0,9877 und 33,19 und bei festen, bewusst ungleichen Paaren 0,4125 und 191,62. Feste Partner mit identischen Startwerten bleiben allein anhand gemeinsamer Ergebnisse ununterscheidbar. Siehe [Versuchsaufbau und Zwischenstände](wertungsmodelle.md).

## Regressionen und Datenintegrität

Die Tests mit SQLite und Joomla-Testdoubles decken feste Teams, wechselnde Partner, Nachmeldungen, Pausen, Freilose, kampflose Ergebnisse, Punktkorrekturen, ungewertete Veranstaltungen, unabhängige Setzwerte, nachträglich geänderte Parameter, manuelle Eingaben, gezielte Rücksetzungen, modellspezifische Grenzen und die Veröffentlichung erst nach Abschluss ab. Eine künstlich veraltete Revision blockierte die gesamte Glicko-2-Periode. Ein erzwungener Fehler beim zweiten Prognose-INSERT ließ weder eine Teilveröffentlichung noch verwaiste Prognosen zurück. Der anschließende erneute Abschluss gelang.

Vor der Integration scheiterte die Zuordnung neuer Turniere zur neuen Engine. Weitere rote Tests zeigten die falsche Setzquelle bei Schweizer Einzelturnieren, einen fehlenden Veröffentlichungsfilter im alten Diagramm und die Kürzung eines manuellen Chess960-Startwerts mit Nachkommastellen. Die korrigierten Fälle sind Teil des grünen Endlaufs. Auch die bisherigen Tests zu Serien, Paarungssystemen, Rollen, Routing, Preisen und K-Faktor-Turnieren liefen durch.

## Echte Joomla-Umgebungen

Lokales Windows, PHP 8.3.20 und MariaDB 11.4.8 mit InnoDB. Beide Joomla-Versionen wurden jeweils frisch und mit einer bestehenden Komponente getestet.

| Prüfung | Joomla 5.4.7 | Joomla 6.2.2 |
| --- | --- | --- |
| Neuinstallation und echte Modellturniere | bestanden | bestanden |
| Update von Beta 16.2 sowie erneute Installation | bestanden | bestanden |
| Prüfsummen von zehn Bestandstabellen vor und nach Update | identisch | identisch |
| Öffentliche Rangliste und Spielerprofil über HTTP in Chromium | bestanden | bestanden |
| Zwei synchron gestartete PHP-Prozesse auf derselben Spielermenge | nicht separat ausgeführt | bestanden |

Die Prüfsummen erfassten Spieler, Turniere, Anmeldungen, Einzelpartien, Teams, Runden, Begegnungen, beide Freilostabellen und die bisherige Wertungshistorie, sortiert nach ID. Die Serien wurden separat durch die Regressionstests geprüft. Die Neuinstallation unter Joomla 6 erfolgte vor der letzten Präzisionskorrektur. Das finale ZIP wurde dort erneut installiert und mit derselben Testsuite geprüft. Joomla 5 wurde nach der letzten fachlichen Korrektur frisch installiert. Nach dem Durchlauf aller PHP-Tests wurden in elf Dateien ausschließlich die Zeilenenden vereinheitlicht. Die abschließende Paketprüfung umfasst PHP-Lint, XML, Renderer-Test, erneute Installation auf beiden Versionen, Modellturniere und HTTP.

Der CLI-Integrationstest prüfte je Durchlauf 16 Bedingungen inklusive Startreservierung, unveränderter Werte vor Abschluss, beider Modelle, Prognose und Ablehnung eines doppelten Abschlusses. Beim zusätzlichen Paralleltest auf der leeren Joomla-6-Testinstanz versuchten zwei PHP-Prozesse mit getrennten Datenbankverbindungen nach einer gemeinsamen Startbarriere, zwei DYP-Turniere mit denselben vier Personen auszulosen. Genau eine Runde wurde angelegt. Der andere Prozess meldete die Reservierung. Nach Entfernung der beiden offenen Testturniere waren alle Reservierungen freigegeben.

## Sicherheitsprüfung

- Die bestehende serverseitige Prüfung der Joomla-Rechte und POST-Token wurde für Spielerbearbeitung, Moduswechsel und Abschluss nachvollzogen. Keine neuen öffentlichen Schreibendpunkte. Regressionen prüfen Rollen, ungültige Token, veraltete Eingaben und endgültige Ergebnissperren.
- SQL-Zugriffe auf Modellwerte verwenden typisierte IDs, validierte Systemkennungen, Datenbank-Quoting und Objektoperationen. Jede moderne Veröffentlichung prüft Reservierung, Revision und Algorithmusversion in einer Transaktion. Modellverläufe werden in der öffentlichen Ansicht über veröffentlichte abgeschlossene Turniere gefiltert.
- Der Test für eine zurückgezogene Veröffentlichung prüft sowohl das bisherige Diagramm als auch die neue Historie. Ausgabekodierung wurde mit HTML in Namen und Verlaufstiteln geprüft. Die Chromium-Prüfung fand in den getesteten Seiten weder das synthetische Geburtsdatum noch den verborgenen Turniertitel. Öffentliche Gesamtwerte können weiterhin private Ergebnisse indirekt widerspiegeln.
- Playwright prüfte die Komponentenfarben im simulierten hellen und dunklen Admin-Design sowie Auswahl, Freilos und Wiederfreigabe in der manuellen Paarung.

## Reproduktion

Vom Repository-Stamm mit PHP 8.3 und python3 im Suchpfad. Für Playwright wird Chromium benötigt, für den Referenzvergleich openskill==6.2.0. Die lokale Ausführung verwendete die absoluten Pfade der portablen Laufzeiten. Der Joomla-Test schreibt synthetische Daten und ist nur für isolierte Testinstallationen vorgesehen.

~~~powershell
foreach ($f in Get-ChildItem tests/*.php) {
    & php $f.FullName
    if ($LASTEXITCODE) { throw $f.Name }
}
python -X utf8 tests/openskill-reference.py
python -X utf8 tests/admin-theme.py
python -X utf8 tests/manual-selection.py
php <Joomla-Verzeichnis>/cli/joomla.php extension:install --path=<absoluter-ZIP-Pfad>
php tests/integration/joomla-ratings.php <Joomla-Verzeichnis> --synthetic-local-test
~~~

Für die Syntaxprüfung wurde php -l auf jede PHP-Datei angewandt. XML und Archivinhalt wurden mit Python ElementTree und zipfile geprüft. Der HTTP-Test rief als Gast die Ansichten ranking und player mit synthetischer ID 3 auf beiden lokalen Servern auf. Die lokalen Hilfsskripte für Prüfsummen, Prozessbarriere und HTTP verwenden installationsspezifische Daten und gehören nicht zum Produktpaket.

## Nicht geprüft und verbleibende Grenzen

Kein Produktivsystem, keine echten Vereinsdaten, kein separater MySQL-Server, keine weiteren Joomla-6-Unterversionen und kein Dauerlasttest. Keine vollständige manuelle Abnahme aller Rollen und Konfigurationsfelder im Browser, keine vollständige Prüfung fremder Templates und kein externer Penetrationstest. Eine Prüfung der Prognosekalibrierung anhand realer Vereinsdaten steht aus. Die Meldezeit ist ein Ersatz für die tatsächliche Spielzeit. Weitere Betriebsentscheidungen stehen in den [Migrationshinweisen](wertungen-16.3.md).
