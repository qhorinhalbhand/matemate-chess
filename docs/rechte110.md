# Rechte und Einstellungen in MateMate Chess 1.1.0

## Rechte in 1.1.0 Stable

[Aufstellungen](aufstellung110.md) benötigen O04 und O10. Für die Veröffentlichung und Änderungen einer freigegebenen Aufstellung kommt O34 hinzu. Auch bei öffentlichen Terminen gilt für eine mannschaftsinterne Aufstellung H02 mit eindeutiger Kontozuordnung. Status und Spielberechtigung sind mit P01 und P05 einzeln geschützt, Änderungen mit P02 und P06. Ein Spieltermin erteilt keine Einsicht in die Kartei. [Gegnerstammdaten](vereine110.md) nutzen die bestehenden Stammdatenrechte.

## Kassenwart und Mitgliederkartei

Die [vollständige Matrix](../com_matemate/admin/src/Shared/rights-1.1.tsv) enthält 246 Kennungen einschließlich zurückgestellter Aufgaben für 16 Standardprofile. Die bisherigen Rollen 01 bis 15 behalten ihre Kennungen. Falls eine lokale Kopie bereits Kennung 16 verwendet, bleibt ihre bisherige Basisrolle in Kraft. Beim nächsten Entwurf verschiebt MateMate diese Kopie zusammen mit ihren Zuordnungen auf die nächste freie Kennung oberhalb von 16. Die Aktivierung erfordert unverändert Prüfung und Bestätigung.

### Einrichtung und Kontrolle

1. In Joomla für das vorgesehene Konto die Backend-Anmeldung (`core.login.admin`) und den Verwaltungszugriff auf die Komponente (`core.manage`) erlauben. Die Anmeldung alleine genügt nicht. Keine globale Administration oder Super-User-Rechte erteilen. Explizite Joomla-Verbote für Anlegen, Bearbeiten und Löschen beachten.
2. In den Komponentenoptionen die Mitgliederkartei einschalten. In Einstellungen → Benutzer & Rechte bei Benutzer- oder Gruppenzuordnung **Kassenwart** wählen. Änderungen vor Aktivierung im Entwurf und anschließend unter Effektive Rechte mit dem richtigen Konto kontrollieren. Auch geerbte Gruppen prüfen. Berechtigungen aus mehreren wirksamen Zuordnungen addieren sich.
3. Mit separater Sitzung **Spieler** öffnen. Spielerpflege, externe Kataloge und Mitgliederkartei prüfen. Der Kassenwart erhält A04, B01 bis B20 einschließlich inaktiver Spieler, L03 für Spielerimport, L09 und L12 im Spielerimport sowie P01 bis P17. Eine Turnierleitung, Rechteverwaltung oder Vollsicherung wird damit nicht vergeben.
4. Bei rein personenbezogenem Leserecht und bestehendem Joomla-Backendzugang ist die direkte Adresse `administrator/index.php?option=com_matemate&view=players&members=1` verwendbar. Jede Person und jeder Datenbereich werden getrennt geprüft. Das Einschalten der Kartei alleine erteilt keine Berechtigung.

| Gegenstand | Lesen | Ändern |
|---|---|---|
| Mitgliedschaft | P01 | P02 |
| Historie | P03 | P04 |
| Spielberechtigung | P05 | P06 |
| Kontakt | P07 | P08 |
| Anschrift | P09 | P10 |
| Ansprechpartner | P11 | P12 |
| Beitrag | P13 | P14 |

P15 erlaubt den Export im Rahmen der Leserechte. P16 erlaubt das Entfernen sensibler Daten, P17 die Sammelbearbeitung. Die Rechte der Vereinsvorstände und Kassenwarte umfassen standardmäßig alle 17 Aufgaben. Bei ausgeschalteter zentraler Rechteverwaltung bleibt der Zugriff auf die vertraulichen Daten auf die Joomla-Komponentenadministration mit `core.admin` beschränkt. Bei deaktivierter Kartei bleiben gespeicherte Daten einschließlich ihrer Sicherung geschützt.

| Weitere Rolle | Leserechte ab Werk | Begrenzung |
|---|---|---|
| Spielleiter, Stellvertretung, Spielerverwalter | P01, P05, P07 | vereinsweit |
| Jugendwart | P01, P05, P07, P09, P11 | Jugendbereich und ausdrücklich zugewiesene Spieler im selben Auftrag |
| Mannschaftsführer | P01, P07 | Nur bei Altbeständen mit wirksamer Kaderfreigabe für dieselbe Mannschaft und Saison. O03 und bei Kontakt auch O09 erforderlich |
| Trainer | P07 | ausdrücklich zugewiesene Spieler |
| übrige Standardprofile | keine | auch keine Freigabe über allgemeine Spielerbearbeitung |

