# RC4 – Implementierungsplan

Basis ist main 6f7f94c mit RC3. Entwicklung auf release/1.0.0-rc.4. Vereinsmodus und gespeicherte RC3-K.-o.-Bäume bleiben die Referenz. Tests verwenden ausschließlich künstliche Daten.

1. RC3 separat exportieren und bestehende Tests ausführen. Die Updateprüfung vor jede Änderung legen. RC1/2 mit K.-o. und inkompatibles altes DYP ohne Löschung zurückweisen. Neuinstallation und direkte Updates auf Joomla 5.4.7 und 6.2.2 prüfen.
2. Regelwerke anhand des Handbuchs abgrenzen. Kein strenges Swiss, kein automatischer Ersatz, keine weiteren Engine-Arbeiten. Nur abgegrenzte, nachweisbar unterstützte Formate im strengen Profil freigeben. Alle anderen Kombinationen serverseitig ablehnen. Vereinsregeln als Standard beibehalten.
3. Partnerbildung, Paarungsverfahren, Freilose und Feinwertungen trennen. Historien kanonisch auswerten, feste Teams vor Änderungen schützen und Qualität an reproduzierbaren Feldern messen. Keine Neuberechnung historischer Ratings.
4. Rundenspezifische Duellregeln und Phasen erweitern. Spielpläne und Statistik aus tatsächlichen Begegnungen ableiten. Terminschlüssel, Konfliktprüfung und Kalenderausgabe prüfen.
5. Tests der Mathematik, Datenbankdienste und Benutzeroberflächen wiederholen. PHP, XML, Übersetzungen, Paketinhalt und Prüfsumme mit Git vergleichen. CI, Testbericht, Status je Anforderung und manuelle Abnahme dokumentieren. Kein Eingriff auf Vereinsservern, keine Stable-Veröffentlichung.

## Nachtrag vom 15. Dezember

Erhalten bleiben Vereins-Swiss, bisherige Historien, Berger-Profil, Rotationsmodul, Duell- und Terminänderungen sowie deren Tests. Stand vor Abnahme ist ein lokaler Paketbau. Vorrang haben jetzt sieben Runden Rapid 10+3 mit Punkten/BH/SB und sieben Runden Monster 5+0 mit wechselnden Feldgrößen, Ergebnisberichtigung, Wertungen und Abschluss. Danach folgen weitere Formate und die Prüfung von Installation, Aktualisierung, Sicherheitsgrenzen und Sicherung. Der [Abnahmebericht](tests-rc4.md) hält Ergebnisse und Restarbeiten fest. Nach RC4 weitgehender Funktionsstopp. Stable erst nach Praxistest und ausdrücklicher Freigabe.
