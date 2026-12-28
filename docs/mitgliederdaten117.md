# Mitgliederkartei · Daten und Stichtage in 1.1.0-rc.7

## Vereinsaufnahme und Rückkehr

Unter **Spieler** das bisherige Profil weiterverwenden. Gastspieler benötigen weder eine Mitgliedsnummer noch eine DSB- oder FIDE-Kennung. Nach Aktivierung der Kartei in den Optionen die Mitgliedschaft als Zeitraum erfassen. Der Vereinsstatus am Stichtag folgt den Zeiträumen. „Gast“ und „Ohne Angabe“ sind für Personen ohne dokumentierte Zugehörigkeit gedacht.

1. Den ersten Eintritt mit Datum und Art erfassen. Ein unbekannter alter Eintritt kann offen bleiben.
2. Beim Wechsel der Mitgliedsart den bisherigen Abschnitt am Vortag beenden und einen neuen anschließen. Das ursprüngliche Eintrittsdatum gilt weiter.
3. Für einen vorgemerkten Austritt das künftige letzte Mitgliedsdatum eintragen. Bis einschließlich 31.12.2027 bleibt die Person Mitglied, ab 01.01.2028 gilt sie als ehemaliges Mitglied. Das Enddatum leeren, wenn der Austritt zurückgenommen wird.
4. Bei Rückkehr nach einer Lücke einen neuen Abschnitt desselben Profils hinzufügen. Die bisherigen Zeiträume bleiben erhalten. Überschneidungen sind unzulässig. Nur der erste Abschnitt darf ohne bekanntes Startdatum beginnen.

Die Berechnung verwendet Kalendertage in der Joomla-Zeitzone, ohne Jahreswechseljob. Ein Beispiel mit Wechsel und Wiedereintritt ist in [den Stichtagstests](../tests/members117.php) hinterlegt. Das Aktivitätskennzeichen für Vereinsveranstaltungen bleibt unabhängig. Der Austritt löscht keine Daten.

## Offizielle Spielberechtigung

Für die Spielgenehmigung eine eigene Folge von Zeiträumen pflegen. Bei einer Unterbrechung den aktiven Abschnitt schließen, den ruhenden Abschnitt ergänzen und für die erneute Erteilung einen neuen aktiven Zeitraum anlegen. Ein aktiver Zeitraum ohne nachgewiesenen Beginn erfordert eine Prüfung. Für den Meldestichtag und die konkrete Begegnung verwendet die Mannschaftsverwaltung die Daten des betreffenden Tages. Ein bekanntermaßen fehlendes, beantragtes, ruhendes oder abgelaufenes Spielrecht sperrt die reguläre Freigabe. Unbekannte Angaben folgen der bisherigen Ausnahmeregel mit eigener Berechtigung und Begründung. Ein freies internes Spiel bleibt möglich.

Die bereits abgelegten Meldungs- und Einsatznachweise werden nicht umgeschrieben. Geänderte Daten können bei einer erneuten Prüfung zu einem anderen Hinweis führen. Teilnahme an internen Turnieren setzt keine offizielle Spielgenehmigung voraus.

## Beiträge und Kontakt

Für einen neuen regulären Zeitraum gilt bei fehlender Beitragsvorgabe der volle Beitrag. Passive und Ehrenmitglieder erhalten bei der ersten Anlage standardmäßig Ermäßigung beziehungsweise dauerhaften Erlass und keine automatische Spielberechtigung. Bestehende individuelle Festlegungen bleiben erhalten. Bei einem befristeten Erlass beide Grenzen und den Beitragsstatus im Anschluss eintragen. Der Folgestatus gilt ab dem nächsten Kalendertag nach Ende der Befreiung.

Freiwilliger Zusatzbeitrag und regulärer Status sind getrennt. Betrag in Euro mit höchstens zwei Nachkommastellen eingeben, z. B. 12,34. Die Speicherung als normalisierte Dezimalzeichenfolge verwendet keine Gleitkommazahlen. Starttermin und Intervall angeben, Ende bei Bedarf ergänzen. Das erfasst keine Zahlungen oder Bankdaten.