Die vereinfachte Spielerzuordnung erteilt keine Rechte auf die Mitgliederkartei. Weitere Felder und Filter werden nur mit eigenen Leserechten angezeigt. Für zusätzliche inaktive Spieler ist B20 notwendig. Zur Prüfung im Reiter Effektive Rechte jeweils die betreffende Person auswählen. Erziehungsberechtigte sind ein eigener Datenbereich.

### Schutz vollständiger Sicherungen

M02 bis M07 verlangen zusätzlich alle globalen Leserechte P01, P03, P05, P07, P09, P11, P13 und P15. M06 verlangt darüber hinaus die verbleibenden P-Rechte. Das gilt auch bei deaktivierter Kartei. Somit genügt beispielsweise eine alleinige Spielleiterzuordnung nicht für den Download eines lokalen Vollbackups. Statusinformationen unter M01 enthalten keine vollständigen Datensätze. Bei einer Rücksicherung von Rollenzuordnungen sind die bestehenden zusätzlichen Administratorprüfungen einzuhalten.

`php tests/member-rights117.php` prüft unter anderem die Grenzen nach Spieler, Saison, Rolle, aktiver Freigabe und Datenbereich sowie den Erhalt bisheriger Rollenkopien. `tests/integration/member-rights117.py` setzt auf den isolierten Joomla-Testkonten aus der Rollenprüfung auf. Die Abnahme mit den tatsächlich vorgesehenen Konten im Verein bleibt separat erforderlich.

## Kalender und Vorgaben

Die bisherigen Rollen und die Zuordnungen der Rechtematrix bleiben erhalten. F06 umfasst die Anzeige freigegebener Ausgangsstellungen für Chess960 und Eröffnungen. E18 bleibt für Chess960 zuständig. Für die Eröffnungswahl am Turnier gelten E19 und J05 im erlaubten Bereich mit Leserecht J01. Die Stammdatenrechte J02 bis J04 für Anlage, Änderung und Löschung werden dadurch nicht vergeben. Für unveröffentlichte Turniere C01 prüfen. Kalenderfarben folgen der Kategorienverwaltung, Serienänderungen den bestehenden Bearbeitungsrechten inklusive Jugendbereich. Die Hinweise im Backend erklären D13/B03 für die externe Suche und zusätzlich D14/D02 für die kombinierte Übernahme und Anmeldung.

## Schnelleinrichtung

1. Als Komponentenadministrator unter Einstellungen → Benutzer & Rechte → Benutzerzuordnung das Konto suchen. Für eine ganze Joomla-Gruppe die Gruppenzuordnung wählen. Für den Spielleiter die Rolle Spielleiter wählen. Sie gilt vereinsweit. Ausnahmen bei Bedarf unter Erweiterte Einschränkungen wählen.
2. Vorschau prüfen, Entwurf speichern und Auswirkungen vor Aktivierung prüfen. Änderungen für alle Konten bestätigen. Unter Effektive Rechte mit dem vorgesehenen Konto kontrollieren. Für den Jugendwart den Bereich Jugend bewusst auswählen.
3. Als Spielleiter bei **Vereinsmannschaften → Saisons** eine Saison anlegen. Unter **Mannschaften** die Saison und einen Namen eingeben, bei Bedarf die Joomla-Konten für Mannschaftsführung und Stellvertretung auswählen. Die Zuordnung gilt nach dem Speichern für diese Mannschaft in dieser Saison. Bei einem Wechsel das bisherige Konto ersetzen oder entfernen. Andere manuelle Aufträge und Gruppenrechte separat prüfen.
4. Wer zunächst selbst eine Mannschaft anlegen soll, erhält die Rolle Mannschaftsführer mit O29. Dazu können Mannschaft und Saison im Auftrag beide leer bleiben. Den Entwurf aktivieren. Dann im Frontend unter **Meine Mannschaften** mit dem vorgesehenen Konto eine Mannschaft erstellen und die Zuordnung prüfen.

## Spielerkonten und Rücksicherung

