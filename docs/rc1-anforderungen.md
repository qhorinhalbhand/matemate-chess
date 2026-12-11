# MateMate Chess – verbindliche Anforderungen für 1.0.0 RC1

Stand 9. Dezember 2026. Diese Spezifikation gilt erst nach ausdrücklichem Auftrag für RC1. Sie konkretisiert die [Entscheidung zur Neuinstallation](superpowers/specs/2026-12-09-rc-1.0.0-neuinstallation.md) und die [Roadmap](roadmap.md). In der Beta wird ausschließlich die sichtbare Produktidentität umgestellt.

## 1. Ausgangspunkt und Versionswechsel

- Letzten geprüften Beta-Stand vor der Umstellung durch einen Git-Tag oder einen gleichwertig dokumentierten Commit sichern. Die Entwicklungsgeschichte in Git bewahren. Die Umbenennung des Repositories in matemate-chess bleibt Aufgabe des Inhabers.
- Für RC1 neue Server, leere Joomla-Installationen und neue Datenbanken verwenden. Keine Verpflichtung zur Update-Kompatibilität aus der Beta und kein automatischer Beta-Migrator. Beta-Server und deren Daten niemals automatisch verändern oder löschen.
- Versionen bis einschließlich der letzten Beta bleiben unter com_tandem. RC1 stellt vollständig auf com_matemate um. Weitere RCs dienen der Stabilisierung, Fehlerbehebung und Qualitätssicherung. 1.0.0 ist die erste offizielle Produktivversion.
- Das Versionsschema einschließlich Vorabkennungen in Manifest, Paketen, Updateinformationen und Datenbankschemaversionen dokumentieren. Mit der Joomla-Versionsprüfung die Reihenfolge der letzten Beta, RC1, RC2, 1.0.0 und späterer Releases testen. Unter der neuen Kennung ab RC1 reguläre Migrationen und Updates bis 1.0.0 ermöglichen. Danach alle produktiven Spieler-, Turnier-, Wertungs-, Konfigurations- und Berechtigungsdaten zuverlässig erhalten.

## 2. Vollständige technische Umbenennung

| Bestandteil | Ziel |
| --- | --- |
| Komponente und Manifest | com_matemate und matemate.xml |
| PHP-Namespace | MateMate\Component\MateMate |
| Sprachschlüssel | COM_MATEMATE_* |
| Tabellen | #__matemate_* |
| Medien | media/com_matemate |
| Administration | administrator/components/com_matemate |
| Website | components/com_matemate |
| URL-Parameter | option=com_matemate |

Jeden Bezug fachlich prüfen. Keine unkontrollierte Textersetzung und keine unnötigen Aliasnamen. Der produktive Code soll die alte Kennung nicht benötigen. Tandem bleibt eine Schachvariante. Tandem-ELO, Tandemturnier und Tandemteam bleiben korrekte Fachbegriffe.

- Installationsmanifest, Service-Provider, Dependency Injection, Autoloading, Namespaces und produktbezogene Klassennamen umstellen.
- Datenbanktabellen, Indizes, SQL-Abfragen, Installation, Deinstallation und Update-Skripte umstellen.
- ACL, Asset-Zuordnungen, Komponentenparameter, Sprachdateien und Schlüssel anpassen. Vollständige Zuordnung aller Rollen und Rechte prüfen.
- Routing, Menüeintragstypen, Formulare, Controller, Models, Views, Templates, CSS, JavaScript, Medienpfade und Web Asset Manager überprüfen. AJAX-Endpunkte, Session- und Cache-Schlüssel einbeziehen.
- Build-Skripte, Tests, CI/CD, Dokumentation und Installationspakete anpassen. Nach veralteten technischen Verweisen suchen und verbleibende historische Verweise begründen.

## 3. Altlasten und Architektur

Vor jeder Entfernung die Aufrufer, Datenabhängigkeiten und Auswirkungen prüfen. Nachweislich entbehrliche Elemente entfernen. Dazu gehören die alten K-Faktor-Algorithmen und nur dafür benötigte Optionen, ungenutzter Code und Dateien, veraltete Hilfen und Abhängigkeiten, doppelte Implementierungen, redundantes CSS, überflüssige Konfiguration, Datenfelder und Tabellen, Beta-Workarounds, Kompatibilitätsschichten, Debug-Ausgaben, fest eingebaute Testdaten und Zugangsdaten. Inkonsistente Bezeichnungen korrigieren. Wesentliche Bereinigungen dokumentieren und durch Regressionstests absichern.

