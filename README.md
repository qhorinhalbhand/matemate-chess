# Tandem-Turnierverwaltung für Joomla

**Version:** 1.0.0-beta2  
**Komponente:** `com_tandem`  
**Mindestversion:** Joomla 6.2.0  
**PHP:** mindestens 8.3  
**Datenbank:** MySQL/MariaDB mit InnoDB und utf8mb4

## Projektstand

Diese Ausgabe ist **Beta 2**. Sie enthält eine Joomla-Komponente mit zentralem Spielerbestand, fünf Turniermodi, Ergebniserfassung, Tandem-ELO, Spielerhistorie und Archivansicht.

Der vollständige Quellcode wird unter `com_tandem/` und `tests/` abgelegt. Das installierbare ZIP wird als GitHub Release bereitgestellt. Vor dem produktiven Einsatz ist eine Installation auf einer Joomla-6.2-Testinstanz mit MySQL/MariaDB erforderlich.

## Installation

1. Die Datei `com_tandem-1.0.0-beta2.zip` aus dem GitHub Release `v1.0.0-beta2` herunterladen.
2. In Joomla als Administrator anmelden.
3. **System → Installieren → Erweiterungen** öffnen und das ZIP hochladen.
4. Danach unter **Komponenten → Tandem-Turnierverwaltung** die Verwaltung öffnen.
5. Unter **Optionen → Berechtigungen** bei **„Ergebnisse melden“** für die Benutzergruppe „Registered“ (oder gewünschte angemeldete Gruppen) die Berechtigung **Erlaubt** setzen.
6. Im Frontend einen Menüpunkt vom Typ **Systemlinks → URL** mit der relativen Adresse `index.php?option=com_tandem` anlegen oder die Komponente direkt über diese Adresse aufrufen.

Beim Deinstallieren bleiben die Tabellen bewusst erhalten, damit Spieler- und Turnierhistorien nicht versehentlich verloren gehen. Vor einer endgültigen Datenlöschung ist ein Datenbank-Backup nötig.

## Enthaltene Funktionen

- Zentrale, dauerhaft gespeicherte Spielerdatenbank mit Vorname, Nachname, Kampfname, DWZ und Tandem-ELO.
- Manuelle Pflege der DWZ und Tandem-ELO; Tandem-ELO-Änderungen werden historisiert.
- Teilnehmer werden aus dem zentralen Spielerbestand in ein Turnier übernommen; für Turniere werden historische Stammdaten-Snapshots gespeichert.
- Fünf Tandem-Modi: Schweizer System mit festen Teams, Rundenturnier mit festen Teams, Schweizer System mit zufälligen Teams, Rundenturnier mit zufälligen Teams und MonsterDYP.
- Schweizer Paarungen berücksichtigen Punkte, Wertungssaat und bisherige Gegner; Freilose werden mit einem Punkt gutgeschrieben und möglichst nicht mehrfach an dasselbe Team vergeben.
- Rundenturniere erzeugen `Anzahl Teams − 1` Runden und verlangen eine gerade Teamzahl.
- MonsterDYP verhindert Partnerwiederholungen und erneute Begegnungen derselben Vierergruppe.
- Pro Begegnung gibt es zwei Bretter mit gegensätzlicher Farbverteilung. Der Sieg auf einem Brett entscheidet die Tandembegegnung; Remis-Eingaben sind nicht vorgesehen.
- Rangfolge nach Punkten, Buchholz und Sonneborn-Berger.
- Tandem-ELO-Berechnung beim Turnierabschluss mit einstellbarem K-Faktor (Startwert 24).
- Öffentliche Turnierlisten, Tabellen, Paarungen und Ergebnissanzeige.
- Ergebnismeldung nur für angemeldete Benutzer mit der Joomla-Berechtigung `tandem.report`.
- Spielerprofile mit Wertungsverlauf, Turnierplatzierungen, Tandem-ELO-Änderungen und Teamkollegen.
- Archivansicht getrennt von aktuellen Turnieren; veröffentlichte archivierte Turniere bleiben in Spielerprofilen sichtbar.

## Tests und Einschränkungen

Die algorithmischen Tests laufen mit `php tests/run.php`; der Joomla-Service-Provider-Smoke-Test mit `php tests/provider-smoke.php`.

**Wichtig:** In der Entwicklungsumgebung steht keine vollständige Joomla-6.2-Installation mit MySQL/MariaDB zur Verfügung. PHP-Syntax, XML-Manifeste, der Service-Provider-Smoke-Test und algorithmische Tests wurden geprüft. Der tatsächliche Installationslauf, Joomla-ACL-Verhalten und Datenbankablauf müssen vor dem produktiven Einsatz auf einer Joomla-6.2-Testinstallation verifiziert werden.

## Lizenz

GPL-2.0; siehe `com_tandem/LICENSE.txt`.
