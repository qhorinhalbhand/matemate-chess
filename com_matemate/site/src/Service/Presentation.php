<?php
namespace MateMate\Component\MateMate\Site\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use MateMate\Component\MateMate\Administrator\Shared\BergerSchedule;
use MateMate\Component\MateMate\Administrator\Shared\DrawScores;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\PublicIdentity;
use MateMate\Component\MateMate\Administrator\Shared\RatingRenderer;
use MateMate\Component\MateMate\Administrator\Shared\SingleEngine;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;

/** Read-only projection. Only display strings cross the live endpoint. */
final class Presentation
{
    private const MODES = ['auto','pairs','standings','combined','final'];

    public static function allowed(object $user): bool
    {
        return !$user->guest && (Rules::canFrontendManage($user)
            || $user->authorise('core.admin','com_matemate')
            || ($user->authorise('core.manage','com_matemate') && $user->authorise('core.edit','com_matemate')));
    }

    private static function label(string $key): string
    {
        return Text::_('COM_MATEMATE_SCREEN_'.strtoupper($key));
    }

    private static function url(int $id, bool $live): string
    {
        return S::h(Route::_('index.php?option=com_matemate&view=manage&id='.$id.'&presentation=1'
            .($live?'&format=raw':'&tmpl=component'),false));
    }

    private static function assets(object $user, int $id): string
    {
        $wa=Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseScript('com_matemate.presentation','com_matemate/presentation.js',['version'=>'auto'],['defer'=>true]);
        $wa->registerAndUseStyle('com_matemate.presentation','com_matemate/presentation.css',['version'=>'auto']);
        return ' data-screen-key="matemate.screen.'.(int)$user->id.'.'.$id.'"';
    }

    public static function controls(object $user, int $id): string
    {
        if (!self::allowed($user) || $id<1 || !S::tournament($id)) return '';
        $html='<div class="mm-controls"'.self::assets($user,$id).'><a class="btn btn-primary" target="_blank" rel="noopener" href="'
            .self::url($id,false).'">'.self::label('open').'</a><details><summary>'.self::label('controls').'</summary>';
        $rounds=[0=>self::label('latest')];
        foreach (S::rounds($id) as $round) {
            $no=(int)$round->round_no;
            if (self::released($round)) $rounds[$no]=$no;
        }
        foreach (['mode'=>array_combine(self::MODES,array_map(self::label(...),self::MODES)), 'round'=>$rounds,
            'theme'=>['dark'=>self::label('dark'),'light'=>self::label('light')],
            'seconds'=>[10=>'10 s',5=>'5 s',20=>'20 s',30=>'30 s',0=>self::label('manual')]] as $key=>$values) {
            $html.='<label>'.self::label($key).' <select name="'.$key.'">';
            foreach ($values as $value=>$label) $html.='<option value="'.$value.'">'.$label.'</option>';
            $html.='</select></label>';
        }
        $html.='<label><input type="checkbox" name="ratings"> '.self::label('ratings').'</label>';
        foreach (['prev','next'] as $action) $html.='<button type="button" class="btn btn-secondary" data-step="'.($action==='prev'?-1:1).'">'.self::label($action).'</button>';
        return $html.'</details></div>';
    }

