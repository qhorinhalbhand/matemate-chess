<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

final class PlayerStatsRenderer
{
    public static function render(array $stats, bool $public): string
    {
        $tr=static fn($key)=>\Joomla\CMS\Language\Text::_('COM_MATEMATE_PROFILE_'.$key);
        $html='<section class="matemate-section"><h3>'.$tr('GAMES').'</h3><div class="matemate-table-wrap table-responsive"><table class="matemate-table table table-sm"><thead><tr>';
        foreach (['DISCIPLINE','EVENTS','PLAYED','WINS','DRAWS','LOSSES','SCORE'] as $key) $html.='<th scope="col">'.$tr($key).'</th>';
        $html.='</tr></thead><tbody>';
        foreach(['tandem'=>'Tandem','classic'=>$tr('STANDARD'),'opening'=>$tr('OPENING'),'rapid'=>'Rapid','blitz'=>'Blitz','960'=>'Chess960','armageddon'=>'Armageddon','unknown'=>'–'] as $key=>$label){
            if (!isset($stats[$key]) || (!$stats[$key]['played'] && in_array($key,['unknown','armageddon'],true))) continue;
            if ($key==='unknown') $label=\Joomla\CMS\Language\Text::_('COM_MATEMATE_DUEL_UNKNOWN');
            $row=$stats[$key];$score=$row['played']?number_format(100*($row['wins']+0.5*$row['draws'])/$row['played'],1,',','.').' %':'–';
            $html.='<tr><th scope="row">'.$label.'</th><td>'.$row['events'].'</td><td>'.$row['played'].'</td><td>'.$row['wins'].'</td><td>'.($key==='tandem'?'–':$row['draws']).'</td><td>'.$row['losses'].'</td><td>'.$score.'</td></tr>';
        }
        return $html.'</tbody></table></div><p class="matemate-footnote">'.$tr($public?'PUBLIC':'INTERNAL').' '.$tr('GAMES_HINT').'</p></section>';
    }
}
