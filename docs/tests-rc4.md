# MateMate Chess 1.0.0-rc.4 · Abnahmebericht vom 15.12.2026

**Empfehlung** Auf dem separaten Testserver prüfen. Es gibt noch keine Freigabe für den Produktivbetrieb. Dutch ist ausdrücklich verschoben und kein Freigabehindernis. Für Stable müssen die praktischen Kernabläufe, Rollen, Rücksicherung und die unten aufgeführten offenen P0-Prüfungen bestanden oder der Einsatzbereich ausdrücklich begrenzt sein.

Codebasis 6f7f94c, Paketstand 42babf1937320059e15a76ed654f35855fd575de. [PR 21](https://github.com/qhorinhalbhand/matemate-chess/pull/21). Die [erste CI-Prüfung](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/49591264262) bestand für beide Joomla-Versionen.

Installationsdatei MateMate_Chess_1.0.0-rc.4.zip, SHA-256

    5e8411b02def4c0f44b2869c1690fc44dba423d37f8a855b2bcefce302383c51

## Anforderungsmatrix

Erfüllt bezeichnet den konkret genannten Umfang. Teilweise bedeutet eine Grenze der Umsetzung oder der Nachweise. Offen ist nicht abgenommen. Historische RC3-Anleitungen gelten weiter, soweit nachstehend unverändert.

|Auftrag|Stand|Umfang und Grenze|
|---|---|---|
|A.1|Erfüllt|Explizite Wahl, Vereinsstandard, gesperrte Kombinationen.|
|A.2|Erfüllt|Keine Verbandsmeldung, Anerkennung oder Zertifizierung behauptet.|
|A.3|Teilweise|[Regelversionen und Links](strict-rc4.md) für das Berger-Profil, keine automatische Aktualisierung.|
|A.4|Erfüllt|Positivliste Einzel-RR, Klassik, Rapid und Blitz. Andere Kombinationen im Profil gesperrt.|
|A.5|Verschoben|Kein vollständiges Dutch, keine Vergleichstests dafür, keine Ersatzpaarung.|
|A.6|Verschoben|Keine Beschleunigung im strengen Profil.|
|A.7|Teilweise|Manuelle Eingriffe begrenzt, Ergebniskorrektur mit Grund und Verlauf. Keine allgemeine Schiedsrichterakte.|
|A.8|Teilweise|Spielfrei, kampflos und erklärter Rückzug getrennt. Folgerunden einzeln erfassen.|
|A.9|Teilweise|SB, Siege, gespielte Siege, Schwarzsiege, direkter Vergleich. Kein vollständiger FIDE-Katalog.|
|A.10|Erfüllt|Punkte im Profil zuerst, Kriterien vor Beginn konfigurierbar, danach gesperrt.|
|A.11|Teilweise|Minuten+Inkrement mit 60-Züge-Grenzen, keine mehrstufige strenge Kontrolle.|
|A.12|Teilweise|Bestätigung und Checkliste, keine vollständige Ausschreibungsgenerierung.|
|A.13|Erfüllt|Profilwechsel vor Auslosung mit Versionsprüfung und Bestätigung.|
|A.14|Offen|Kein TRF-Export oder Anerkennungsverfahren.|
|B.1|Erfüllt|Partnerbildung und Wettbewerb in Gruppen getrennt.|
|B.2|Teilweise|BYP und einmalige DYP-Losung für Swiss, RR und Team-K.-o. Wechselnde Partner mit fünf Varianten. Keine beliebige Kombination.|
|B.3|Erfüllt|Keine Ausscheidung mit wechselnden Partnern, serverseitige Ablehnung.|
|B.4|Erfüllt|Random mit neuer Losung, wiederholte Begegnungen möglich.|
|C.1|Erfüllt|Classic optimiert lokale Gegnerstreuung.|
|C.2|Erfüllt|Balanced nutzt Stärke, Partnerhistorie und OpenSkill-Chancen.|
|C.3|Erfüllt|Monster Swiss bringt hohe und niedrige Stände zusammen und orientiert Tische an Teamständen.|
|C.4|Teilweise|Vollständig validierte und gekürzte [Whist-Pläne](rotation-rc4.md) für dokumentierte Feldgrößen. Keine universelle Konstruktion.|
|C.5|Erfüllt|Kanonische Begegnung aus zwei ungeordneten Paaren, keine reine Vierersignatur.|
|C.6|Teilweise|Prüfung der aktiven Besetzung. Suchgrenze kann auch bei möglicher Lösung zum Abbruch führen.|
|C.7|Erfüllt|Verteilung nach bisherigen Freilosen, Ausschluss direkter Folgefreilose.|
|C.8|Teilweise|Gestufte Suche und Freigabe. Kein mathematischer Nachweis global minimaler Wiederholungen.|
|C.9|Erfüllt|0, ½ oder 1. Monster startet mit ½, sonst 1.|
|C.10|Erfüllt|Exakte Folge im Test tests/fixtures/rotation.php, individuelle Anpassung.|
|C.11|Erfüllt|[Acht Kriterien, Formeln und Richtungen](rotation-rc4.md), gespielte Begegnungen getrennt.|
|C.12|Teilweise|Turnierauswertung und Simulation, kein übergreifendes Analyseportal.|
|C.13|Teilweise|Rundenprotokoll mit Seed und Rückfallebene, keine vollständige Liste aller verworfenen Kandidaten.|
|C.14|Erfüllt|Eigenständige Berechnung und getrennte Speicherung.|
|D.1|Erfüllt|Baum und optionale Neusetzung, manuelle Setzung bleibt fest.|
|D.2|Erfüllt|Ausscheidungsgruppen, geteilter Rang oder Priorität der Setzliste.|
|D.3|Teilweise|Phasen im Editor kopieren und überschreiben. Nicht jede mögliche Folge im Browser durchgespielt.|
|D.4|Erfüllt|Gerade und ungerade Teamduelle, Stichentscheidungen.|
|D.5|Erfüllt|Vorzeitige Mehrheit mit Abbruchregel.|
|D.6|Teilweise|K.-o.- und Rundenauswahl an der Qualifikationsgrenze getestet. Kein Nachweis aller Mehrfachgleichstände und Statistikpfade.|
|D.7|Teilweise|Automatisches Nachrücken beim Auslosen der nächsten Trostrunde, keine dauernde Synchronisierung.|
|D.8|Teilweise|Feste Teams mit Double-Elimination-Zustand und Finaloptionen. Vollständige Abnahme beider Finalvarianten offen.|
|D.9|Offen|Weitere Kombinationen nur nach eigener Prüfung freigeben.|
|E.1|Teilweise|Bedingte Duelltermine aus Ergebnissen abgeleitet, Korrekturtest vorhanden.|
|E.2|Erfüllt|Stabile Kennungen bei Verschiebung und Umsortierung.|
|E.3|Teilweise|Zeitüberlappung, Reihenfolge, bekannte Spieler und Kapazität. Unbekannte spätere Sieger manuell prüfen.|
|E.4|Teilweise|Assistent, Wiederholung, Verteilung und Sommerzeit getestet. Kein vollständiger Ressourcenplaner.|
|E.5|Teilweise|ICS mit UID und SEQUENCE. Wiederimport in externe Kalender noch praktisch prüfen.|
|F.1|Teilweise|Partiebezogene Statistik einschließlich Armageddon, alte uneindeutige Daten bleiben unbekannt.|
|F.2|Erfüllt|Keine neue Ratingformel. Getrennte Prüfung von Modellhistorie und Turniertabelle.|
|F.3|Teilweise|Benannte unveränderliche Kopiervorlagen mit Kompatibilitätsprüfung. Keine eigene Vorlagenverwaltung.|
|F.4|Offen|Kein verlustfreier Einzelturnierexport mit Wiederimport. Vollsicherung nutzen.|
|G.1|Erfüllt|Gruppierte Formate mit Hinweisen.|
|G.2|Teilweise|Responsive Prüfungen, keine vollständige Prüfung aller Sprach-, Tastatur- und Bildschirmkombinationen.|
|G.3|Teilweise|Bestehende Rechte, kein neuer Satz granularer Einzelrechte.|
|H.1|Erfüllt|Unvereinbare Altdaten sperren das Update auch nach Freigabe.|
|H.2|Teilweise|Fortsetzung von Swiss und RC3-K.-o. geprüft. Nicht jede historische Variante migriert.|
|H.3|Erfüllt|Keine automatische Umstellung auf strenge Regeln.|
|H.4|Erfüllt|Direkte RC2-Updates auf beiden Plattformen mit und ohne Alt-K.-o. getestet.|
|H.5|Teilweise|Stichproben und Rücksicherung unten. Vollständige Betriebswiederherstellung offen.|
|I.1–I.10|Teilweise|Einzelergebnisse und nicht durchgeführte Prüfungen unten.|
|J.1–J.4|Erfüllt|README, Änderungen, Betrieb, Technik, Rotation, Regelprofil und Roadmap aktualisiert.|
|K.1|Teilweise|Version, ZIP, Hash, Git und CI. Kein Live-Release oder Feedwechsel.|
|L, M, N|Teilweise|Vereinsabläufe priorisiert. Bericht und Checkliste vorhanden. Praktische Freigabe steht aus.|

## Tests und Nachweise

- I.1 · Ausgangsstand 32 PHP-Skripte, RC4 alle 37 unter tests/*.php erfolgreich. 118 PHP-Dateien syntaktisch geprüft, Komponenten-XML geparst, DE/EN-Schlüssel auf Gleichheit und Duplikate geprüft. 8 Python-Skripte erfolgreich, einschließlich korrigiertem Test-Datenbankersatz für Ranglistenvorlagen.
- I.2 · Abweisung von Swiss, Beschleunigung, ungültigen Zeiten und Buchholz im strengen Profil. SB-Beispiel mit kampflosem Sieg ergibt 2 Punkte, SB 2, einen gespielten und zwei Gesamtsiege. Rückzug vor der Hälfte entfernt eine Person aus der Vierertabelle. Schutz gegen widersprüchliche Folgeergebnisse ergänzt. Kein Dutch-Test.
- I.3 · Freies Rapid 10+3, 16 Spieler, sieben Runden, Punkte/BH/SB, Berichtigung und Abschluss. Bestehende Tests für Preise, Teilnahme, Pausen, Rollen, Serien und Datenschutz. Keine vollständige Feierprobe mit realen Bedienern.
- I.4 · Je sieben Runden 5+0 mit 13/16 Classic, 14/17 Balanced, 15/18 Swiss einschließlich Ergebnisänderung, Freiloszahl, Folgefreilosen und Gesamtpunktzahl. Zusammen mit Rapid 56 Prüfungen je Joomla-Installation. Random und Whist separat mit Testdaten. Kein unabhängiger Schiedsrichtervergleich jeder Optimierungsentscheidung.
- I.5 · [810 simulierte Turniere, Messwerte, Verteilungen und Grenzen](rotation-rc4.md). Bei Balanced mittlerer Prognoseabstand 5,39 Prozentpunkte, Classic 14,34. Keine Folgefreilose in der Stichprobe.
- I.6 · Bestehende K.-o.-Tests plus Ranggruppen, Phasen, Teamduelle und mehrfache Qualifikation. Reale Joomla-Skripte für Team- und Einzel-K.-o. bestanden. Rest siehe D.
- I.7 · Bedingte Termine, Verschiebung, Konflikte, ICS, enge und breite Ansichten. Kein externer Kalenderdienst.
- I.8 · OpenSkill.py 6.2.0 mit 512 Begegnungen × 9 Werten, größte absolute Abweichung 7,11 × 10⁻¹⁵. Glicko-2-Referenz und Simulationen bestanden. Gemischtes K.-o. mit getrennten Remis in Klassik, Rapid, Blitz und Armageddon. Keine rückwirkende Schätzung fehlender Disziplinen.
- I.9 · Windows, PHP 8.3.20, MariaDB 11.4.8, Joomla 5.4.7 und 6.2.2. Endpaket jeweils frisch installiert. Alle zehn Joomla-CLI-Skripte auf beiden Systemen erfolgreich. Der Katalogtest verweigerte zunächst eine bereits befüllte Hilfsinstanz wie vorgesehen. Auf leeren Instanzen zuerst ausgeführt. Chromium prüfte Dashboard, Beginn, Filter, Layout, Navigation und strenge Formatauswahl auf beiden Systemen. CI zusätzlich Ubuntu, PHP 8.3 und MySQL des Runners. Keine weiteren PHP-Versionen lokal.
- I.10 · Quellprüfung der Aktionen, Rollen, Ausgabe, Eingabeprüfung und Turniersperren. Profilwechsel über core.edit im Backend, historische Korrektur über matemate.correct, Rangfolge über vorhandene Bearbeitungsrechte. Gemeinsame Joomla-Tokenprüfung beibehalten. Veraltete Formulare, Änderungssperren, Privatsphäre, gesperrte Updates und abgeschlossene Turniere in Regressionstests. Kein umfassendes externes Audit, kein paralleler Lasttest mit mehreren Turnierleitungen und keine vollständige Negativmatrix aller HTTP-Aktionen. Vor Stable offen.

### Migration und Wiederherstellung

Browser-Upload über Joomla jeweils direkt von RC1, RC2 und RC3 auf 5.4.7 und 6.2.2 mit dem RC4-Vorabbau 84e78c95… vor ergänzter Rückzugsprüfung und Sprachhinweis. Gleiches Migrationsschema wie im Endpaket. Kein erneuter Durchlauf aller sechs Updates mit dem endgültigen Hash. Nur künstliche Daten. Abweisung alter K.-o.-Daten bei RC1/2 und alter Monster-DYP-Daten bei RC3 auch nach Ausnahmeversuch. Nach Umstellung ausschließlich des künstlichen Sperrdatensatzes blockierte ein aktives Turnier das Update bis zur bewussten Freigabe. RC-Kanal blieb ausgewählt, Automatik aus. Keine eigene Löschaktion des Installers. [Schema](technical.md).

RC2/3 vor und unmittelbar nach dem Update ohne Differenz in verglichenen Tabellenprüfsummen und ausgewählten Termin-, Ergebnis- und Rundenfeldern. Bei RC1 ist wegen der zusätzlichen Spalte public_visibility die vollständige Spielertabelle nicht bytegleich. Vergleich der RC1-Sicherung auf Joomla 5 nach anschließendem Turnierabschluss mit 12/12 Stammdatensätzen ohne Änderungszeit und Chess960-Wert, 12/12 Anmeldungen, 6/6 alten Modellhistorien sowie den Partien des abgeschlossenen Turniers erfolgreich. 18/24 Ratingzeilen gleich, sechs nach Abschluss des laufenden Chess960-Turniers verändert. Keine pauschale Gleichheitszusage für alle Tabellen. Geteilte Plätze und Abschluss nach Upgrade in allen sechs Fällen bestätigt. RC3-K.-o. nach Stichentscheidung in Runde zwei fortgesetzt.

SQL-Sicherungen RC1 und RC3 in getrennten Datenbanken wieder eingelesen und stichprobenartig geprüft. Eine Sicherung mit Dateien und Joomla-Konfiguration bis zum Login wiederherzustellen bleibt manuell offen. Beim Update keine alte laufende Wertung ungesichert überschreiben. Kein Eingriff auf Vereinsservern.

### Wiederholung in einer isolierten Testumgebung

    for test in tests/*.php; do php "$test" || exit 1; done
    for test in tests/*.py; do python "$test" || exit 1; done
    find com_matemate tests -name '*.php' -print0 | xargs -0 -n1 php -l
    python tools/build.py dist
    php "$site/cli/joomla.php" extension:install --path="$(realpath dist/*.zip)"
    for suite in matemate ratings rounds registration update-lock openings knockout team-ko strict club; do
      php "tests/integration/joomla-$suite.php" "$site" --synthetic-local-test || exit 1
    done
    python tests/integration/overview-browser.py "$base"
    python tests/integration/upgrade-browser.py "$base" dist/MateMate_Chess_1.0.0-rc.4.zip --synthetic-local-test

Browser benötigt lokale Testzugänge MM_QA_USER und MM_QA_PASSWORD. Für Updates eigene Altinstanz mit aktivem Testturnier, MM_QA_FROM und bei Sperrproben MM_QA_BLOCK_KO oder MM_QA_BLOCK_DYP verwenden. Niemals auf Vereinsdaten ausführen.

## Manuelle Abnahme auf dem Testserver

- [ ] Dateien und Datenbank sichern, in einer zweiten leeren Instanz wiederherstellen, einloggen und Ranglisten vergleichen. ZIP mit SHA-256 prüfen.
- [ ] Alte DYP-Daten erkennen und Sperrmeldung prüfen. Nur bestätigte entbehrliche Testdaten nach Sicherung manuell bereinigen. RC-Kanal prüfen. Aktive Turniere regulär beenden. Menüs, Rollen und Wertungshistorien vergleichen.
- [ ] Rapid wie I.3 durchführen. Ungerade Zahl, verspätete Anmeldung, Pause und Rückkehr ausprobieren. Erste Runde berichtigen, Paarungen und BH/SB von Hand nachrechnen. U-, Ü-, Frauen- und Wertungspreise einschließlich Gleichstand prüfen.
- [ ] Je einen Lauf wie I.4 durchführen. Partner, Gegner, Freilose und alle acht Kriterien protokollieren. Mit 0, ½ und 1 wiederholen. Keine Folgefreilose. Ausfall und Bestätigungsdialog bei erschöpften Partnern prüfen.
- [ ] BYP und einmalig geloste Teams bis zum Ende unverändert lassen. Random darf wiederholen. Bei Whist mit 8 und 9 Spielern jeden Partner einmal und Gegner zweimal prüfen. Bei Rotation darf kein K.-o. erscheinen.
- [ ] Berger 4 und 5 Teilnehmer, einmal kampflos, Rückzug, Korrekturgrund, Sperren nach Auslosung. Strenges Swiss darf nicht startbar sein.
- [ ] K.-o. mit 5 und 13 Teilnehmern, Neusetzung an und aus, Bronze, Stichkampf und Nachrücken. Teamduell mit gerader und ungerader Länge und beiden Doppel-K.-o.-Finaloptionen durchspielen.
- [ ] Spieltag verschieben, Konflikt erzeugen, Stichkampf auslösen und wieder zurücknehmen. ICS zweimal in einen Testkalender einlesen und auf Dubletten prüfen.
- [ ] Zwei Sitzungen melden dasselbe Ergebnis. Die veraltete Eingabe muss abgewiesen werden. Jugendwart, Spielleiter, Turnierleiter und Gast getrennt prüfen. Ausgeblendete Kinderprofile auch in Serien und K.-o.-Bäumen kontrollieren.
- [ ] Gewertete und ungewertete Turniere abschließen, nur einmalige passende Ratingänderung prüfen. Archivieren, öffentliche Anzeige, Darkmode, Notebook und Smartphone kontrollieren.
- [ ] Befunde mit Format, Runde und anonymisierten Schritten festhalten. Bei Wertungs-, Datenschutz-, Migrations- oder Ergebniskonflikten keine Stable-Freigabe.
