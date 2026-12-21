# Rechte in MateMate Chess 1.1.0 RC1

Die verbindliche [TSV-Matrix](../com_matemate/admin/src/Shared/rights-1.1.tsv) enthält sämtliche 220 Aufgaben und 15 Vorlagen. Die Spaltennummer entspricht der Profilnummer in den Einstellungen. Geplante Funktionen sind in Rights::matrix markiert. H, K und O bleiben vollständig gesperrt. Der Test tests/rights110.php kontrolliert den Inhalt gegen die Prüfsumme des Anhangs und prüft alle Profile ohne Objekt sowie konkrete Zuweisungen mit Objekt.

## Migration und Prüfung

1. Vor dem ersten Update die Joomla-Dateien und die gesamte Datenbank extern sichern. Gruppen, Mitglieder, ACL und ausdrückliche Verweigerungen erfassen.
2. Ohne gespeicherte Zuordnung gelten weiter die bisherigen Joomla-Zugangsprüfungen. Neu hinzugekommene Sicherungs- und Transferrechte erhalten zunächst nur Komponentenadministratoren. Das Update legt keine Gruppen an und ändert keine Mitgliedschaften.
3. Unter Einstellungen das Konto über seine Joomla-ID prüfen. Die Anzeige trennt die Joomla-Aktionen von Matrixfreigaben. Die alte ACL entscheidet im bisherigen Modus auf Ebene der jeweiligen Aktion. Die Matrixspalte allein eignet sich in diesem Modus nicht als Zugriffsnachweis.
4. Rechte mit synthetischen Testkonten auf einer isolierten Installation prüfen. Erst dann als Komponentenadministrator die Gruppen in JSON eintragen und die Aktivierung für alle Konten bestätigen. Ein leeres Array sperrt die Profilfreigaben für alle außer Komponentenadministratoren. Bestehende Joomla-ACL und Mitgliedschaften bleiben bestehen. Die Zuordnung wird in den Komponentenparametern unter rights_bindings gespeichert. IDs gelten nur auf dieser Installation.
5. Nutzer und Turnier-ID erneut prüfen. Immer auch Fremdobjekt, direkte POST-Anfrage, öffentliche Ansicht, unveröffentlichtes Turnier, Beamer-JSON und parallele Eingaben mit getrennten Konten testen.

| Bisherige Joomla-Befugnis | Vor einer Zuordnung prüfen |
| --- | --- |
| core.admin auf com_matemate | Profil 01 ist dieser Berechtigung vorbehalten. Keine Zuweisung über JSON. |
| core.manage und Backend-Anmeldung | A04 und die Rechte für die jeweilige Ansicht. |
| core.create, core.edit, core.delete | B06–B12 und Aufgaben der jeweiligen Objektart. Keine automatische Ableitung des Spielerverwalters. |
| matemate.organize | Turnier- und Serienverwaltung gesondert beurteilen. Orte haben I01–I09. |
| matemate.run | Geschützte Turnierleitung mit A03 und Objektauftrag. |
| matemate.report, matemate.correct, matemate.pair | Direkte Ergebnismeldung, Korrektur und Paarung zusätzlich mit den jeweiligen E-Rechten prüfen. |

Beispiel mit fiktiven lokalen IDs

```json
[
  {"group":45,"role":7,"tournament":[12],"player":[56,57]},
  {"group":46,"role":11,"tournament":[13]},
  {"group":47,"role":8,"tournament":[12],"delegate":true},
  {"group":48,"role":5,"tournament":[14],"series":[8],"venue":[3]},
  {"group":49,"role":7,"tournament":[15],"omit":["E16"]}
]
```

Joomla-Gruppen einschließlich geerbter Mitgliedschaften prüfen. Die erste Zeile berechtigt zur Leitung von Turnier 12. Spieler 56 und 57 stehen für die Aufnahme in das Turnier zur Verfügung. Bei gleichzeitiger Mitgliedschaft in Gruppe 46 gilt die Leitung weiterhin nur für Turnier 12. Jeder Eintrag wird separat ausgewertet. Das Minus in der Matrix sowie omit erteilen für diese Zuweisung nichts. Eine weitere Zuweisung kann die Aufgabe erlauben. Die originären Joomla-Zugangskontrollen bleiben bestehen.

Bei Profil 05 kennzeichnen die expliziten Objektlisten den Jugendbereich. Die Teilnahme eines Jugendlichen ändert keine Berechtigung. Global geteilte Spieler können über diese Listen nicht bearbeitet werden. Bei Profil 08 gilt E14 ausschließlich mit delegate. Bei Profil 07 beinhaltet E15 mit E16 den endgültigen Abschluss. Fehlt E16, setzt der Abschlussversuch bei einem laufenden gewerteten Turnier nur die Freigabeanforderung. Eine berechtigte Person führt den endgültigen Abschluss erneut aus.

Ergebnishelfer benötigen für die reduzierte Verwaltung das Joomla-Recht matemate.run und eine Zuweisung zu einem veröffentlichten Turnier. Die Ansicht zeigt die laufende Runde, zulässige Kurzbezeichnungen und Meldestatus. Nach einer Meldung verschwindet das Eingabeformular. Ein zweiter Versuch mit demselben vorherigen Stand muss auch bei konkurrierender Eingabe scheitern.

## Grenzen dieser Umsetzung

Die Vorschau stellt gespeicherte und vorgeschlagene Matrixfreigaben für eine ausgewählte Benutzer-ID und Turnier-ID gegenüber. Joomla-Rechte und zusätzliche fachliche Sperren bleiben gesondert zu prüfen. Die Konfiguration verwendet JSON mit numerischen Gruppen- und Objekt-IDs. Bei Löschung oder Wiederherstellung von Objekten müssen Zuordnungen auf wiederverwendete IDs geprüft werden. Der Jugendbereich unterstützt explizite Objektlisten. Ein eigener vererbter Einstellungsbaum, die Vorbereitung von Jugendgruppen und eine bereichsbezogene Neuanlage sind noch offen. Einzelne allgemeine Turnierformulare zeigen auch Bedienelemente für serverseitig gesperrte Aktionen. Die reduzierte Helferansicht und die Matrix wurden mit Testdoubles geprüft. Zwei getrennte Joomla-Helfersitzungen und parallele InnoDB-Schreibvorgänge sind automatisiert geprüft. Eine vollständige praktische Rollenabnahme steht aus.
