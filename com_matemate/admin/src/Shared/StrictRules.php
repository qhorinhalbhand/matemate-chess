<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Closed list of profiles, independent of association reporting. */
final class StrictRules
{
    public const FORMATS=['single_rr'=>['classic','rapid','blitz']];
    public const DEFAULTS=['active'=>['points','sb'],'info'=>[]];
    public const CRITERIA=['points','sb','all_wins','played_wins','black_wins','direct'];

    public static function active(object $t): bool
    {
        return !empty($t->rule_profile);
    }

    private static function invalid(): never
    {
        throw new \InvalidArgumentException(class_exists(Text::class)?Text::_('COM_MATEMATE_STRICT_BAD'):'Invalid rule combination');
    }

    public static function clock(string $control): string
    {
        if (!preg_match('/^([1-9]\d{0,2})\s*\+\s*(0|[1-9]\d{0,2})$/D',trim($control),$parts)) self::invalid();
        $minutes=(int)$parts[1]+(int)$parts[2];
        return $minutes<=10?'blitz':($minutes<60?'rapid':'classic');
    }

    public static function profile(array $input): ?string
    {
        $mode=$input['rule_mode']??'club';
        if (($input['official']??'none')!=='none' || ($input['acceleration']??'none')!=='none') self::invalid();
        if ($mode==='club') return null;
        $type=$input['discipline']??'';
        if ($mode!=='strict' || !in_array($type,self::FORMATS[$input['format']??'']??[],true)
            || !in_array($input['rating_mode']??'auto',['auto','unrated'],true)
            || !empty($input['ko_rules']) || !in_array($input['rules_confirm']??0,[1,'1'],true)
            || self::clock($input['time_control']??'')!==$type) self::invalid();
        return json_encode(['id'=>'berger-1','laws'=>'2023-01-01','tieBreaks'=>'2026-03-01',
            'draw'=>'Berger','discipline'=>$type,'time'=>trim($input['time_control']),
            'official'=>'none','acceleration'=>'none','equal'=>'shared','confirmed'=>true],JSON_THROW_ON_ERROR);
    }

    public static function verify(object $t): void
    {
        if (!self::active($t)) return;
        $rules=json_decode($t->rule_profile,true,16,JSON_THROW_ON_ERROR);
        if (($rules['id']??'')!=='berger-1'||$rules['discipline']!==$t->discipline || $rules['time']!==$t->time_control
            || $t->format!=='single_rr' || $t->rating_mode!=='unrated' || !empty($t->ko_plan)) self::invalid();
        Ranking::config($t);
    }

    /** Games arrive in round order, including future pairings with no result yet. */
    public static function validateWithdrawals(array $games): void
    {
        $out=[];
        foreach ($games as $g) {
            if ($g->result===null) continue;
            foreach (['white','black'] as $side) {
                if (isset($out[$g->{$side.'_id'}]) && !in_array($g->result,[
                    'double_forfeit',$side==='white'?'black_forfeit':'white_forfeit'
                ],true)) self::invalid();
            }
            $log=json_decode($g->result_audit??'[]',true,32,JSON_THROW_ON_ERROR);
            foreach (end($log)['withdrawn']??[] as $id) $out[$id]=true;
        }
    }

    /** C.07 arts. 6 and 15.2. Predetermined pairings count forfeits for SB and DE.
     * Played-only counters remain those of the original games. */
    public static function standings(array $players,array $games,array $order): array
    {
        $withdrawn=$played=[];
        foreach ($games as $g) {
            if (in_array($g->result,['white','black','draw'],true)) {
                foreach ([$g->white_id,$g->black_id] as $id) $played[$id]=1+($played[$id]??0);
            }
            $log=json_decode($g->result_audit??'[]',true);
            foreach (end($log)['withdrawn']??[] as $id) $withdrawn[$id]=true;
        }
        $minimum=count($players)-1;
        foreach ($withdrawn as $id=>$_) if (2*($played[$id]??0)>=$minimum) unset($withdrawn[$id]);
        $players=array_filter($players,static fn($p)=>!isset($withdrawn[$p->player_id]));
        $games=array_filter($games,static fn($g)=>!isset($withdrawn[$g->white_id])&&!isset($withdrawn[$g->black_id]));
        $rows=SingleEngine::standings($players,$games,[]);
        $ids=[];
        foreach ($rows as $row) $ids[$row->player->player_id]=$row;
        foreach ($games as $g) {
            if ($g->result==='white_forfeit') $ids[$g->white_id]->sb+=$ids[$g->black_id]->points;
            if ($g->result==='black_forfeit') $ids[$g->black_id]->sb+=$ids[$g->white_id]->points;
        }
        return Ranking::sort($rows,$order,$games,1,true);
    }

    public static function revision(object $t): string
    {
        return hash('sha256',json_encode([$t->rule_profile??null,$t->ranking_config??null,$t->time_control,$t->rr_start_order??null]));
    }

    public static function fields(?object $t=null): string
    {
        $label=static fn($key)=>Text::_('COM_MATEMATE_STRICT_'.$key);
        $on=$t && self::active($t);
        $matrix=htmlspecialchars(json_encode(self::FORMATS),ENT_QUOTES,'UTF-8');
        return '<fieldset class="mb-3" data-rules="'.$matrix.'"><legend class="fs-6">'.$label('MODE').'</legend>'
            .'<select class="form-select" aria-label="'.$label('MODE').'" name="rule_mode"><option value="club">'.$label('CLUB').'</option>'
            .'<option value="strict"'.($on?' selected':'').'>'.$label('NAME').'</option></select>'
            .'<p class="small">'.$label('LIMITS').'</p><label data-rule-check><input type="checkbox" name="rules_confirm" value="1"> '.$label('CONFIRM').'</label></fieldset>';
    }
}
