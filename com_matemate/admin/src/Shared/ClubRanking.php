<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

trait ClubRanking
{
    /** No group membership or ranked order is inferred from free-form team names. */
    private function setRanking(array &$e,array $old,array $in):void
    {
        $age=$this->number($in,'age',20);
        $category=$e['category'];
        if ($category) {
            $title=$this->db->setQuery("SELECT title FROM #__matemate_categories WHERE section='team' AND id=".(int)$category)->loadResult();
            if (preg_match('/^u(8|10|12|14|16|18|20)$/iD',(string)$title,$match)) {
                $this->check(!$age || (int)$match[1]===$age,'age');
                $age=(int)$match[1];
            }
        }
        $this->check($age?in_array($age,TeamOrder::AGES,true):!$e['youth'],'age');
        $e['age']=$age;
        $e['rankGroup']=$this->value($in,'rankGroup',64)?:($age?'U'.$age:'Open');
        if (preg_match('/^u(\d+)$/iD',$e['rankGroup'],$match)) $this->check((int)$match[1]===$age,'age');
        $e['rankIndex']=$this->number($in,'rankIndex',9999);
        $all=$this->rows['entry']??[];
        if (!$e['rankIndex']) {
            $e['rankIndex']=$old['rankIndex']??0;
            if (!$e['rankIndex']) {
                $e['rankIndex']=max([0,...array_column(TeamOrder::group($all,$e),'rankIndex')])+1;
            }
        }
        if ($old && isset($old['rankGroup']) && $old['rankGroup']!==$e['rankGroup']) {
            unset($all[$old['id']]);
            foreach (TeamOrder::group($all,$old) as $id=>$x)
                if ($id!==$old['id']) $this->check(TeamOrder::valid($all,$x),'ranking');
        }
        $this->check(TeamOrder::valid($all,$e),'ranking');
        if ($old) $this->guardBoards($e);
    }

    /** Do not silently drop a player or invalidate another team's saved order. */
    private function guardBoards(array $e):void
    {
        $all=$this->rows['entry'];
        $all[$e['id']]=$e;
        foreach ($this->rows['fixture']??[] as $m) {
            if (empty($m['boardIds']) || $m['date']<Membership::today() || $m['state']==='cancelled') continue;
            $x=$all[$m['entry']];
            if ($e['season']!==$x['season']) continue;
            $this->check(TeamOrder::lineup(TeamOrder::pool($all,$x),$m['boardIds'],$x['boards'])!==null,'ranking');
        }
    }

    private function boardPool(array $team):array
    {
        $allowed=array_filter($this->clubEntries(),fn($x)=>$this->can('O04',$x));
        return TeamOrder::pool($allowed,$team);
    }

    /** A conflict marker must never reveal an assignment in an inaccessible team. */
    private function boardConflicts(array $e,array $matches,array $pool):array
    {
        $allowed=[];
        foreach ($this->clubEntries() as $id=>$x) {
            if ($id!==$e['id'] && !$x['archived'] && $this->can('O04',$x) && $this->can('O10',$x)) $allowed[$id]=true;
        }
        $warnings=[];
        foreach ($this->rows['fixture']??[] as $other) {
            if (!isset($allowed[$other['entry']]) || empty($other['boardIds'])) continue;
            $players=array_intersect_key(array_fill_keys($other['boardIds'],true),$pool);
            if (!$players) continue;
            foreach ($matches as $id=>$m) {
                if (TeamOrder::overlaps($m,$other)) $warnings[$id]=($warnings[$id]??[])+$players;
            }
        }
        return $warnings;
    }

    private function saveBoards(array $e,array $in):int
    {
        $this->demand('O04',$e);
        $this->demand('O10',$e);
        $m=$this->get('fixture',$this->number($in,'fixture'));
        $this->check($m['entry']===$e['id'] && $m['state']!=='cancelled','denied');
        $pool=$this->boardPool($e);
        $this->check(!array_diff($m['boardIds']??[],array_keys($pool)),'denied');
        $this->check(is_array($in['boards']??[]),'lineup');
        $ids=TeamOrder::lineup($pool,$in['boards']??[],$e['boards']?:8);
        $this->check($ids!==null,'lineup');
        $view=$this->value($in,'lineupView')?:'none';
        $at=$this->value($in,'lineupAt');
        if (($m['lineupView']??'none')!=='none' || isset($in['lineupView']) || $at!=='') $this->demand('O34',$e);
        $this->check(in_array($view,['none','team','public','start','scheduled'],true));
        if ($view==='scheduled') {
            $this->check((bool)preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/D',$at),'date');
            $when=CalendarDates::local(substr($at,0,10),substr($at,11));
            $this->check($when->format('Y-m-d\TH:i')===$at,'date');
        }
        $this->check($view!=='start' || !empty($m['time']),'date');
        $m['boardIds']=$ids;
        $m['lineupView']=$view;
        $m['lineupAt']=$view==='scheduled'?$at:'';
        $this->save('fixture',$m,'lineup');
        return $e['id'];
    }
}