Unter Benutzer & Rechte → Spielerkonten das Joomla-Konto und das interne Profil auswählen, prüfen und bestätigen. Verknüpfungen gelten sofort, unabhängig von Rollenentwürfen. Sie erteilen keine Verwaltungsrechte. Kalendertermine mit „Nur Mannschaft“ setzen eine eindeutige aktive Verbindung in beide Richtungen, eine Zuordnung zur Mannschaft und das Leserecht für interne Termine voraus. Eine Führungsrolle allein genügt dafür nicht. Für eine Korrektur die Verbindung lösen und neu anlegen. Die Ansicht zeigt Zeitpunkt und Bearbeiter für beide Schritte. Eine Person und ein Konto können jeweils nur einen Partner haben. Bei Konflikten auch die Ernennungen in offenen Saisonmeldungen prüfen. Deren Zuordnungen bleiben beim Lösen des allgemeinen Kontolinks erhalten.

Lokale Sicherungen enthalten die Verknüpfung samt Protokoll (`club_records`, Typ `account`) und die Ernennung in den Mannschaftsdaten (`entry` mit `captain`, `deputy` und `selfManaged`, bei früheren Ernennungen `leaders`) mit Konten, Freigaben, Einschränkungen und Protokoll. Die Rücksicherung prüft die Kontoidentität aktiver Verknüpfungen und offener Ernennungen. Bei Änderungen verlangt sie die ausdrückliche Wiederherstellung von Einstellungen und Rechten durch den Komponentenadministrator. Dabei können ältere Ernennungen erneut gelten. Vorher und nachher prüfen. Kein portabler Transfer.

## Abnahme vor dem Wechsel

1. Datenbank und Dateien der Installation extern sichern. Gruppen, Verweigerungen und übergeordnete Joomla-Zugänge erfassen. Das Update aktiviert kein neues Verfahren. Auf 1.0.7 folgt zunächst der Joomla-Modus. Bei aktiven RC1-Zuordnungen bleiben die zusätzlichen Joomla-Prüfungen bis zur Aktivierung bestehen.
2. Unter Einstellungen → Benutzer & Rechte mit einem Komponentenadministrator zunächst die Gruppenzuordnungen prüfen. Geerbte Joomla-Mitgliedschaften gelten mit. Für eine Einzelperson eine Benutzerzuordnung wählen. Bei gleichem Namen auch den Benutzernamen oder die übergeordnete Gruppe prüfen.
3. Rolle und Aufträge auswählen. Eine Person kann mehrere Aufträge haben. Jeder Auftrag muss für sich Aufgabe und Objekt abdecken. Eine Ausnahme entfernt das Recht nur für diesen Auftrag. Ein anderer Auftrag kann es weiterhin gewähren. Für Turnierleiter auch die benötigten Spieler auswählen. Schiedsrichter erhalten E14 ausschließlich mit Delegation.
4. Eine Werkseinstellung über Rollen kopieren oder unter Berechtigungsmatrix ein Profil laden. Die [versionierte Matrix](../com_matemate/admin/src/Shared/rights-1.1.tsv) bleibt unverändert. Geplante Aufgaben sind wirkungslos. Zurücksetzen betrifft den Entwurf der gewählten Rolle. Profil Administrator bleibt Joomla vorbehalten.
5. Mit „Vorschau ohne Speichern“ Auswirkungen prüfen. Entwurf speichern. Unter Effektive Rechte Person und konkretes Objekt wählen. Bei mehreren gewählten Objekten müssen alle im selben Auftrag enthalten sein. Zuordnungen einzeln und kombiniert prüfen. Ergebnisse hängen zusätzlich von Status, Veröffentlichung, Feldwerten und konkurrierenden Eingaben ab. Für Zuordnungen aus RC1 ohne entsprechendes Objekt die betroffene Zeile ausdrücklich korrigieren oder entfernen.
6. Auswirkungen vor Aktivierung prüfen und insbesondere entfallende Befugnisse mit den bisherigen Aufgaben abgleichen. Die Übersicht zählt Änderungen je Aufgabencode in allgemeinen und zugeordneten Einzelbereichen. Sie simuliert keine konkreten Spielstände. Erst die bestätigte Aktivierung wechselt alle Konten. Die ursprünglichen Joomla-Mitgliedschaften bleiben erhalten. Zur Rückkehr unter Rollen den vorherigen Stand bestätigen. Ein vorhandener Entwurf wird dabei verworfen.
7. Getrennte Konten auf der isolierten Testinstallation verwenden. Auch fremde Objekte, unveröffentlichte Turniere, direkte POST-Aufrufe und Beamer-Abrufe prüfen. Vor Wiederverwendung einer Installation die Zuordnungen mit ihren Originalobjekten abgleichen. Komponentenparameter mit Berechtigungen gehören ausschließlich zur ursprünglichen Installation.

## Zugriffswege

