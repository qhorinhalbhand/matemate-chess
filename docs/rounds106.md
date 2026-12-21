# Runden und Korrekturen · 1.0.7

[Änderungen vor Turnierbeginn und Rücknahme einer ungespielten ersten K.-o.-Runde](edit107.md)

## Am Turniertag

In der Turnierleitung im Frontend oder unter Turniere im Backend das Turnier öffnen. Ein neuer Eintrag in der Teilnehmerauswahl meldet eine Person für die nächste Auslosung an. Eine Pause wirkt ebenfalls erst bei künftigen Auslosungen. Bei festen Partnern pausiert das Team gemeinsam. Die bereits erfassten Partien bleiben bestehen.

1. Beim Auslosen optional **Nur auslosen, noch nicht veröffentlichen** markieren. Andernfalls gilt der Spielplan sofort als veröffentlicht. Bei einem vorab erzeugten Berger- oder Whist-Plan betrifft die Freigabe den ganzen Plan. Die Internetfreigabe des Turniers bleibt separat.
2. Unter **Rundenverwaltung** den Eintrag aufklappen. Einen Entwurf prüfen und veröffentlichen. Die öffentliche Paarungsliste und der Beamer berücksichtigen keine Entwürfe. Die interne Turnierleitung sieht sie.
3. **Runde starten** beim tatsächlichen Spielbeginn drücken. Ein erstes gültiges Ergebnis markiert eine veröffentlichte Runde ebenfalls als begonnen. Fehlende Ergebnisse allein erlauben keine Rücknahme. Bei vor dem Update laufenden Turnieren fehlt das Startsignal, deshalb behandelt die Software alte offene Runden vorsichtshalber als begonnen.
4. Sobald alle Ergebnisse vorliegen, ist die Runde beendet. Die Bestätigung schützt zusätzlich vor Bearbeitung. Für eine Korrektur einer bestätigten Runde **Zur Bearbeitung öffnen** wählen. Die Ergebnisse bleiben stehen. Solange alle Ergebnisse vorliegen, wird die Runde wieder als beendet geführt. Eine Bestätigung ist für das Weiterlosen nicht erforderlich.
5. Bei der letzten noch nicht begonnenen Runde vor der Rücknahme ausdrücklich bestätigen, dass keine Partie begonnen hat. Danach Teilnehmer korrigieren und die gewohnte Auslosung erneut starten. Bei festen Gesamtplänen ist nur die Rücknahme des gesamten noch unbespielten Plans möglich. Nach dem endgültigen Turnierabschluss sind Änderungen gesperrt.

## Wenn die falsche Person einen Sieg erhalten hat

Die tatsächliche Person anmelden. In der betroffenen Runde unter „Nicht angetreten“ die irrtümlich erfasste Person und unter „Tatsächlich gespielt“ die Ersatzperson wählen. Das Häkchen erst nach Abgleich mit dem Spielzettel setzen. Das Ergebnis bleibt an der Brettseite, bei Doppelpartien gilt die Änderung für beide Partien. Eine besetzte Person oder eine Person mit Freilos ist kein freier Ersatz. Die frühere Person für künftige Runden gegebenenfalls pausieren.

Danach die gewinnberechtigte Seite, die aktuelle Tabelle und die spätere Gegnerfolge prüfen. Ein früheres Ergebnis kann die heutigen Feinwertungen verändern. Bereits ausgeloste spätere Paarungen und deren damalige Punktestände bleiben unverändert. Die Modelle werden wie bisher erst mit dem Turnierabschluss aktualisiert.

Einzelne Punktgutschriften und Abzüge unter dem betroffenen Teilnehmer überprüfen. Die Buchung mit Betrag und Begründung aufklappen, die Löschung bestätigen und nur diese Buchung entfernen. Eine frühere Hilfsgutschrift zum Ausgleich eines falsch zugeordneten Siegs muss bewusst entfernt werden. Bei der Besetzungskorrektur wird sie niemals automatisch verrechnet.

## Grenzen und Regeln

- Bei Schweizer Einzelturnieren einschließlich Chess960 sind Ersatz und die bisherige Korrektur von Gegnern und Farben getrennte Aktionen. Bei einem Farbtausch das Ergebnis prüfen.
- In wechselnden Teams ist ein freier Ersatz auf die betreffende Runde beschränkt. In der Schweizer Wertung mit festen Teams können ganze Seiten getauscht oder durch ein spielfreies vollständiges Team ohne Freilos ersetzt werden. Einzelne Mitglieder eines festen Teams werden nicht rückwirkend für alle Runden ausgetauscht. Wenn die erste Runde noch nicht begonnen hat, stattdessen zurücksetzen und das Team berichtigen.
- Vorberechnete Gesamtpläne, K.-o.-Bäume und Qualifikationsabhängigkeiten sperren den freien Austausch. Für K.-o. bleiben die bereits geprüften Ergebnis- und Farbkorrekturen verfügbar, soweit Folgebegegnungen dies erlauben. Keine pauschale Löschung des Turnierbaums.
- Das strenge Profil unterstützt weiterhin nur das einfache Berger-Rundenturnier. Ein unveröffentlichter Plan kann neu erstellt werden. Veröffentlichte Pläne bleiben fest. Ergebniskorrekturen erfordern die vorgesehene Begründung. Manuelle Punktbuchungen sind dort gesperrt.
- [FIDE C.04.2, Abschnitt 4.4](https://handbook.fide.com/chapter/GeneralHandlingRulesForSwissTournaments202602) betrifft veröffentlichte Schweizer Paarungen. Die Ausnahmen für Wiederholungspaarungen, ausdrückliche Turnierbestimmungen, einvernehmliche Paarung zweier Teilnehmer ohne Gegner, minimale einvernehmliche Nachmeldungen und unvorhersehbare Änderungen an den Spitzenbrettern der Schlussrunde setzen die Entscheidung des Hauptschiedsrichters voraus. Da strenges Schweizer System deaktiviert bleibt, ist hierfür kein Freigabedialog aktiv. Vereinsmodus und Brettreihenfolge sind kein Nachweis einer zertifizierten FIDE-Paarung.

## English quick guide

Select **Draw privately without publishing** for a draft. Otherwise the draw is released immediately. Publish under **Round management** and press **Start round** when play begins. A first result also records a start. Only reset a draw when no play has started. A complete fixed schedule must be reset as a unit. Legacy open rounds are protected as started. Confirming a finished round locks edits until reopened. Finalized events stay locked.

Late entrants join the next draw by default. To repair an earlier game, register the substitute and select the absent and actual player in that round. Verify the board result before confirming. Later games remain in place. In fixed Swiss tandem use whole teams. Rotating teams allow replacements within a round. Manual adjustments stay independent. Expand one entry, verify its amount and reason and explicitly confirm deletion. Strict Berger schedules cannot be redrawn once published. Strict Dutch Swiss remains disabled.

See [board ordering](boards106.md), [seeding](seed106.md) and [live presentation](screen106.md).