<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

final class ReleaseInfo
{
    public const VERSION = '1.0.0-beta16.3';
    public static function render(): string
    {
        return '<details class="tandem-section tandem-release"><summary>Version '.self::VERSION.' · Entwicklungsplan</summary>'
            .'<p>Geplante Schritte (Reihenfolge kann sich ändern):</p><ul>'
            .'<li>Beta 16 (enthalten): Turnierserien, Gesamtwertung, Teilnahmebonus und Streichresultate.</li>'
            .'<li>Beta 16.3 (enthalten): OpenSkill für Tandem und Glicko-2 für Chess960.</li>'
            .'<li>Beta 17: DSB-/FIDE-Wertungsdaten und Spielerzuordnung.</li>'
            .'<li>Beta 19 / RC: Bedienung, Integrationstests und Sicherheitsprüfung.</li>'
            .'</ul></details>';
    }
}