| Pfad | Zuständigkeit |
| --- | --- |
| Joomla | Anmeldung, Backendzugang, core.manage, core.admin, Komponenten- und Mediengrenzen. Ausdrückliche Verweigerungen bleiben wirksam. |
| Rights | Öffentliche, interne, individuelle und geerbte Aufträge samt Objektbereichen und lokalen Rollendifferenzen. Nach Aktivierung erfordert ein unbelegtes fachliches Joomla-Recht keine zweite Freigabe. |
| TournamentRules, TaskRights, TournamentActions | Aufgabenlisten, zugewiesene Objekte und Feldrechte für Verwaltung und Turnierleitung. Ergebniseingaben werden gegen den vorherigen Stand geprüft. E15 mit E16 führt den Abschluss einschließlich Rating aus. Ohne E16 ist für ein gewertetes Turnier nur die Freigabeanforderung möglich. |
| SiteRenderer, DisplayController, EventDesk | Geschützte Turnierleitung über A03, eingeschränkte Meldung über E08, Korrektur über E09. Bei D03 ist nur die eingeschränkte Erfassung am Turnier vorgesehen. |
| Presentation | Geschützte Seite und Live-Abruf prüfen F01, Umschalten F02, Layout F03, Wertungen F04, Siegerehrung einschließlich Endergebnis F05, freigegebene Chess960-Stellung F06 und Medienauswahl F08 mit Joomla-Medienrechten. Die Turnierzuordnung für F01 bis F06 gilt auch beim laufenden Abruf. |
| RightsPanel | Joomla-Parameter für allgemeine Vorgaben, Darstellung, Turniere und gemeinsame Wertungsmodelle. N08 für Berechtigungen. Komponentenadministratoren finden die erweiterte Joomla-Konfiguration unter System. |

## Jugendbereich

Der Auftrag muss den Bereich Jugend enthalten. Unter Turniere gelten N04 bis N07 dort für Altersgruppierung, den Vorgabewert „Ohne Wertung“, zusätzliche Vertraulichkeit und den Gruppenvorschlag. Leere Vorgaben erben vom Verein. Gemeinsame Ratingmodelle und globale Gruppen bleiben geschützt. Ein Gruppenvorschlag ändert keine Mitgliedschaft.

Ein unter Jugendbereich neu angelegtes Turnier erhält die Vorgaben, sofern keine konkreteren Werte gesetzt wurden. Die Jugendwart-Aufträge für diesen Bereich übernehmen das neue Turnier. Bestehende Turniere bleiben explizit zuzuordnen. Das Alter der Teilnehmer ändert keine Zuständigkeit. Ein Jugendsprecher benötigt einen eigenen Entwurf im zugewiesenen Jugendbereich. Die Veröffentlichung bleibt getrennt.

Die Prüfung der Matrix mit Testdoubles und die tatsächliche Abnahme mit getrennten Konten sind unterschiedliche Nachweise. Insbesondere externe Anmelderegeln und die fachlichen Voraussetzungen einer einzelnen Aktion separat prüfen.

## Mannschaftsaufträge

| Aufgabe | Vorstand, Spielleitung und Stellvertretung | Mannschaftsführung |
|---|---|---|
| O01 Saison anlegen | Ja | Nein |
| O02 Führung und Stellvertretung zuweisen | Alle | Nein |
| O03 Mannschaft ansehen, O04 Spieler zuordnen | Alle | Eigene |
| O09 freigegebene Kontakte aus Altbeständen, zusätzlich P07 | Alle | Eigene mit bisheriger Freigabe |
| O10 Verfügbarkeit einsehen und erfassen | Alle | Eigene |
| O29 Mannschaft anlegen | Ja | Ja, automatische Eigenzuordnung |
| O30 Mannschaft bearbeiten und in andere Saison übernehmen | Alle | Eigene |
| O31 Archivieren und wiederherstellen | Alle | Eigene |
| O32 Archivierte Mannschaft nach Bestätigung endgültig löschen | Alle | Nein |
| O33 Spieltermine anlegen, bearbeiten und entfernen | Alle | Eigene |
| O34 Kalenderveröffentlichung festlegen | Alle | Eigene |
| O35 Neuen Spielort beim Spieltermin speichern | Ja | Eigene Termine |

Die Komponentenadministration erhält alle aktiven Aufgaben. Ohne aktivierte zentrale Rechteverwaltung bleiben Mannschaftsaufgaben ihr vorbehalten. Der Jugendwart benötigt den Bereich Jugend und arbeitet dort mit den Rechten der Spielleitung. Eine ausdrücklich verweigerte Joomla-Berechtigung für die Organisation bleibt wirksam. O35 erlaubt weder die Änderung noch die Löschung zentraler Spielorte.

