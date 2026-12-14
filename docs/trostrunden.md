# Trostturniere im Einzel-K.-o.

Ohne Trostturnier endet die Teilnahme mit dem Ausscheiden oder dem letzten Platzierungsspiel. Sobald mindestens zwei Personen endgültig ausgeschieden sind, kann die Turnierleitung im Backend beim Hauptturnier ein separates Trostturnier anlegen. Dafür ist dieselbe Berechtigung wie beim Anlegen eines Turniers erforderlich. Pro Hauptturnier ist ein Trostturnier möglich.

* Beim Schweizer System mit festem Teilnehmerkreis und beim K.-o.-System stehen die bei der Anlage bereits ausgeschiedenen Personen zur Auswahl.
* Beim Schweizer System mit laufendem Einstieg ergänzt die Turnierleitung vor jeder weiteren Auslosung neu ausgeschiedene Personen über die Teilnehmerliste. Der Einstieg gilt ab der nächsten Runde. Ausgelassene Runden bringen keine Punkte. Falls keine wiederholungsfreie Paarung möglich ist, auf weitere Teilnehmer warten oder die Rundenzahl anpassen.

Entscheidend sind abgeschlossene Runden. Im Doppel-K.-o. zählt das endgültige Ausscheiden. Für Platzierungsspiele vorgesehene Gruppen bleiben bis zum Abschluss der letzten Hauptrunde reserviert. Ein Siegerwechsel ist gesperrt, wenn eine der betroffenen Personen im Trostturnier angemeldet ist.

Das Trostturnier startet unveröffentlicht und ohne interne Ratingauswertung. Die Turnierleitung wählt die Teilnehmer aus und konfiguriert bei Schweizer Turnieren die Feinwertung im Trostturnier selbst. Paarungen, Tabellen und Abschlüsse laufen unabhängig. Die Verknüpfung liegt im Feld `ko_rules` des Trostturniers. Das Hauptturnier bleibt unverändert und kann bei bestehender Verknüpfung nicht gelöscht werden.
