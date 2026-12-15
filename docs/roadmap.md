# MateMate Chess – Entwicklungsplan

- **1.0.0-rc.1** · Neuinstallation, konsolidiertes Schema, Turnierzeiten, Kataloge und Updateverfahren. [Abnahme](tests-rc1.md).
- **1.0.0-rc.2** · [Elf Aufgaben und Abnahmekriterien](rc2-aufgaben.md). Befunde aus dem Vereinsbetrieb auswerten, beide Updatekanäle, Migration von RC1 und Wiederherstellung auf dem Testserver prüfen. Auf dem [Prüfbranch umgesetzt](tests-rc2.md). Veröffentlichung nach separater Freigabe. Bis zur stabilen Version keine Tests auf dem Produktivserver.
- **1.0.0-rc.3** · K.-o.-Formate und Qualifikation, Rangfolgen, Spielplaneditor. [Abnahme und offene Arbeiten](tests-rc3.md). RC2-Daten außer K.-o. übernehmen.
- **1.0.0-rc.4** · [Plan](plan-rc4.md) und [Abnahme](tests-rc4.md). Vereins-Swiss, Tandem, Ranglisten und Datenintegrität zuerst. Danach weitgehender Funktionsstopp. Dutch ist keine Voraussetzung für Stable.
- **Vor Stable** · Grenzen der Terminprüfung und der Turnierformate aus der RC3-Abnahme nachprüfen. Testserver mit Vereinsrollen und Sicherung durchspielen. Keine produktiven Testdaten verwenden.
- **Weitere RCs bei Bedarf** · Stabilität, Bedienung und Sicherheit nach erneutem Test.
- **1.0.0** · Freigabe erst nach erfolgreicher Abnahme. Bestehende RC-Daten erhalten.
- **1.0.x** · Kompatible Fehler- und Sicherheitskorrekturen mit versionierten Migrationen.
- **1.1.x bis 2.0** · Vorläufige Aufteilung nach Aufwand und Abhängigkeiten
  - 1.1 · Spieler- und Turnierdaten exportieren, sichern und wieder importieren. PDF-Ausgabe von Paarungen und Ranglisten.
  - 1.2 · Gruppenturniere einschließlich Mannschaftsblitz, Sperren durch die Turnierleitung, getrennte Dokumentation gespielter und administrativ gewerteter Ergebnisse.
  - 1.3 bis 1.x · Ligabetrieb mit Ranglisten und Kadern, Staffelleitung mit Sperr- und Entscheidungsrechten, Abschlusskommentare bei Turnieren und Ligen. Prognoseauswertung für wechselnde Partner prüfen.
  - 1.5.0 oder 2.0.0 · FIDE-Dutch. Offen sind WebAssembly aus möglichst unverändertem bbpPairings-C++ oder eine native PHP-Portierung. Ziele sind Shared Hosting, reproduzierbare Vergleiche mit dem Original und sichere serverseitige Prüfung.
  - Nach Stabilisierung · Aktuelles DSB-Wertungsportal, zufällige Chess960-Ausgangsstellungen und gegebenenfalls Voraussetzungen einer FIDE-Anerkennung prüfen.
  - Bis 2.0 · Anbindung an Chess-Results.com auf Schnittstellen, Rechte und Datenschutz prüfen. Migrationen und Kompatibilität vor größeren Änderungen spezifizieren.

Für alle Versionen bleiben Produktiv- und Testumgebung getrennt und Installationen manuell. Erster produktiver Einsatz beim PSV Duisburg nach Abnahme. Ziel für 1.0.0 ist die öffentliche Open-Source-Freigabe mit vollständiger Installationsanleitung und regulärem Updatepfad.

Frühere Beta-Spezifikationen, Testberichte und die [ursprünglichen RC-Anforderungen](rc1-anforderungen.md) sind historische Unterlagen. Für RC1 gelten [Betrieb](guide.md) und [Technik](technical.md).