    public static function response(object $user,int $id,bool $live,?object $input): string
    {
        if (!self::allowed($user)) throw new \RuntimeException(self::label('denied'),403);
        $t=S::tournament($id);
        if (!$t) throw new \RuntimeException(self::label('missing'),404);
        if (!$live) {
            return '<section class="mm-screen"'.self::assets($user,$id).' data-url="'.self::url($id,true).'" data-stale="'
                .S::h(self::label('stale')).'" data-denied="'.S::h(self::label('denied')).'">'
                .'<header><strong></strong><span></span></header><div class="mm-columns"></div>'
                .'<footer><button type="button">'.self::label('fullscreen').'</button><span role="alert"></span>'
                .'<span>'.self::label('page').' <output></output></span></footer></section>';
        }
        $mode=$input->getCmd('mode','auto');
        if (!in_array($mode,self::MODES,true)) $mode='auto';
        $number=$mode==='auto'?0:$input->getInt('round',0);
        $ratings=$input->getInt('ratings')===1;
        $revision=self::revision($t,[$user->id,$mode,$number,$ratings]);
        if ($revision===$input->getCmd('revision','')) return '{}';
        $round=self::selectRound($t,S::rounds($id),$number);
        if ($mode==='auto') $mode=self::automatic($t,$round);
        if ($mode==='final' && $t->status!=='completed') $mode='standings';
        $panels=self::panels($t,$round,$mode,$ratings);
        $title=$t->title;
        $status=self::label(match ($t->status) {'completed'=>'completed','planned'=>'planned',default=>'running'});
        $meta=$status.' · '.self::label('round').' '.(int)($round->round_no??0).'/'.(int)$t->rounds.' · '.$t->time_control;
        $scene=$mode.'.'.($round->id??0);
        return json_encode(compact('revision','title','meta','scene','panels'),JSON_THROW_ON_ERROR|JSON_HEX_TAG);
    }

    // One scoped aggregate request on unchanged polls. Include same-second changes,
    // deletions, restored scores and current privacy choices, independent of timestamps.
    private static function revision(object $t,array $options): string
    {
        $parts=[];
        foreach ([
            'rounds'=>'x.id,round_no,phase,status,draw_scores',
            'single_games'=>'x.id,round_id,board_no,white_id,black_id,result,ko_winner',
            'matches'=>'x.id,round_id,match_no,team1_id,team2_id,winner_team_id,forfeit',
            'individual_byes'=>'x.id,round_id,player_id',
            'byes'=>'x.id,round_id,team_id',
            'teams'=>'x.id,player1_id,player2_id',
            'tournament_players'=>'x.id,x.player_id,x.tournament_active,x.point_adjustments,p.public_visibility,p.first_name'
        ] as $table=>$fields) {
            $join=$table==='tournament_players'?' LEFT JOIN #__matemate_players p ON p.id=x.player_id':'';
            $parts[]="(SELECT SUM(CRC32(JSON_ARRAY($fields))) FROM #__matemate_$table x$join WHERE x.tournament_id=".(int)$t->id.') AS mm_'.$table;
        }
        $state=S::db()->setQuery('SELECT '.implode(',',$parts))->loadRow();
        return hash('sha256',serialize([$t,$options,$state]));
    }

    private static function released(object $round): bool
    {
        return in_array($round->phase??'published',['published','running','ended','confirmed'],true);
    }

    public static function selectRound(object $t,array $rounds,int $number): ?object
    {
        $selected=$firstOpen=null;
        foreach ($rounds as $round) {
            if (!self::released($round)) continue;
            if ($number!==0) {
                if ((int)$round->round_no===$number) return $round;
                continue;
            }
            if (($round->phase??'')==='running') return $round;
            if (BergerSchedule::fixed($t) && self::automatic($t,$round)==='pairs') $firstOpen??=$round;
            $selected=$round;
        }
        return $firstOpen??$selected;
    }

    public static function automatic(object $t,?object $round): string
    {
        if ($t->status==='completed') return 'final';
        return !$round || $round->status==='completed' || in_array($round->phase??'',['ended','confirmed'],true)
            ?'standings':'pairs';
    }

