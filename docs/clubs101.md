# Vereinsimport ab 1.0.1

Im Joomla-Backend unter **Spieler → Externe Wertungskataloge → Vereinsimport** arbeiten. Zur [Katalogverwaltung](katalog.md) mit `core.manage`, `core.admin` und `core.edit` kommt für diese Maske `core.create` hinzu. Vor dem Anlegen die Freigabe zur Aufnahme in den lokalen Spielerbestand prüfen. Neue Spieler werden wie bei der Einzelübernahme aktiv mit der üblichen Profilsichtbarkeit angelegt.

1. DSB oder FIDE wählen und nach einem Teil des Vereinsnamens oder der ZPS suchen. Bei mehr als 100 Treffern die Suche eingrenzen. FIDE liefert nur Treffer, wenn das eingelesene XML ein Feld `club` enthält. Ein Verband oder Land genügt dafür nicht.
2. Den Verein anhand von Name und Kennung auswählen. Anzahl, Namen und Personenkennungen prüfen. Einzelne Personen anhaken oder mit JavaScript alle auswählen und gegebenenfalls einzelne abwählen.
3. Vorhandene Spieler werden standardmäßig übersprungen. Die Alternative aktualisiert den gewählten Verein, vorhandene Geburtsangaben aus dem Katalog, fehlende eindeutige ID-Verknüpfungen und positive Wertungen der jeweiligen Quelle. DSB aktualisiert DWZ, FIDE die drei externen Elo-Werte. Bei Neuanlage sind auch im DSB enthaltene Elo-Werte möglich.
4. Auswahl und Zuordnungen bestätigen und importieren. Der Bericht zählt neue, aktualisierte, übersprungene und ungeklärte Einträge. Unveränderte Profile zählen als übersprungen. Bei ungeklärten Einträgen die Kennungen und Namen vor einer individuellen Verknüpfung prüfen.

Eine ZPS mit Mitgliedsnummer allein genügt nicht als Personenkennung. Eine DSB-Person mit FIDE-ID kann beiden Quellen zugeordnet werden. Widersprüche, doppelt vergebene FIDE-IDs im DSB-Katalog und Namensgleichheit ohne eindeutige Zuordnung führen im Vereinsimport zur manuellen Prüfung. Ähnliche Schreibweisen sind kein Identitätsnachweis. Aus Namen allein entsteht keine Verknüpfung. Bei unterschiedlichen Schreibweisen ohne gemeinsame Kennung ist vor der Auswahl ein manueller Vergleich notwendig.

Die Migration erhält vorhandene Kataloge und Verknüpfungen. Die Suche nach bereits gespeicherten Vereinsnamen funktioniert sofort. Erst das erneute Einlesen der DSB-Datei ergänzt ZPS, weitere Mitgliedschaften und FIDE-Querverweise, die 1.0.0 nicht gespeichert hat. Ein DSB-Profil bleibt auch bei mehreren Mitgliedschaften eine Person. Die Einzelansicht und der allgemeine Sammelabgleich verwenden weiterhin die erste Mitgliedschaft.

Die Übernahme prüft den Stand der angezeigten Mitgliederliste und alle ausgewählten IDs erneut. Nach einem Katalogwechsel gegebenenfalls neu suchen. Datenbankfehler rollen die gesamte Auswahl zurück. Interne Wertungen, Spitznamen, Turnierdaten und Historien bestehender Spieler bleiben unverändert.

## Club import

In the administrator player list, open **External rating catalogues → Club import**. Select the local DSB or FIDE catalogue and search by club name or ZPS code. FIDE requires actual club data. Refresh older DSB catalogues to add club codes, secondary memberships and FIDE references. Check the names and IDs, select members, choose whether to skip existing profiles or update their external data, then confirm. The report counts new, updated, skipped and unresolved entries. Review uncertain matches individually. Names alone never establish an identity.
