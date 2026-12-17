<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Prospective, immutable snapshots. These are separate from the rating replay at finalization. */
final class MatchForecast
{
    /** Called under the same tournament lock and transaction as the draw. */
    public static function capture(int $tid,int $afterId): void
    {
        $db=S::db();
        $new=S::matches($tid,null,$afterId);
        if (!$new) return;
        $t=S::tournament($tid);
        $rated=$t->rating_mode==='openskill';
        $states=[];
        if ($rated) {
            foreach ($db->setQuery("SELECT * FROM #__matemate_rating_starts WHERE tournament_id=$tid")->loadObjectList() as $row) {
                $states[$row->player_id]=json_decode($row->before_state,true,32,JSON_THROW_ON_ERROR);
                $config??=json_decode($row->parameters,true,32,JSON_THROW_ON_ERROR);
            }
        } else {
            $ids=[];
            foreach ($new as $m) foreach ([$m->t1p1,$m->t1p2,$m->t2p1,$m->t2p2] as $pid) $ids[$pid]=(int)$pid;
            foreach (ModernRatings::states($ids) as $pid=>$models) $states[$pid]=$models['openskill'];
            $config=ModernRatings::config('openskill');
        }
        $plan=json_decode($t->ko_plan??'{}',true);
        $meta=['created_at'=>Factory::getDate()->toSql(),'rated'=>$rated,'discipline'=>$t->discipline,
            'format'=>$t->format,'pairing_version'=>ReleaseInfo::VERSION,'time_control'=>$t->time_control,
            'method'=>$plan['method']??$t->format,'double'=>$plan['double']??null,'reseed'=>$plan['reseed']??false,
            'source'=>$rated?'entry':'draw','model'=>'openskill','parameters'=>$config];
        foreach ($new as $m) {
            $a=[(int)$m->t1p1,(int)$m->t1p2];
            $b=[(int)$m->t2p1,(int)$m->t2p2];
            $before=array_intersect_key($states,array_flip([...$a,...$b]));
            if (count($before)!==4 || $m->winner_team_id || $m->forecast!==null) {
                throw new \RuntimeException(Text::_('COM_MATEMATE_FORECAST_INVALID'));
            }
            $p=OpenSkill::predict([$before[$a[0]],$before[$a[1]]],[$before[$b[0]],$before[$b[1]]],$config);
            $record=(object)['id'=>$m->id,'forecast'=>json_encode($meta+compact('a','b','before')
                +['a_probability'=>$p,'b_probability'=>1-$p,'round'=>(int)$m->round_no,'game'=>(int)$m->match_no],JSON_THROW_ON_ERROR)];
            $db->updateObject('#__matemate_matches',$record,'id');
        }
    }

    public static function render(object $m): string
    {
        if (empty($m->forecast)) return '';
        $f=json_decode($m->forecast,true);
        if (!isset($f['a_probability'],$f['b_probability'])) return '';
        $a=round(100*$f['a_probability'],1);
        return '<small class="d-block">'.S::h(Text::sprintf('COM_MATEMATE_FORECAST',$a,round(100-$a,1))).'</small>';
    }
}
