# Rechte und Einstellungen in MateMate Chess 1.1.0 RC6

## Kalender und Vorgaben ab RC6

Die 15 Rollen und die Zuordnungen der Rechtematrix bleiben erhalten. F06 umfasst die Anzeige freigegebener Ausgangsstellungen für Chess960 und Eröffnungen. E18 bleibt für Chess960 zuständig. Für die Eröffnungswahl am Turnier gelten E19 und J05 im erlaubten Bereich mit Leserecht J01. Die Stammdatenrechte J02 bis J04 für Anlage, Änderung und Löschung werden dadurch nicht vergeben. Für unveröffentlichte Turniere C01 prüfen. Kalenderfarben folgen der Kategorienverwaltung, Serienänderungen den bestehenden Bearbeitungsrechten inklusive Jugendbereich. Die Hinweise im Backend erklären D13/B03 für die externe Suche und zusätzlich D14/D02 für die kombinierte Übernahme und Anmeldung.

## Schnelleinrichtung

1. Als Komponentenadministrator unter Einstellungen → Benutzer & Rechte → Benutzerzuordnung das Konto suchen. Für eine ganze Joomla-Gruppe die Gruppenzuordnung wählen. Für den Spielleiter die Rolle Spielleiter wählen. Sie gilt vereinsweit. Ausnahmen bei Bedarf unter Erweiterte Einschränkungen wählen.
2. Vorschau prüfen, Entwurf speichern und Auswirkungen vor Aktivierung prüfen. Änderungen für alle Konten bestätigen. Unter Effektive Rechte mit dem vorgesehenen Konto kontrollieren. Für den Jugendwart den Bereich Jugend bewusst auswählen.
3. Als Spielleiter die Saisonmeldung der gewünschten Mannschaft öffnen. Unter Mannschaftsführung Spieler und optional das zugehörige Joomla-Konto ausdrücklich auswählen. Namen und Benutzernamen kontrollieren. Bei aktiver MateMate-Verwaltung die automatischen Mannschaftsrechte für jede Person separat anhaken. Kontakt nur mit Freigabe speichern.
4. Für kürzere Vertretungen eine getrennte Ernennung nur mit Vertretung anlegen. Beginn und Ende gelten einschließlich in UTC innerhalb der Saison. Die ernennende Person braucht O02 und O03. Die Delegation ist auf ihre eigenen Mannschaftsaufgaben und das Profil Mannschaftsführer begrenzt. Ein Joomla-Veto bleibt wirksam. Die Ernennung gilt ohne weiteren Rollenentwurf. Mit dem Konto Mannschaft und Saison unter Effektive Rechte gemeinsam prüfen.
5. Für Wechsel oder Korrektur die entsprechende Ernennung bestätigen und beenden, dann neu zuordnen. Das beendet beide Funktionen einer gemeinsamen Ernennung. Andere Ernennungen und manuelle Rechte bleiben erhalten. Offene Meldungen erlauben nur eindeutige Spieler-Konto-Paare. Es gibt keine Namensautomatik.

## Spielerkonten und Rücksicherung

Unter Benutzer & Rechte → Spielerkonten das Joomla-Konto und das interne Profil auswählen, prüfen und bestätigen. Verknüpfungen gelten sofort, unabhängig von Rollenentwürfen. Sie erteilen keine Rechte. Für eine Korrektur die Verbindung lösen und neu anlegen. Die Ansicht zeigt Zeitpunkt und Bearbeiter für beide Schritte. Eine Person und ein Konto können jeweils nur einen Partner haben. Bei Konflikten auch die Ernennungen in offenen Saisonmeldungen prüfen. Deren Zuordnungen bleiben beim Lösen des allgemeinen Kontolinks erhalten.

Lokale Sicherungen enthalten die Verknüpfung samt Protokoll (`club_records`, Typ `account`) und die Ernennung in den Mannschaftsdaten (Meldung, `leaders`) mit Konten, Freigaben, Einschränkungen und Protokoll. Die Rücksicherung prüft die Kontoidentität aktiver Verknüpfungen und offener Ernennungen. Bei Änderungen verlangt sie die ausdrückliche Wiederherstellung von Einstellungen und Rechten durch den Komponentenadministrator. Dabei können ältere Ernennungen erneut gelten. Vorher und nachher prüfen. Kein portabler Transfer.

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