Kontakt, Anschrift und Ansprechpartner werden unabhängig voneinander gepflegt. Daten eines Erziehungsberechtigten gehören in den eigenen Ansprechpartnerbereich. Nur benötigte Angaben speichern. Beim Export die freigegebenen Spalten und die Empfänger prüfen. Lokale Sicherungen können auch nach einer Löschung ältere Angaben enthalten. Bei Rücksicherungen zwischenzeitliche Löschungen und Rechte erneut prüfen.

## Migration, Integrität und Zugang

Die [additive Migration](../com_matemate/admin/sql/updates/mysql/1.1.0-rc.7.sql) legt dieselben beiden InnoDB-Tabellen wie die Neuinstallation an. Die Wiederholung prüft das Vorhandensein der Tabellen. Die Joomla-Komponenteninstallation kontrolliert das Schema zusätzlich beim erneuten Einrichten über einer bestehenden Datenbank.

- `#__matemate_members` verweist über den Primär- und Fremdschlüssel `id` auf genau eine Spieler-ID. Die optionale interne Nummer `member_no` hat einen eindeutigen Index. `revision` enthält eine zufällige Bearbeitungskennung. `sport` enthält als JSON die Grundangabe, Zeiträume und Spielberechtigungen. Die gesonderte JSON-Spalte `details` enthält Beiträge, Kontakt, Anschrift und Ansprechpartner. Die Mannschaftsprüfung lädt nur die sportliche Projektion.
- `#__matemate_member_log` protokolliert `subject_id`, UTC-Zeitpunkt, Akteur und Aktion mit den übermittelten Abschnittsnamen. Keine Kontaktwerte oder Geldbeträge im Protokoll. Der Index über Person und Protokollnummer unterstützt die Verlaufsanzeige. Ein Protokolleintrag darf nach dem Entfernen einer Kartei bestehen bleiben.
- Die Übernahme vorhandener Angaben erfolgt beim Lesen. `membership_status=member` ergibt einen regulären Zeitraum mit dem bekannten `joined_on` oder offenem Beginn. Ein belegtes `eligible_from` ergibt eine Spielgenehmigung ab diesem Datum. Für unvollständige Altangaben wird kein Austritt erfunden. Die Altspalten bleiben bei der Installation unverändert. Erst die erste ausdrückliche Bearbeitung erzeugt die neue Akte. Danach ist sie vorrangig, auch für sportliche Prüfungen bei deaktivierter Kartei.
- Eine gespeicherte Akte kann nicht über alte Spielerformulare überschrieben oder durch einfaches Löschen oder Zusammenführen als Dublette entfernt werden. Bei zwei Akten die Angaben einzeln prüfen und auf dem zu erhaltenden Profil abstimmen. Ist ein Entfernen zulässig, muss es gesondert bestätigt werden. Die Löschung entfernt die Kartei und setzt die drei alten Mitgliedschaftsfelder zurück, damit alte Spielgenehmigungen nicht erneut aktiv werden. Historische Turnier- und Einsatzdaten bleiben bestehen. Die weiteren Sperren für verwendete Spieler gelten unverändert.
- Vollständige lokale Sicherungen enthalten beide Tabellen. Allgemeine Spieler- und Sporttransferdateien enthalten keine dieser Akten. Alte Spielertransfers können frühere Vereinsangaben enthalten. Bei der Übernahme werden diese Angaben verworfen. Ein Verbandsimport erteilt keine Mitgliedschaft. Die externe Aktualisierung ändert keine privaten Akten.
- Die Versionsprüfung sperrt die Spielerzeile und prüft das bei der Anzeige ermittelte Bearbeitungsmerkmal. Sammelaktionen verwenden eine gemeinsame Transaktion. Bei einer zwischenzeitlichen Änderung erneut laden, prüfen und bestätigen.

[Rechteverwaltung](rechte110.md) · [Sicherung und Wiederherstellung](datenverwaltung-110.md)
