<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

final class ReleaseInfo
{
    public const VERSION = '1.0.0-beta18';
    public static function render(): string
    {
        return '<details class="tandem-section tandem-release"><summary>Version '.self::VERSION.' · Entwicklungsplan</summary>'
            .'<p>Geplante Schritte (Reihenfolge kann sich ändern):</p><ul>'
            .'<li>Beta 16 (enthalten): Turnierserien, Gesamtwertung, Teilnahmebonus und Streichresultate.</li>'
            .'<li>Beta 16.3 (enthalten): OpenSkill für Tandem und Glicko-2 für Chess960.</li>'
            .'<li>Beta 17/18 (enthalten) – DSB-/FIDE-Katalog, Chess960-Startwert, Turnierangaben und Branding.</li>'
            .'<li>RC1 – Neuinstallation, technische Umbenennung und Sicherheitsprüfung.</li>'
            .'</ul></details>';
    }
}