1. Für einen konkreten manuellen Auftrag Mannschaft und Saison gemeinsam wählen. Für eine zweite Mannschaft oder Saison einen weiteren Auftrag anlegen. Ohne beide Angaben entsteht kein Zugriff auf fremde Mannschaften. Eine Ausnahme wie O31 sperrt die betreffende Aufgabe in diesem Auftrag. Die automatisch erteilten Rechte bei Eigenanlage folgen dem wirksamen Auftrag. Die Spielleitung kann Konten auch direkt an der Mannschaft benennen.
2. Unter Effektive Rechte Konto, Mannschaft und Saison gemeinsam prüfen. Die Jugendzuordnung ergibt sich aus der Mannschaft. Mit getrennten Frontendkonten kontrollieren, dass die eigene Mannschaft sichtbar ist und fremde Mannschaften geschützt sind. Ein Backendzugang ist dafür entbehrlich.
3. Zum Entzug den Auftrag entfernen, Auswirkungen prüfen und aktivieren. Zusätzlich direkte Ernennungen, Gruppenmitgliedschaften und andere aktive Aufträge prüfen. Nach einem externen Gruppenwechsel muss auch ein zuvor geladenes Formular beim erneuten Absenden die aktuelle Berechtigung prüfen.

Die früheren Ligaaufgaben O05 bis O08 und O11 bis O28 sind gesperrt. Die ursprünglichen Kennungen und Daten bleiben für Altbestände erhalten. Auch ein Rollenentwurf kann diese Funktionen nicht aktivieren.

### Prüffälle

- `tests/squads118.php` prüft Eigenanlage, fremde Mannschaften, Spielplan, Sichtbarkeit, Spieler, Verfügbarkeit, Übernahme und Archivierung mit SQLite.
- `tests/team-rights.php` prüft die 16 Profile über 35 Kennungen, fremde Bereiche, fehlende Geltungsbereiche, Gastzugriff, getrennte Aufträge und Widerruf. `tests/rights-panel.php` prüft Kopie, Aktivierung und letzten Widerruf mit Testdoubles.
- `tests/integration/role-scenarios.py` und die zugehörige PHP-Hilfe sind für die isolierte Joomla-Installation in CI vorgesehen. Dort wird eine Mannschaftsführervorlage kopiert, O09 entfernt und O31 im Gruppenauftrag ausgenommen. Ein mobiles Frontendkonto speichert eine Verfügbarkeit. Bei parallelen Änderungen darf nur ein Auftrag auf demselben Datenstand erfolgreich sein. Nach Neuladen können beide Termine bearbeitet werden. Nach externem Gruppenwechsel muss derselbe Browser beim erneuten Absenden scheitern und die gespeicherte Verfügbarkeit unverändert bleiben. Die Ausführung ist anhand des betreffenden CI-Laufs nachzuweisen.

## Vor-Ort-Anmeldung

D13 und D14 ergänzten die ursprüngliche Matrix in RC5 auf 222 Aufgaben für die damaligen 15 Standardprofile. Der Kassenwart erhält keine automatische Turnierzuordnung.

| Profil | D13 für lokale Katalogsuche | D14 für Übernahme | D02 für Turnieranmeldung |
|---|---|---|---|
| Administrator, Spielleiter, Stellvertretung | Ja | Ja | Ja |
| Vereinsvorstand, Spielerverwalter | Ja | Ja | Nein |
| Jugendwart | Zuständiges Turnier | Zuständiges Turnier | Zuständiges Turnier |
| Turnierleiter | Zugewiesenes Turnier | Zugewiesenes Turnier | Zugewiesenes Turnier |
| Schiedsrichter | Zugewiesenes Turnier | Nein | Nein |
| Übrige Standardprofile | Nein | Nein | Nein |

Die kombinierte Aktion benötigt D02, D13, D14 und B03 am selben Turnier. Die interne Suche verlangt D02 und B03, die externe Suche D13 und B03, die manuelle Neuanlage D02 und D03. B04 steuert die Ausgabe des Jahrgangs, B20 die Sichtbarkeit inaktiver Profile. Für öffentliche und unveröffentlichte Turniere gelten weiterhin die bisherigen Zutrittsregeln mit A03 im Frontend, A04 im Backend und C01 bei unveröffentlichten Turnieren. Ein Spielerverwalter ohne eigene Turnierzuordnung nutzt die bisherige Spielerverwaltung. D13 und D14 erteilen weder Backendzugriff noch B06, B07 oder B14. Die Zuordnung zu einem bestehenden Profil ohne eindeutig gespeicherte Kennung erfolgt separat in der Spielerverwaltung.

[Anmeldung und Abnahme](registration115.md)
