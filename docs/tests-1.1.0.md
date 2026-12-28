# Technische Abnahme 1.1.0

## Lokales Prüfprotokoll

Joomla 6.2.2, PHP 8.5.14, MySQL 8.4.10, Kompatibilitätsplugin für Joomla 6 deaktiviert. Getrennte Testinstallationen mit künstlichen Daten. Das geprüfte ZIP MateMate_Chess_1.1.0.zip umfasst 2 172 129 Bytes und 220 inventarisierte Dateien plus SHA256SUMS.json. SHA-256 `abfb2c4873ecbef95a0fc202ff7b3661e42157869cbff64b8494270508e672bb`.

| Prüfung | Beobachtung |
|---|---|
| Ausgangsstand RC8 | PHP-Skripte unter tests sowie admin-theme.py und manual-selection.py erfolgreich. |
| Neuinstallation des Stable-ZIP | Installation, Testturniere und Wertungen erfolgreich. Keine PHP-Warnungen oder fatalen Fehler in den geprüften Serverprotokollen. |
| Direktupdate | Veröffentlichtes 1.0.7 mit Spielern, Wertungen, Eröffnungen, abgeschlossenen und laufenden Wettbewerben. upgrade-browser.py prüfte die Sperre und die bewusste Freigabe. Datenvergleich vor und nach dem Update erfolgreich, einschließlich Verknüpfungen, Gruppenzuordnungen, ACL-Regeln und Testparameter. |
| Struktur | Normalisierte Schemata nach Update und frischer Installation identisch, SHA-256 beider Vergleiche `9446772f7d8431394e41be9e39abf5e7cae59eb1a41a695f4aa09e8d68c25db4`. Lokaler Vergleich nach platform-ci.php mit angepasstem Testsystemnamen. |
| Fachtests | PHP-Regressionen für Paarungen, Freilose, Ranglisten und Wertungen. Gezielte Tests zu Brettfolgen mit 8/6/4 Brettern, Ersatznummern, U20, Alters- und Sichtbarkeitsregeln. |
| Chromium | Öffentliche Turniere, Spieler und Ranglisten geprüft. Mannschaftsführer legte eine Mannschaft ohne Spieler und neun Begegnungen an, darunter vier Auswärtstermine. Spielorte und Dauer geprüft. Mannschaftsansichten bei 375, 768, 1366 und 1920 Pixeln, hell und dunkel. Lokal angepasster Testdatenbankname und Wartezeit in squads-browser.py. |
| Rechte und Sicherung | club118.php und squad-restore.php im isolierten Joomla erfolgreich. Zugriff auf private Vereinsdaten nach Rolle, Freigabe und Kaderzuordnung prüfen. Aufstellungen gehören nicht in öffentliche ICS-Ausgaben. |

## Freigabeverfahren

[Prüfläufe des PR #110](https://github.com/qhorinhalbhand/matemate-chess/pull/110/checks) sind für den letzten Commit maßgeblich. Nach dem [ersten grünen Lauf](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/52377947575) wurden Zeitüberschneidungen und englische Turnierbeschriftungen nachgearbeitet. Zwei Textprüfungen in rating-service.php erwarteten deutsche Ausgaben, während der Test bisher Sprachschlüssel unverändert zurückgab. Der Test lädt nun die betreffenden deutschen Texte. Die Erwartungen bleiben bestehen. Die Installations- und Updateprüfungen wurden mit dem oben genannten ZIP wiederholt.

Vor Veröffentlichung müssen die verpflichtenden Prüfungen erneut erfolgreich sein und die heruntergeladene Entwurfsdatei mit dem getesteten ZIP übereinstimmen. Zum Nachprüfen dienen die GitHub-Actions-Protokolle, das SHA-256-Release-Asset und das Dateiinventar im Paket.

## Grenzen

Keine Installation auf Vereinsservern, keine allgemeine Freigabe aller Kalenderprogramme, Drittanbieter-Templates, Archivtexte, Datenmengen oder Verbandsimporte. Kein Test sämtlicher Zwischenstände der RC-Reihe. Der produktive Updatepfad beginnt bei 1.0.7. Komponentensicherungen ersetzen kein vollständiges Joomla- und Datenbankbackup. Die [praktische Betreiberprüfung](abnahme-110.md) bleibt gesondert in [#94](https://github.com/qhorinhalbhand/matemate-chess/issues/94) offen.
