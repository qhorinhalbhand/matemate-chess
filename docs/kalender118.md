# Vereinskalender in 1.1.0

## Kalender in 1.1.0

[Farben und Spielorte](vereine110.md) und [Sichtbarkeit von Aufstellungen](aufstellung110.md) sind für alle Mannschaftstermine relevant. Jugendspiele tragen die strukturierte Altersklasse vor dem Heimteam. Persönliche Verfügbarkeit und interne Besetzungshinweise sind kein Kalenderinhalt.

## Liste und Archiv

Unter **Vereinskalender → Einstellungen → Termine pro Seite** stehen 6, 12, 20, 25, 50, 100, eine individuelle Anzahl von 1 bis 10.000 und „Alle“ zur Auswahl. Die Voreinstellung ist 12. Das Einzelrecht H24 steuert diese Einstellung. Jeder Joomla-Menüeintrag vom Typ Vereinskalender hat unter **Optionen** eine eigene Auswahl. Standardmäßig gilt dort die globale Einstellung.

Die Suche umfasst alle berechtigten Termine der jeweiligen Ansicht. Neue Suchbegriffe, Änderungen der Filter und der Sortierrichtung beginnen auf Seite 1. Die Liste zeigt beim Blättern die Trefferzahl und behält die Besucherfilter. Jeder Einzeltermin zählt separat. Datum, Uhrzeit, Titel, Datensatz und Termin-ID bestimmen gemeinsam die Reihenfolge. Das Archiv blättert unabhängig und beginnt beim jüngsten vergangenen Termin. Monat, Tag, Modul, Backend und ICS behalten ihren eigenen Umfang.

Der Server prüft Berechtigungen, Menüfilter und Quelle, entfernt doppelte Turnierspieltage und sortiert vor dem Seitenschnitt. Dazu verarbeitet PHP weiterhin den passenden Terminbestand im Speicher. Der Browser erhält für die Liste nur die angeforderte Seite. Die Live-Suche benötigt JavaScript.

## Joomla-Menüs

Der interne Link „Vereinskalender“ öffnet die allgemeine Ansicht. Joomla kann die Turnierübersicht als übergeordneten Pfad verwenden. Nur ein ausdrücklich ausgewählter Kalendermenüeintrag liefert eigene Filter. Der allgemeine Kalender braucht keinen eigenen Menüeintrag. Veröffentlichungsschutz, Benutzergruppen und Jugendschutz gelten auch dort. Ein Menüfilter ersetzt keine Zugriffsbeschränkung.

- **Jugendtermine** mit Zielgruppe „Jugendliche“ zeigt nur entsprechend kategorisierte Termine. Der Berechtigungsbereich ist unabhängig davon.
- **Mannschaftskämpfe** mit Quelle „Mannschaftsspiel“ zeigt verknüpfte Spiele. Eine Vereinsmannschaft nach ihrer dauerhaften Kennung auswählen, um deren Spieltage saisonübergreifend anzuzeigen. Bei Bedarf zusätzlich eine Spielzeit wählen.
- **Vereinsturniere** mit Organisationsebene „Verein“ und Veranstaltungsart „Turnier“ setzt beide Zuordnungen voraus.
- Leere Felder bedeuten keine Einschränkung. „Alle Altersgruppen“ ist eine konkrete Zuordnung und behält ihre bisherige Kategorie-ID. Innerhalb einer Gruppe gilt ODER, zwischen den Gruppen UND.

Ältere zusätzliche Kategorien und erforderliche Gruppen erscheinen nur bei vorhandener Auswahl unter **Optionen** als bestehender Zusatzfilter. Sie wirken weiter einschränkend. Vor dem Entfernen die neue Auswahl prüfen und danach die Ergebnisse als Gast kontrollieren. Deaktivierte oder unbekannte Zuordnungen bleiben über ihre Kennung erkennbar. Neue Menüs haben keine zweite Filterkonfiguration unter „Erweitert“.

In der Verwaltungsübersicht **Allgemeine Sichtbarkeit** aufklappen. Die Tabelle unterscheidet den allgemeinen Kalender von den zugänglichen veröffentlichten Menüeinträgen. „Filter erfüllt“ beschreibt den Filtervergleich. Der Zeitraum, die Zugriffsrechte und die tatsächliche Veröffentlichung bleiben für jeden Besucher gesondert maßgeblich.

## Turnierquellen und Berechtigungsbereich

Die Auswahl neuer Quellen setzt Webfreigabe und einen laufenden oder zukünftigen Spieltag voraus. Sie ist nach dem nächsten relevanten Beginn sortiert. Ein vergangener erster Spieltag schließt spätere Termine nicht aus. Fehlt der Spieltageplan, gelten die regulären Turnierdaten. Bei Serien zählt der nächste relevante Termin eines veröffentlichten Einzelturniers. Maßgeblich ist die Kalenderzeitzone, standardmäßig Europe/Berlin. Ohne Ende bleibt der Tag bis zum Tagesende relevant. Eine bereits verknüpfte historische Quelle bleibt beim Bearbeiten erhalten.

Der Administrator und der entsprechend berechtigte Vereinsvorstand können den **Berechtigungsbereich** wechseln. Dafür sind die Vorstandsbasis oder Administratorrechte sowie H22 und die Bearbeitungsrechte erforderlich. Auch Zielbereich, gegebenenfalls H07, H06 und bei Terminfolgen H13 werden geprüft. Vor dem Speichern die Sichtbarkeit kontrollieren und den Bereichswechsel ausdrücklich bestätigen. Bei aktivem Veröffentlichungsschutz im Jugendbereich zuerst eine zulässige Sichtbarkeit wählen. Andere Bearbeiter sehen die Zuordnung schreibgeschützt. Mannschaftsspiele werden bei der Mannschaft gepflegt.

Die Änderung bleibt mit altem und neuem Bereich, Konto-ID und UTC-Zeit im Kalenderdatensatz dokumentiert. Das Protokoll ist im Bearbeitungsformular für Berechtigte einsehbar. Es wird weder im Frontend noch im Abonnement ausgegeben.

## Nachprüfung

1. Turnierübersicht und zwei verschiedene Jugend- oder Mannschaftsmenüs einrichten. Ein öffentliches Erwachsenenturnier mit sieben Spieltagen verknüpfen.
2. Als Gast über die interne Navigation nach dem Turnier suchen. Es erscheinen sieben Spieltage. Das Jugendmenü darf keinen dieser Einträge zeigen. Bei aktiver Suche zwischen Seiten wechseln, Filter löschen und den Monat über den Jahreswechsel wechseln.
3. Das Jugendmenü ändern, deaktivieren und löschen. Nach jeder Änderung die allgemeine Ansicht und das Abonnement prüfen. Mit und ohne SEF wiederholen.
4. Eine wöchentliche Folge mit Ausnahme zwischen den Bereichen verschieben. Termine, Ausnahme, Sichtbarkeit und Änderungsnachweis kontrollieren.

Automatisiert prüfen dies unter anderem `tests/site-routing.php`, `tests/calendar118.php` und `tests/integration/calendar118.py`. Der Browsertest benötigt eine isolierte lokale Joomla-Installation. Er legt synthetische Daten und Menüs an und stellt die SEF-Konfiguration anschließend wieder her.
