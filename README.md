# Tandem-Turnierverwaltung für Joomla

**Version:** 1.0.0-beta4
**Komponente:** `com_tandem`
**Mindestversion:** Joomla 6.2.0
**PHP:** mindestens 8.3
**Datenbank:** MySQL/MariaDB mit InnoDB und utf8mb4

## Installation

1. In Joomla als Administrator anmelden.
2. **System → Installieren → Erweiterungen** öffnen.
3. `com_tandem-1.0.0-beta4.zip` hochladen.
4. Danach unter **Komponenten → Tandem-Turnierverwaltung** die Verwaltung öffnen.
5. Unter **Komponenten → Tandem-Turnierverwaltung → Optionen → Berechtigungen** bei **„Ergebnisse melden“** für die Benutzergruppe **„Registered“** (oder die gewünschten angemeldeten Gruppen) die Berechtigung **Erlaubt** setzen. Besucher ohne Anmeldung erhalten unabhängig davon kein Eingabeformular.
6. Im Frontend einen Menüpunkt vom Typ **Systemlinks → URL** mit der relativen Adresse `index.php?option=com_tandem` anlegen oder die Komponente direkt über diese Adresse aufrufen.

Die Komponente prüft die Mindestversion beim Installieren. Beim Deinstallieren bleiben die Tabellen bewusst erhalten, damit Spieler- und Turnierhistorien nicht versehentlich verloren gehen. Vor einer endgültigen Datenlöschung ist ein Datenbank-Backup nötig.

## Enthaltene Funktionen

- Zentrale, dauerhaft gespeicherte Spielerdatenbank mit Vorname, Nachname, Kampfname, DWZ und Tandem-ELO.
- Manuelle Pflege der DWZ und Tandem-ELO; Tandem-ELO-Änderungen werden historisiert.
- Spieler können gelöscht werden, solange sie keine Turnierhistorie besitzen; ansonsten werden sie deaktiviert.
- Teilnehmer werden aus dem zentralen Spielerbestand in ein Turnier übernommen; für Turniere werden historische Stammdaten-Snapshots gespeichert.
- Fünf Tandem-Modi: Schweizer System mit festen Teams, Rundenturnier mit festen Teams, Schweizer System mit zufälligen Teams, Rundenturnier mit zufälligen Teams und MonsterDYP.
- Schweizer Paarungen berücksichtigen Punkte, Wertungssaat und bisherige Gegner; Freilose werden mit einem Punkt gutgeschrieben und möglichst nicht mehrfach an dasselbe Team vergeben.
- Rundenturniere erzeugen `Anzahl Teams − 1` Runden und verlangen eine gerade Teamzahl.
- MonsterDYP paart in Runde 1 den höchsten mit dem niedrigsten Tandem-ELO-Wert. In späteren Runden werden möglichst unterschiedliche Punktestände als Partner zusammengeführt. Partnerwiederholungen werden verhindert. Außerdem darf dieselbe Vierergruppe nicht erneut gegeneinander antreten, auch wenn sie in einer späteren Runde anders zu Partnerteams kombiniert würde. Wenn keine vollständige neue Partner- und Gegnerkombination ohne Wiederholungen mehr möglich ist, wird keine Runde erzeugt.
- Pro Begegnung gibt es zwei Bretter mit gegensätzlicher Farbverteilung. Der Sieg auf einem Brett entscheidet die Tandembegegnung; Remis-Eingaben sind nicht vorgesehen. Ergebnisse älterer Runden werden gesperrt, sobald eine spätere Runde erzeugt wurde, damit nachfolgende Paarungen nicht auf veralteten Ergebnissen beruhen.
- Rangfolge nach Punkten, Buchholz und Sonneborn-Berger.
- Tandem-ELO-Berechnung beim Turnierabschluss mit einstellbarem K-Faktor (Startwert 24). Die Teamwertung ist der Mittelwert der beiden Spielerwertungen; beide Teammitglieder erhalten die gleiche Änderung.
- Öffentliche Turnierlisten, Turniertabellen, Paarungen und Ergebnisanzeige.
- Ergebnismeldung nur für angemeldete Benutzer, denen die Joomla-Berechtigung `tandem.report` zugewiesen wurde.
- Spielerprofile mit Wertungsverlauf, Turnierplatzierungen, Tandem-ELO-Änderungen und Teamkollegen.
- Archivansicht getrennt von aktuellen Turnieren; veröffentlichte archivierte Turniere bleiben in Spielerprofilen sichtbar.
- Veröffentlichung und Archivierung sind voneinander unabhängige Einstellungen.

## Betriebshinweise

### Feste Teams

Bei festen Modi müssen alle Turnierteilnehmer genau einem Team zugeordnet sein. Teamnamen sind optional. Teamzuordnung und Teamnamen können bis zur Erzeugung der ersten Runde bearbeitet werden.

### Zufällige Teams