Geschäftslogik und Darstellung trennen. Paarungs- und Wertungsalgorithmen unabhängig von Joomla testbar halten. Wiederverwendbare Funktionen, einheitliche Eingabevalidierung, konsistente Fehlerbehandlung, nachvollziehbare Datenbankzugriffe und verständliche Namen prüfen. Komplexe Algorithmen dokumentieren, OpenSkill und Glicko-2 gegen die jeweiligen Referenzen testen. PHP- und Joomla-Kompatibilität sowie Lizenzen aller Abhängigkeiten prüfen. Funktionierende Komponenten nur gezielt überarbeiten.

## 4. Konsolidiertes Datenbankschema

Eine Neuinstallation erzeugt das aktuelle vollständige Schema direkt. Nicht benötigte Beta-Migrationen aus dem Paket entfernen. Ab RC1 eine neue konsistente Datenbank-Versionshistorie mit regulären Migrationen für Folgeversionen führen. Einheitliche Tabellenbezeichnungen, passende Datentypen, konsistente Primärschlüssel, eindeutige Schlüssel, geeignete Indizes, sinnvolle referenzielle Integrität und einheitliche Zeichenkodierung festlegen. Vollständige historische Wertungszustände und Prognosen erhalten. Kritische Änderungen transaktional ausführen. Abfragepläne und Laufzeiten mit größeren Spieler- und Turnierbeständen prüfen.

## 5. Verbindliche Sicherheits- und Datenschutzprüfung vor Freigabe

- SQL-Injection, XSS, CSRF, Joomla-ACL und serverseitige Zugriffskontrollen einschließlich direkter Aufrufe geschützter Endpunkte testen.
- Manipulierte URLs, Formularwerte, IDs und fremde Turnierzuordnungen prüfen. Eingaben serverseitig validieren und Benutzereingaben kontextgerecht ausgeben.
- Unberechtigte Ergebnisänderungen, Zugriff auf geschützte Spielerprofile, parallele Ergebnis- und Wertungsänderungen, Wiederholungen und Manipulation abgeschlossener Veranstaltungen prüfen.
- Uploads, Archive, Medienverwaltung, Quellenauswahl, Fehlerbehandlung und Offenlegung vertraulicher Informationen kontrollieren. Bekannte Sicherheitsprobleme aller Abhängigkeiten prüfen.
- Kinder- und Jugendturniere ausdrücklich berücksichtigen. Keine privaten Daten im Frontend, in öffentlichen APIs, Exporten oder Fehlermeldungen. Für automatisierte Tests nur künstliche oder ausdrücklich freigegebene Testdaten nutzen.
- Ergebnisse, offene Risiken, Abhilfen und Wiederholungstests dokumentieren. Keine RC-Freigabe ohne nachvollziehbare Bewertung.

## 6. Öffentliche Dokumentation

Ein verständliches Handbuch für Vereine ohne Kenntnis der Betaphase erstellen. Es umfasst Projektbeschreibung, Funktionsübersicht, Systemvoraussetzungen und unterstützte Versionen von Joomla, PHP und Datenbank, Installation, Konfiguration, Rollen und Berechtigungen, Spielerverwaltung, Anlegen und Verwalten von Turnieren, Turniermodi, Paarungsverfahren, Wertungssysteme, Turnierserien und Branding. Datensicherung, Wiederherstellung, spätere Updates, Datenschutzoptionen, Lizenzen, Hinweise für Mitwirkende und Entwickler sowie die Meldung von Fehlern erklären. Alle beschriebenen Abläufe gegen die ausgelieferte Version prüfen.

## 7. Abnahme und Testnachweise

1. Saubere Neuinstallation unter Joomla 5.4.7 und 6.x mit neuer Datenbank. Alle Tabellen, Registrierung, Medien- und Sprachdateien sowie Backend- und Frontend-Routing prüfen.
2. Alle Turnierformen und Paarungsverfahren, Spieler und Mannschaften, Wertungsmodelle, Serien, Berechtigungen, Archivierung und historische Auswertungen automatisiert und soweit möglich praktisch prüfen. Realistische Turniere mit verschiedenen Teilnehmerzahlen und Modi simulieren. Resultate und Verhalten mit dem gesicherten Beta-Stand vergleichen.
3. Branding inklusive Abschaltung, Veranstalterlogo, Hell- und Dunkelmodus, responsive Darstellung und Barrierefreiheit prüfen.
4. Eine Sicherung erstellen und auf einem leeren Testsystem wiederherstellen. Eine Testinstallation deinstallieren und das dokumentierte Datenverhalten kontrollieren. Ein reguläres Update innerhalb der neuen Komponentenidentität erproben.
5. Befunde, Änderungen, nicht ausführbare Tests und verbleibende Einschränkungen veröffentlichen. Die technische Umbenennung darf keine unbeabsichtigten fachlichen Regressionen verursachen.
