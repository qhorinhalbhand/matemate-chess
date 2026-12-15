# MateMate Chess 1.0.0 Stable · Prüfprotokoll

Stand 15. Dezember 2026. Grundlage ist v1.0.0-rc.4. Der ZIP-Vergleich ergab bei gleicher Dateiliste Änderungen an Manifest, release.json, ReleaseInfo, Sprachdateien und Prüfsummen. Kein geändertes SQL, keine neuen Turnier- oder Wertungsregeln.

SHA-256 von MateMate_Chess_1.0.0.zip

    9c9889257e0b91a452a09d34a9245b49df1802ec6d759280b1cdc29df872b815

## Lokaler Updateversuch

Joomla 5.4.7 und 6.2.2, PHP 8.3.20 und MariaDB 11.4.8 unter Windows. Beide getrennten RC4-Testinstallationen enthielten je 25 künstliche Turniere, davon 23 abgeschlossen, eines laufend und eines geplant. Der Upload über den Joomla-Installer wurde bei einem laufenden Turnier zunächst blockiert. Nach ausdrücklicher Freigabe wurde 1.0.0 installiert. Die Prüfsummen aller 22 MateMate-Tabellen je Installation blieben gleich. Kanal RC und deaktivierte automatische Suche wurden beibehalten.

Der erste Übersichtstest erwartete den Standardkanal einer Neuinstallation. Die Wiederholung mit MM_QA_CHANNEL=rc bestätigte auf beiden Systemen die beibehaltene Einstellung. Chromium prüfte auch die Versionsanzeige, Formularvorgaben, Filter, Layout und öffentliche Navigation. Für Neuinstallationen bleibt die Testerwartung Stable. Die acht Python-Skripte einschließlich Browser-, OpenSkill- und Feedtests bestanden lokal.

## Wiederholung und Grenzen

Nur mit künstlichen Daten in einer isolierten Testinstallation. Den Workflow und die Ergebnisse für beide Joomla-Versionen unter [GitHub Actions](https://github.com/qhorinhalbhand/matemate-chess/actions/workflows/ci.yml) prüfen. Die CI umfasst neue Installationen, alle PHP-Tests und die Joomla-Integration.

    python tools/build.py dist
    for test in tests/*.php; do php "$test" || exit 1; done
    for test in tests/*.py; do python "$test" || exit 1; done
    python tests/integration/upgrade-browser.py "$base" dist/MateMate_Chess_1.0.0.zip --synthetic-local-test
    MM_QA_CHANNEL=rc python tests/integration/overview-browser.py "$base"

Die Browserprüfungen benötigen eine lokale Testadresse und MM_QA_USER sowie MM_QA_PASSWORD. Die [RC4-Matrix](tests-rc4.md) dokumentiert den übernommenen Funktionsumfang. Kein neues externes Sicherheitsaudit, kein Mehrbenutzer-Lasttest und kein Test auf einem Vereinsserver. Die [Updatehinweise](updates.md) gelten auch für die erste stabile Veröffentlichung.