Die zufälligen Teams können in der Turnierverwaltung vor der ersten Runde erzeugt werden. Anschließend lassen sich optionale Teamnamen pflegen. Die Komponente kann die Zufallszuordnung ersatzweise beim Erzeugen der ersten Runde anlegen. Nach der Auslosung ist die Teilnehmerliste gesperrt; für Änderungen müssen zunächst alle zufälligen Teams entfernt und danach die Teilnehmer angepasst werden.

### Rundenturniere

Die gewünschte Formel `Teams − 1` ergibt bei einem vollständigen Rundenturnier nur für eine gerade Teamzahl eine Runde pro Gegner. Deshalb weist die Komponente ungerade Teamzahlen zurück.

### MonsterDYP

MonsterDYP benötigt mindestens vier Teilnehmer und eine Spielerzahl, die durch vier teilbar ist. Eine Runde wird verweigert, wenn keine vollständig neue Partnerkombination mehr existiert.

### Tandem-ELO

Für jedes Match wird die erwartete Teamchance aus den beiden Teamdurchschnitten berechnet:

`Änderung Team A = K × (tatsächliches Ergebnis − erwartetes Ergebnis)`

Team B erhält exakt die Gegenänderung. Bei einem Sieg gleich starker Teams und K=24 sind das beispielsweise +12 / −12 Punkte. Es handelt sich um die interne Tandem-ELO, nicht um eine offizielle FIDE-ELO- oder DWZ-Auswertung.

## Teststatus / bekannte Einschränkung

Die algorithmischen Hilfsklassen sind ohne Joomla-Abhängigkeit testbar. `php tests/run.php` prüft Rundenturnierpläne, Swiss-Paarungen, Freilose, MonsterDYP-Partner- und Gegnerwiederholungen, Ergebnissperren, Teilnehmer-Sperren nach Zufallsauslosung sowie Tandem-ELO-Grundformeln. `php tests/provider-smoke.php` prüft zusätzlich, dass der Joomla-Service-Provider den Namespace so an die Joomla-Fabriken übergibt, wie es Joomla 6 erwartet. `php tests/controller-output-smoke.php` schützt vor dem in Beta 2 aufgetretenen leeren Komponenten-Ausgabebereich.

**Wichtig:** In dieser Entwicklungsumgebung steht keine vollständige Joomla-6.2-Installation mit MySQL/MariaDB zur Verfügung. Die PHP-Syntax, XML-Manifeste, der Service-Provider-Smoke-Test und die algorithmischen Tests können hier geprüft werden; der tatsächliche Installationslauf, Joomla-ACL-Verhalten und Datenbankablauf müssen vor dem produktiven Einsatz auf einer Joomla-6.2-Testinstallation verifiziert werden. Diese Ausgabe ist deshalb ausdrücklich eine Beta 4 und noch keine als produktionsreif bestätigte Version.

## Beta 4 – Fehlerkorrekturen und Review

- Anzeige aller Tandem-Elo-Werte und Änderungen in ganzen Punkten; die Datenbank behält ihre Genauigkeit von zwei Nachkommastellen. In Eingabefeldern werden nur überflüssige Nullen entfernt. Ein angezeigter, gerundeter Änderungswert kann um einen Punkt von der Differenz zweier separat gerundeter Werte abweichen.
- Gut sichtbare primäre und Lösch-Schaltflächen auch in der dunklen Administrationsoberfläche.
- Administratoraktionen werden zusätzlich zu `core.manage` einzeln nach `core.create`, `core.edit` oder `core.delete` geprüft. Turnieraktionen außer dem Anlegen gelten als Bearbeiten. Nicht veröffentlichte Turniere akzeptieren keine öffentlichen Ergebnismeldungen.
- Alternative Freilosvergabe bei blockierten Swiss-Paarungen; MonsterDYP untersucht bis zu 250 alternative vollständige Partnerkombinationen (zusätzlich begrenzte rekursive Suche), falls die bevorzugte Kombination keine wiederholungsfreien Gegner zulässt.
- Bei Swiss und MonsterDYP lässt sich die Rundenzahl vor und während des Turniers ausdrücklich anpassen, aber nicht unter die Zahl bereits erzeugter Runden. Vor der ersten Runde wird eine offensichtlich unmögliche Rundenzahl abgewiesen. Bei vier MonsterDYP-Spielern ist aufgrund der strikten Vierergruppen-Regel nur eine Runde möglich. Weitere Einschränkungen können sich aus bisherigen Paarungen ergeben.
- Neue Tests: `php tests/review-regressions.php` und `php tests/player-render-smoke.php` (echter Renderer mit Test-Doubles, keine echte Joomla-Datenbank).

**Update von Beta 3:** Installations-ZIP direkt über die Joomla-Erweiterungsinstallation einspielen, nicht deinstallieren. Keine Schemaänderung erforderlich; vorhandene Datensätze bleiben erhalten.

## Beta 3 – Fehlerkorrektur

Die Backend- und Frontend-Controller geben das gerenderte HTML jetzt direkt aus. Joomla fängt diese Ausgabe beim Dispatch der Komponente ab. In Beta 2 wurde der Inhalt lediglich in den Dokumentpuffer geschrieben, wodurch die Komponentenansichten leer blieben. Regressionstest: `php tests/controller-output-smoke.php`.