    private static function panels(object $t,?object $round,string $mode,bool $ratings): array
    {
        $tid=(int)$t->id;
        $players=S::tournamentPlayers($tid,$t);
        $aliases=Rules::eventAliases($tid,$players);
        $names=[];
        foreach ($players as $p) {
            $pid=(int)$p->player_id;
            $private=PublicIdentity::restrictedLabel($p);
            $names[$pid]=$private??((int)$t->nickname_only===1?$aliases[$pid]:trim($p->snapshot_first.' '.$p->snapshot_last));
            if ($ratings && $private===null) $names[$pid].=' ['.RatingRenderer::seedValue($t,$p).']';
        }
        $name=static fn(int $pid): string=>$names[$pid]??'–';
        $team=static fn(array $members): string=>implode(' + ',array_map($name,array_column($members,'id')));
        $panels=[];
        $single=S::isSingle($t);
        if (in_array($mode,['pairs','combined'],true)) {
            $rows=$round?self::pairs($t,$round,$name,$team,$ratings):[];
            $panels[]=['title'=>self::label('pairs'),'head'=>[self::label('board'),self::label($single?'white':'team1'),
                self::label($single?'black':'team2'),self::label('score')],'rows'=>$rows,'empty'=>self::label('waiting')];
        }
        if ($mode!=='pairs') {
            $rows=[];
            foreach (S::visibleStandings($tid) as $row) {
                $rows[]=[(int)$row->rank,isset($row->player)?$name((int)$row->player->player_id):$team($row->players),$row->points];
            }
            $panels[]=['title'=>self::label($mode==='final'?'final':'standings'),
                'head'=>['#',self::label($single||S::isDyp($t)?'player':'team'),self::label('points')],'rows'=>$rows,'empty'=>self::label('waiting')];
        }
        if ($mode==='final') {
            $rows=[];
            foreach (json_decode((string)($t->prize_results??''),true)?:[] as $award) {
                $ids=$award['player_ids']??array_filter([$award['player_id']??null]);
                $rows[]=[$award['label'],implode(' + ',array_map($name,$ids))?:'–'];
            }
            if ($rows) $panels[]=['title'=>self::label('prizes'),'head'=>[self::label('prize'),self::label('winner')],'rows'=>$rows];
        }
        return $panels;
    }

    private static function pairs(object $t,object $round,callable $name,callable $team,bool $ratings): array
    {
        $rid=(int)$round->id;
        $tid=(int)$t->id;
        $scored=static fn(int $pid): string=>$name($pid).DrawScores::label($round,$pid);
        $rows=[];
        if (S::isSingle($t)) {
            foreach (S::singleGames($tid) as $g) {
                if ((int)$g->round_id!==$rid) continue;
                $rows[]=[(int)$g->board_no,$scored($g->white_id),$scored($g->black_id),SingleEngine::RESULTS[(string)$g->result]??'…'];
            }
        } else {
            $dyp=S::isDyp($t);
            $side=static fn(int $a,int $b,int $id): string=>$dyp?$scored($a).' + '.$scored($b)
                :$name($a).' + '.$name($b).DrawScores::label($round,$id);
            foreach (S::matches($tid,$rid) as $m) {
                $a=$side($m->t1p1,$m->t1p2,$m->team1_id);
                $b=$side($m->t2p1,$m->t2p2,$m->team2_id);
                $f=$ratings?json_decode((string)$m->forecast,true):null;
                if (isset($f['a_probability'],$f['b_probability'])) {
                    $a.=' · '.round(100*$f['a_probability']).'%';
                    $b.=' · '.round(100*$f['b_probability']).'%';
                }
                $first=(int)$m->winner_team_id===(int)$m->team1_id;
                $result=!$m->winner_team_id?'…':($m->forfeit?($first?'+:−':'−:+'):($first?'1:0':'0:1'));
                $rows[]=[(int)$m->match_no,$a,$b,$result];
            }
            foreach (S::byes($rid) as $bye) $rows[]=['–',$team(S::teamPlayers((int)$bye->team_id)),self::label('bye'),'–'];
        }
        foreach (S::individualByes($rid) as $bye) $rows[]=['–',$scored($bye->player_id),self::label('bye'),'–'];
        if ($rest=BergerSchedule::rest($t,(int)$round->round_no)) {
            $rows[]=['–',S::isSingle($t)?$name($rest):$team(S::teamPlayers($rest)),self::label('rest'),'–'];
        }
        return $rows;
    }
}
