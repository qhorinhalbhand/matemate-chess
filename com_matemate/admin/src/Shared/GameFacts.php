<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** RC3 did not record a separate discipline for every unrated playoff. */
final class GameFacts
{
    public static function history(array $games,int $pid): string
    {
        if (!$games) return '';
        $tr=static fn($k)=>\Joomla\CMS\Language\Text::_('COM_MATEMATE_DUEL_'.strtoupper($k));
        $html='<details><summary>'.$tr('discipline').'</summary><ul>';
        foreach ($games as $g) {
            $m=json_decode($g->ko_meta,true);
            $key=self::discipline($g);
            $clock=$key==='armageddon'?($m['white']??'?').'s / '.($m['black']??'?').'s':($m['time']??'');
            $actual=($g->rating_mode==='glicko2' && ($m['rating']??'none')==='960' && in_array($g->result,['white','black','draw'],true))?'Glicko-2':$tr('none');
            $winner=!$g->ko_winner?'':$tr((int)$g->ko_winner===$pid?'advanced':'lost');
            $parts=['R'.(int)$g->round_no,$key==='armageddon'?'Armageddon':$tr($key),$clock,
                (int)$g->white_id===$pid?$tr('white'):$tr('black'),SingleEngine::RESULTS[$g->result ?? '']??'–',$winner,$actual];
            $html.='<li>'.MateMateService::h(implode(' · ',array_filter($parts))).'</li>';
        }
        return $html.'</ul></details>';
    }

    public static function discipline(object $game): string
    {
        $m=json_decode($game->ko_meta??'{}',true);
        if (($m['mode']??'')==='armageddon') return 'armageddon';
        if (isset($m['discipline'])) return $m['discipline'];
        if (!empty($m['stage']) || ($m['place']??1)>1) {
            return match ($m['rating']??'none') {
                'dwz','classic'=>'classic','rapid','blitz','960'=>$m['rating'],default=>'unknown',
            };
        }
        return $game->discipline??'unknown';
    }
}
