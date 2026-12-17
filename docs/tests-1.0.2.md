# MateMate Chess 1.0.2 · SQL-Kompatibilität

## Ursache und Reproduktion

[Issue #79](https://github.com/qhorinhalbhand/matemate-chess/issues/79) betrifft playerRatingStats(). Die Abfrage liest bei jedem Profil die bisherige Chess960-Höchstwertung. [MySQL](https://dev.mysql.com/doc/refman/8.0/en/keywords.html) reserviert SYSTEM seit 8.0.3. [SQLite](https://sqlite.org/lang_keywords.html) kennt es nicht als reserviertes Wort. Deshalb lief die bisherige Profilprüfung über das SQLite-Testdouble erfolgreich. Auch MariaDB 11.4 akzeptierte die Abfrage. Die frühere MySQL-Integration prüfte die Verbuchung und Modellhistorie, erreichte aber die Profilstatistik nicht.

Der [Regressionstest vor dem Fix](https://github.com/qhorinhalbhand/matemate-chess/actions/runs/50108605457) reproduzierte auf MySQL 8 genau Fehler 1064 bei system = 'glicko2'. Der Fix nutzt quoteName für den Bezeichner. Der Wert wird weiterhin separat mit quote maskiert. Im Installationsskript und den fünf SQL-Updates sowie den geprüften PHP-Abfragen und Aliasnamen ergab der Abgleich der Schema-Bezeichner mit den Wortlisten von MySQL und [MariaDB](https://mariadb.com/docs/server/reference/sql-structure/sql-language-structure/reserved-words) keinen weiteren erforderlichen Eingriff. Statische Prüfung kann dynamische SQL-Pfade nur begrenzt abdecken.

## Abnahme auf künstlichen Daten

- Joomla 6.2.2, PHP 8.3.20 und MariaDB 11.4.8 vor Ort. Beim manuellen Update per com_installer blieb die Sperre während des Turniers aktiv. Nach expliziter Testfreigabe aktualisiert, Einstellung des Updatekanals erhalten. CHECKSUM TABLE für alle 24 Komponententabellen vor und nach dem Update identisch.
- Chromium mit 1366 Pixeln im hellen und 390 Pixeln im dunklen Farbschema. Beide Historien, Ergebnisstatistiken, SVG und getrenntes Umschalten der Linien geprüft. Dashboard und Terminformular im Browser erneut geprüft.
- CI mit Joomla 6.2.2 auf MySQL und MariaDB. tests/integration/joomla-ratings.php ruft nach je einem gewerteten Turnier beider Disziplinen die Statistik für vier Spieler auf. tools/joomla-ci.sh ruft zusätzlich das öffentliche Profil per HTTP auf und prüft Modellbezeichnungen, beide Turniere und die SVG-Elemente. Die CI prüft die direkte Komponenten-URL ohne SEF-Umschreibung. Lokal wurde zusätzlich mit SEF-Weiterleitung geprüft.
- Die Prüfung des Feedmusters in tests/matemate.php umfasst Joomla 5, ältere 6.x, 6.2.2, mehrstellige 6.x-Versionen und 7. Frühere Veröffentlichungen behalten ihre Plattformangaben.
- Lokal alle 38 PHP-Testprogramme und acht Python-Testprogramme erfolgreich, einschließlich 512 OpenSkill-Vergleichen. XML und deutsche sowie englische Sprachschlüssel geprüft. Die CI ruft php -l für die Komponente und Tests auf.
- Keine Tests mit Vereinsdaten oder auf Live-Servern. Keine Aussage über alle künftigen Joomla-6-Versionen, Drittanbieter-Templates oder alle Serverkonfigurationen. Die offenen Praxisprüfungen von 1.0.1 bleiben separat bestehen.
