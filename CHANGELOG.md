# Changelog

## 1.0.0-beta2 — 04.12.2026

- Ergebnisänderungen sind nur noch in der zuletzt erzeugten Runde möglich. Sobald eine spätere Runde existiert, bleiben frühere Ergebnisse gesperrt.
- MonsterDYP verhindert Wiederholungen derselben Vierergruppe als Gegner, auch bei anderer Partneraufteilung.
- Korrigiert den Joomla-Komponenten-Namespace im Service-Provider und entfernt den unnötigen Frontend-Service-Provider.
- Die Schweizer Freilosvergabe vermeidet eine zweite Freilosvergabe, solange noch ein Team ohne vorheriges Freilos verfügbar ist.
- Die Teilnehmerliste wird nach der Zufallsteam-Auslosung gesperrt, damit keine unzugeordneten Spieler hinzukommen.
- Ergänzte Regressionstests für diese Regeln, für die Freilosvergabe und für den Teilnehmerstatus.
- Joomla-Integration und Datenbankabläufe bleiben mangels vollständiger Joomla-6.2-Testinstallation noch unbestätigt.

## 1.0.0-beta1

- Erste Beta mit zentralem Spielerbestand, fünf Turniermodi, Ergebniserfassung, Tandem-ELO, Spielerhistorie und Archivansicht.