## Mannschaftsaufträge ab RC3

Die 28 Aufgaben O01 bis O28 sind in der unveränderten Werksmatrix wirksam. Im bisherigen Joomla-Modus bleiben sie Komponentenadministratoren vorbehalten. Ein vorhandener aktiver zentraler Rechtebestand verwendet die Aufgaben der jeweiligen Vorlage. Eine ausdrückliche Joomla-Verweigerung für die Organisation bleibt bei zentraler Verwaltung wirksam. Frontend-Aufträge brauchen keinen Backendzugang.

1. Mannschaft und Saison anlegen. Unter Einstellungen → Benutzer & Rechte die Rolle Mannschaftsführer verwenden oder als eigene Vorlage kopieren. Eine Kopie übernimmt die beim Kopieren geltenden Abweichungen. Änderungen der gewählten Vorlage wirken nach Aktivierung für ihre Aufträge. Zum Beispiel O09 in der Vorlage abschalten, wenn alle Vertretungen ohne Kontakte arbeiten.
2. Unter Benutzer- oder Gruppenzuordnung Namen suchen und die Vorlage auswählen. Genau eine Mannschaft und eine Saison je Auftrag wählen. Für eine zweite Mannschaft oder Saison einen weiteren Auftrag anlegen. Unter Ausnahmen einzelne Aufgaben zusätzlich sperren, etwa O28 für eine Vertretung ohne Druckrecht. Die Angabe eines Namens in den Mannschaftsdaten erteilt keine Rechte.
3. Unter Effektive Rechte Konto, Mannschaft und Saison gemeinsam prüfen. Die Jugendzuordnung ergibt sich aus der Mannschaft. Die Auswahl Jugend allein dient zur Bereichsprüfung. Ein Jugendwart braucht den Auftrag für Jugend. Vorstand, Spielleiter und dessen Stellvertretung arbeiten vereinsweit. Der Vorstand darf O27 nicht ausüben.
4. Auswirkungen prüfen und den Entwurf bestätigen. Im Frontend mit getrennten Konten testen. Bei einer anderen Mannschaft darf ein Auftrag weder O03 noch O09 freigeben. Vorgänge für Ersatzspieler immer aus dem eigenen Auftrag starten.
5. Zum Entzug den Auftrag entfernen, Auswirkungen prüfen und aktivieren. Auch der letzte Auftrag kann ausdrücklich entfernt werden. Andere direkte oder über Gruppen geerbte Aufträge separat prüfen. Bei externem Entzug einer Gruppenmitgliedschaft die bereits geöffnete Seite erneut abrufen und das alte Formular absenden. Die erste Rechteprüfung je HTTP-Anfrage erneuert den Joomla-Rechtecache der Identität.

### Prüffälle

- `tests/team-rights.php` prüft die 15 Profile über 28 Aufgaben, fremde Bereiche, fehlende Geltungsbereiche, Gastzugriff, getrennte Aufträge und Widerruf. `tests/rights-panel.php` prüft Kopie, Aktivierung und letzten Widerruf mit Testdoubles.
- `tests/integration/role-scenarios.py` und die zugehörige PHP-Hilfe sind für die isolierte Joomla-Installation in CI vorgesehen. Dort wird eine Mannschaftsführervorlage kopiert, O09 entfernt und O28 im Gruppenauftrag ausgenommen. Ein mobiles Frontendkonto speichert eine Verfügbarkeit. Nach externem Gruppenwechsel muss derselbe Browser beim erneuten Absenden scheitern und die gespeicherte Verfügbarkeit unverändert bleiben. Die Ausführung ist anhand des betreffenden CI-Laufs nachzuweisen.

## Vor-Ort-Anmeldung ab RC5

Die 220 ursprünglichen Aufgaben bleiben erhalten. D13 und D14 ergänzen die Matrix auf 222 Aufgaben für die 15 Standardprofile.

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
