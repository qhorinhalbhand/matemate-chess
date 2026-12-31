<?php
namespace MateMate\Component\MateMate\Site\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\Chess960;
use MateMate\Component\MateMate\Administrator\Shared\OpeningDisplay;
use MateMate\Component\MateMate\Administrator\Shared\OpeningPlan;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\ParticipantInfo;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Uri\Uri;
use MateMate\Component\MateMate\Administrator\Shared\Branding;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use MateMate\Component\MateMate\Administrator\Shared\BergerSchedule;
use MateMate\Component\MateMate\Administrator\Shared\DrawScores;
use MateMate\Component\MateMate\Administrator\Shared\DoubleElimination;
use MateMate\Component\MateMate\Administrator\Shared\Knockout;
use MateMate\Component\MateMate\Administrator\Shared\KnockoutDuel;
use MateMate\Component\MateMate\Administrator\Shared\Qualification;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\PublicIdentity;
use MateMate\Component\MateMate\Administrator\Shared\RatingRenderer;
use MateMate\Component\MateMate\Administrator\Shared\SingleEngine;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;

/** Read-only projection. Only display strings cross the live endpoint. */
final class Presentation
{
    private const MODES = ['auto','participants','pairs','standings','combined','position','pairs960','final','awards'];

    public static function allowed(object $user): bool
    {
        return !$user->guest && (Rights::central()?Rights::allows($user,'A03'):Rules::canFrontendManage($user)
            || $user->authorise('core.admin','com_matemate')
            || ($user->authorise('core.manage','com_matemate') && $user->authorise('core.edit','com_matemate')));
    }

    private static function canSelectImage(object $user): bool
    {
        return (!Rights::configured() || Rights::allows($user,'F08'))
            && ($user->authorise('core.manage','com_media') || $user->authorise('core.create','com_media'));
    }

    private static function label(string $key): string
    {
        if ($key==='bracket') return Text::_('COM_MATEMATE_KO_TREE');
        return Text::_('COM_MATEMATE_SCREEN_'.strtoupper($key));
    }

    private static function url(int $id, bool $live): string
    {
        return S::h(Route::_('index.php?option=com_matemate&view=manage&id='.$id.'&presentation=1'
            .($live?'&format=raw':'&tmpl=component'),false));
    }

    private static function assets(object $user, int $id, bool $board=false): string
    {
        if ($board) Chess960::assets();
        $wa=Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseScript('com_matemate.presentation','com_matemate/presentation.js',['version'=>'auto'],['defer'=>true],$board?['com_matemate.diagram']:[]);
        $wa->registerAndUseStyle('com_matemate.presentation','com_matemate/presentation.css',['version'=>'auto']);
        return ' data-screen-key="matemate.screen.'.(int)$user->id.'.'.$id.'"';
    }

    private static function layout(): string
    {
        $html='<fieldset class="mm-layout"><legend>'.self::label('layout').'</legend>';
        foreach (['layout'=>['auto','manual','fit'],'density'=>['normal','compact','spacious'],'scale'=>[]] as $key=>$values) {
            $html.='<div><label>'.self::label($key).' ';
            if ($values) {
                $html.='<select name="'.$key.'">';
                foreach ($values as $value) $html.='<option value="'.$value.'">'.self::label($value).'</option>';
                $html.='</select>';
            } else {
                $html.='<input name="scale" type="range" min="70" max="150" step="5" value="100"> <span data-scale>100%</span>';
            }
            $html.='</label> <button type="button" data-default="'.$key.'" aria-label="'.self::label($key).' '.self::label('restore').'">↺</button></div>';
        }
        return $html.'<button type="button" data-default="all">'.self::label('defaults').'</button></fieldset>';
    }

    public static function controls(object $user, int $id): string
    {
        if (!self::allowed($user) || (Rights::configured() && !Rights::allows($user,'F01',['tournament'=>$id])) || $id<1 || !($t=S::tournament($id))) return '';
        $html='<div class="mm-controls"'.self::assets($user,$id).'><a class="btn btn-primary" target="_blank" rel="noopener" href="'
            .self::url($id,false).'">'.self::label('open').'</a><details><summary>'.self::label('controls').'</summary>';
        $rounds=[0=>self::label('latest')];
        $plan=self::publishedPlan($t);
        foreach (S::rounds($id) as $round) {
            $no=(int)$round->round_no;
            if (!ParticipantInfo::released($round)) continue;
            $rounds[$no]=$no;
            if ($r=$plan['map'][$round->id]??null) {
                $label=$r['stage']==='final'?self::finalLabel($plan,$r['group']):$plan['labels'][$r['group']];
                if ($r['stage']==='tie') $label.=' · '.Text::_('COM_MATEMATE_DUEL_STAGE');
                $rounds[$no]=S::h($label.' · '.$r['local']);
            }
        }
        $design=!Rights::configured() || Rights::allows($user,'F03',['tournament'=>$id]);
        $chess=in_array($t->discipline??'',['960','opening'],true) && (!Rights::configured() || Rights::allows($user,'F06',['tournament'=>$id]));
        $modes=$chess?self::MODES:array_diff(self::MODES,['position','pairs960']);
        if (self::hasBracket($t)) $modes[]='bracket';
        if (self::compact($t)) $modes[]='compact';
        if (Rights::configured() && !Rights::allows($user,'F02',['tournament'=>$id])) $modes=['auto'];
        if (!self::awards($t) || (Rights::configured() && !Rights::allows($user,'F05',['tournament'=>$id]))) $modes=array_values(array_diff($modes,['awards']));
        foreach (['mode'=>array_combine($modes,array_map(self::label(...),$modes)), 'round'=>$rounds,
            'theme'=>['dark'=>self::label('dark'),'light'=>self::label('light')],
            'seconds'=>[10=>'10 s',5=>'5 s',20=>'20 s',30=>'30 s',0=>self::label('manual')]] as $key=>$values) {
            if (!$design && in_array($key,['seconds','theme'],true)) continue;
            $html.='<label>'.self::label($key).' <select name="'.$key.'">';
            foreach ($values as $value=>$label) $html.='<option value="'.$value.'">'.$label.'</option>';
            $html.='</select></label>';
        }
        if (!Rights::configured() || Rights::allows($user,'F04',['tournament'=>$id])) $html.='<label><input type="checkbox" name="ratings"> '.self::label('ratings').'</label>';
        foreach (['prev','next'] as $action) $html.='<button type="button" class="btn btn-secondary" data-step="'.($action==='prev'?-1:1).'">'.self::label($action).'</button>';
        if (!$design) return $html.'</details></div>';
        if ($chess) {
            $html.='<fieldset><legend>'.self::label('position').'</legend>';
            foreach (['boardNumber','axes','pinBoard'] as $name) {
                $html.='<label><input type="checkbox" checked name="'.$name.'"> '.self::label($name).'</label>';
            }
            $html.='<label>'.self::label('boardSize').' <select name="boardSize">';
            foreach ([100,85,70] as $size) $html.='<option value="'.$size.'">'.$size.'%</option>';
            $html.='</select></label></fieldset>';
        }
        $html.=self::layout().'<fieldset><legend>'.self::label('design').'</legend>';
        foreach (['ink','back','stripe','heading','accent'] as $field) {
            $html.='<label>'.self::label($field).' <select name="'.$field.'" data-color>';
            foreach (['turquoise','blue','green','gold','purple'] as $index=>$color) {
                if (!$index && !in_array($field,['heading','accent'],true)) $color='default';
                $html.='<option value="'.$index.'">'.self::label($color).'</option>';
            }
            $html.='</select></label>';
        }
        $html.='<button type="button" class="btn btn-secondary" data-reset>'.self::label('reset').'</button>'
            .'<div class="mm-preview"><strong>'.self::label('standings').'</strong><div>'.self::label('player').'</div>'
            .'<div>1 · Alex</div><div>2 · Sam</div></div>';
        foreach (['brand','logo'] as $field) {
            $html.='<label><input type="checkbox" checked name="'.$field.'"> '.self::label($field).'</label>';
        }
        if (self::canSelectImage($user)) {
            $form=new Form('com_matemate.screen');
            $form->setDatabase(S::db());
            $form->load('<form><field name="screenImage" type="media" types="images" asset_id="com_matemate" preview="false" label="COM_MATEMATE_SCREEN_OVERRIDE" /></form>');
            $html.=$form->getLabel('screenImage').$form->getInput('screenImage');
        }
        return $html.'</fieldset></details></div>';
    }

    public static function response(object $user,int $id,bool $live,?object $input): string
    {
        if (!self::allowed($user) || (Rights::configured() && !Rights::allows($user,'F01',['tournament'=>$id]))) throw new \RuntimeException(self::label('denied'),403);
        $t=S::tournament($id);
        if (!$t) throw new \RuntimeException(self::label('missing'),404);
        $can960=in_array($t->discipline??'',['960','opening'],true) && (!Rights::configured() || Rights::allows($user,'F06',['tournament'=>$id]));
        $design=!Rights::configured() || Rights::allows($user,'F03',['tournament'=>$id]);
        $prizes=!Rights::configured() || Rights::allows($user,'F05',['tournament'=>$id]);
        if (!$live) {
            return '<section class="mm-screen"'.self::assets($user,$id,$can960).' data-url="'.self::url($id,true).'" data-stale="'
                .S::h(self::label('stale')).'" data-denied="'.S::h(self::label('denied')).'">'
                .'<header><img hidden data-brand src="'.S::h(Uri::root(true).'/media/com_matemate/images/branding/matemate-chess-icon-128.png').'" alt="MateMate Chess">'
                .'<strong></strong><span></span><img hidden data-logo alt="'.S::h(self::label('logo')).'"></header><div class="mm-columns"></div>'
                .'<footer><button type="button">'.self::label('fullscreen').'</button><span role="alert"></span>'
                 .($design?'<details><summary>'.self::label('layout').'</summary>'.self::layout().'</details>':'')
                .'<span>'.self::label('page').' <output></output></span></footer></section>';
        }
        $mode=$input->getCmd('mode','auto');
        if ((!in_array($mode,self::MODES,true) && !($mode==='bracket' && self::hasBracket($t)) && !($mode==='compact' && self::compact($t)))
            || (Rights::configured() && !Rights::allows($user,'F02',['tournament'=>$id]))) $mode='auto';
        if (!$can960 && in_array($mode,['position','pairs960'],true)) $mode='pairs';
        $number=$mode==='auto'?0:$input->getInt('round',0);
        $ratings=$input->getInt('ratings',0)===1 && (!Rights::configured() || Rights::allows($user,'F04',['tournament'=>$id]));
        $image=self::canSelectImage($user)?$input->getString('screenImage',''):'';
        if ($image==='') $image=(string)ComponentHelper::getParams('com_matemate')->get('screen_logo','');
        $revision=self::revision($t,[$can960,$prizes,$design,$user->id,$mode,$number,$ratings,$image]);
        if ($revision===$input->getCmd('revision','')) return '{}';
        $rounds=S::rounds($id);
        $round=self::selectRound($t,$rounds,$number);
        $rotate=$mode==='auto' && self::publishedPlan($t);
        if ($mode==='auto') $mode=self::automatic($t,$round);
        $logo=$image!=='' && strlen($image)<=1024?Branding::localLogo($image):'';
        if ($mode==='awards' && (!self::awards($t) || (Rights::configured() && !Rights::allows($user,'F05',['tournament'=>$id])))) $mode='final';
        if ($mode==='final' && $t->status!=='completed') $mode='standings';
        $board=null;
        if ($can960 && in_array($mode,['pairs','combined','pairs960','position'],true)) {
            if ($round && $t->discipline==='opening') {
                $board=OpeningDisplay::data(OpeningPlan::snapshot($t,$round));
            } elseif ($round && ($n=Chess960::published($t,(int)$round->round_no))!==null) {
                $board=['number'=>$n,'position'=>Chess960::board($n)];
            }
            $board??=['pending'=>$round?sprintf(self::label('pending960'),(int)$round->round_no):self::label('waiting')];
        }
        $panels=$mode==='position'?[]:self::panels($t,$round,$mode==='pairs960'?'pairs':$mode,$ratings,$prizes,$rounds,$rotate);
        $title=$t->title;
        $status=self::label(match ($t->status) {'completed'=>'completed','planned'=>'planned',default=>'running'});
        $meta=$status.(self::publishedPlan($t)?'':' · '.self::label('round').' '.(int)($round->round_no??0).'/'.(int)$t->rounds).' · '.$t->time_control;
        $scene=$mode.'.'.($round->id??0);
        return json_encode(compact('revision','title','meta','scene','panels','logo','board','design'),JSON_THROW_ON_ERROR|JSON_HEX_TAG);
    }

    // One scoped aggregate request on unchanged polls. Include same-second changes,
    // deletions, restored scores and current privacy choices, independent of timestamps.
    private static function revision(object $t,array $options): string
    {
        $parts=[];
        foreach ([
            'rounds'=>'x.id,round_no,phase,status,draw_scores,opening_text',
            'single_games'=>'x.id,round_id,board_no,white_id,black_id,result,ko_winner,ko_meta',
            'matches'=>'x.id,round_id,match_no,team1_id,team2_id,winner_team_id,forfeit',
            'individual_byes'=>'x.id,round_id,player_id',
            'byes'=>'x.id,round_id,team_id',
            'teams'=>'x.id,player1_id,player2_id',
            'tournament_players'=>'x.id,x.player_id,x.tournament_active,x.point_adjustments,x.seed_rating,x.seed_source,x.entry_dwz,x.entry_elo,x.entry_classic_elo,x.entry_rapid_elo,x.entry_blitz_elo,x.entry_chess960_elo,p.public_visibility,p.first_name'
        ] as $table=>$fields) {
            $join=$table==='tournament_players'?' LEFT JOIN #__matemate_players p ON p.id=x.player_id':'';
            $parts[]="(SELECT SUM(CRC32(JSON_ARRAY($fields))) FROM #__matemate_$table x$join WHERE x.tournament_id=".(int)$t->id.') AS mm_'.$table;
        }
        $state=S::db()->setQuery('SELECT '.implode(',',$parts))->loadRow();
        return hash('sha256',serialize([$t,$options,$state]));
    }

    public static function selectRound(object $t,array $rounds,int $number): ?object
    {
        if (!$number && self::publishedPlan($t)) {
            foreach ($rounds as $r) {
                if (ParticipantInfo::released($r) && ParticipantInfo::automatic($t,$r)==='pairs') return $r;
            }
        }
        return ParticipantInfo::selectRound($t,$rounds,$number);
    }

    public static function automatic(object $t,?object $round): string
    {
        $mode=ParticipantInfo::automatic($t,$round);
        return self::publishedPlan($t) && $mode==='pairs'?'combined':$mode;
    }

    private static function publishedPlan(object $t): array
    {
        $plan=json_decode($t->phase_plan??'{}',true);
        return empty($plan['started'])?[]:$plan;
    }

    private static function compact(object $t): bool
    {
        $plan=json_decode($t->ko_plan??'{}',true);
        return !empty($plan['seeds']) && empty($plan['double']) && empty($plan['reseed'])
            && empty($plan['offset']) && S::isSingle($t);
    }

    private static function hasBracket(object $t): bool
    {
        return !empty($t->ko_plan) || (self::publishedPlan($t)['mode']??'')==='ko';
    }

    // Never re-run allocation here. The archived awards already resolve ties and eligibility.
    private static function awards(object $t): array
    {
        if ($t->status!=='completed') return [];
        return json_decode((string)($t->prize_results??''),true)?:[];
    }

    private static function panels(object $t,?object $round,string $mode,bool $ratings,bool $prizes,array $rounds,bool $rotate): array
    {
        $tid=(int)$t->id;
        $players=S::tournamentPlayers($tid,$t);
        $aliases=Rules::eventAliases($tid,$players);
        $names=$values=[];
        foreach ($players as $p) {
            $pid=(int)$p->player_id;
            $private=PublicIdentity::restrictedLabel($p);
            $names[$pid]=$private??((int)$t->nickname_only===1?$aliases[$pid]:trim($p->snapshot_first.' '.$p->snapshot_last));
            if ($ratings) $values[$pid]=$private===null?RatingRenderer::seedValue($t,$p,false):'–';
        }
        if (($t->format??'')==='team_boards') {
            $state=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
            $panels=\MateMate\Component\MateMate\Administrator\Shared\TeamState::panels($state,static fn($pid)=>$names[$pid]??'–');
            if (in_array($mode,['standings','final'],true)) return array_values(array_filter($panels,static fn($p)=>!empty($p['table'])));
            if ($mode==='pairs' && $state['rounds']) return array_values(array_filter($panels,static fn($p)=>empty($p['table'])));
            return $panels;
        }
        if ($mode==='participants') {
            $head=[self::label('number'),self::label('player')];
            if ($ratings) $head[]=RatingRenderer::seedLabel($t);
            $rows=[];
            foreach ($names as $pid=>$label) {
                $row=[count($rows)+1,$label];
                if ($ratings) $row[]=$values[$pid];
                $rows[]=$row;
            }
            return [['title'=>self::label('participants'),'summary'=>ParticipantInfo::summary($t,$players,$round),'head'=>$head,'rows'=>$rows,'empty'=>self::label('waiting')]];
        }
        $individual=S::isSingle($t)||S::isDyp($t);
        $plain=$names;
        foreach ($values as $pid=>$value) if ($value!=='–') $names[$pid].=' ['.$value.']';
        $name=static fn(int $pid): string=>$names[$pid]??'–';
        $team=static fn(array $members): string=>implode(' + ',array_map($name,array_column($members,'id')));
        $panels=[];
        $single=S::isSingle($t);
        $phase=self::publishedPlan($t) && !in_array($mode,['final','awards'],true)?S::phaseState($t):null;
        if ($mode==='compact') {
            $plan=json_decode($t->ko_plan,true);
            $visible=array_column(array_filter($rounds,ParticipantInfo::released(...)),'round_no','id');
            $published=array_filter(S::singleGames((int)$t->id),static fn($g)=>isset($visible[$g->round_id]));
            $n=$visible?(int)max($visible):0;
            $finished=$t->status==='completed';
            $rows=\MateMate\Component\MateMate\Administrator\Shared\CompactBracket::rows(
                $plan,$published,$n,$t->format==='single_ko_double'?2:1,$finished,$name,self::label('winner_of'),self::label('bye'));
            if ($rows) {
                $count=count($plan['seeds']);
                $total=(int)ceil(log($count,2));
                $left=$finished?$total:min($n,max(1,$total-1));
                $right=$left===$total?self::label('final'):Knockout::roundName($left+1,$total,$count);
                return [['title'=>Knockout::roundName($left,$total,$count),'nextTitle'=>$right,'branches'=>$rows,'rows'=>[],'head'=>[]]];
            }
            $mode='bracket';
        }
        if ($mode==='bracket' || (($phase || !empty($t->ko_plan)) && in_array($mode,['pairs','combined'],true))) {
            $panels=self::roundPanels($t,$rounds,$mode==='bracket'?null:$round,$phase,$name,$team,$ratings,$rotate);
            if ($mode==='bracket' || $mode==='pairs') return $panels;
        } elseif (in_array($mode,['pairs','combined'],true)) {
            $rows=$round?self::pairs($t,$round,$name,$team,$ratings):[];
            $panels[]=['title'=>self::label('pairs'),'head'=>[self::label('board'),self::label($single?'white':'team1'),
                self::label($single?'black':'team2'),self::label('score')],'rows'=>$rows,'empty'=>self::label('waiting')];
        }
        if ($mode==='pairs') return $panels;
        if ($phase) {
            $qualified=array_fill_keys($phase['transition']['qualified']??[],true);
            $pending=[];
            foreach ($phase['transition']['ties']??[] as $tie) foreach ($tie['ids'] as $pid) $pending[$pid]=true;
            foreach (['final','pool'] as $stage) foreach ($phase[$stage] as $i=>$group) {
                $pool=$stage==='pool';
                $title=$pool?$phase['plan']['labels'][$i]:self::finalLabel($phase['plan'],$i);
                if ($pool) $title.=' · '.Text::_('COM_MATEMATE_KO_CUT').' '.(int)$phase['plan']['quota'][$i];
                $rows=[];
                foreach ($group['rows'] as $row) {
                    $pid=(int)$row->player->player_id;
                    $mark=!$pool?'':(isset($qualified[$pid])?'✓ ':(isset($pending[$pid])?'? ':''));
                    $rows[]=[(int)$row->rank,$mark.$name($pid),$row->points];
                }
                $panels[]=['title'=>$title,'ranking'=>true,'head'=>['#',self::label('player'),self::label('points')],
                    'rows'=>$rows,'empty'=>self::label('waiting')];
            }
            if ($panels) return $panels;
        }
        $rows=$scores=[];
        foreach (S::visibleStandings($tid) as $row) {
            $ids=isset($row->player)?[$row->player->player_id]:array_column($row->players,'id');
            foreach ($ids as $pid) $scores[$pid]=[(int)$row->rank,$row->points];
            if ($ratings && isset($row->player)) {
                $pid=(int)$row->player->player_id;
                $rows[]=[(int)$row->rank,$plain[$pid]??'–',$values[$pid]??'–',$row->points];
                continue;
            }
            $rows[]=[(int)$row->rank,isset($row->player)?$name((int)$row->player->player_id):$team($row->players),$row->points];
        }
        if ($prizes && in_array($mode,['final','awards'],true)) {
            $winners=[];
            foreach (self::awards($t) as $award) {
                foreach ($award['player_ids']??[$award['player_id']??0] as $pid) {
                    $winners[]=[$award['label'],$name((int)$pid),...($scores[$pid]??['–','–'])];
                }
            }
            if ($winners) $panels[]=['title'=>self::label('awards'),'awards'=>true,
                'head'=>[self::label('prize'),self::label('winner'),'#',self::label('points')],'rows'=>$winners];
        }
        if ($mode!=='awards') {
            $panels[]=['title'=>self::label($mode==='final'?'final':'standings'),
                'ranking'=>true,'head'=>['#',self::label($individual?'player':'team'),...($individual&&$ratings?[RatingRenderer::seedLabel($t)]:[]),self::label('points')],'rows'=>$rows,'empty'=>self::label('waiting')];
        }
        return $panels;
    }

    private static function finalLabel(array $plan,int $i): string
    {
        return match ($plan['mode']) {
            'ko'=>self::label('bracket'),
            'placement'=>Text::_('COM_MATEMATE_KO_PLACE').' '.($i+1),
            'split'=>$i?Text::_('COM_MATEMATE_KO_PLACE'):Text::_('COM_MATEMATE_KO_STAGE_2'),
            default=>Text::_('COM_MATEMATE_KO_STAGE_2'),
        };
    }

    /** A single published round, or the bracket in reverse chronological order.
     * Group games by stage so that bronze, regular games and playoffs never share a caption. */
    private static function roundPanels(object $t,array $rounds,?object $selected,?array $phase,callable $name,callable $team,bool $ratings,bool $rotate): array
    {
        $single=S::isSingle($t);
        $rounds=array_column(array_filter($rounds,ParticipantInfo::released(...)),null,'id');
        $plan=$phase['plan']??json_decode($t->ko_plan??'{}',true);
        $games=$panels=$titles=[];
        $head=[self::label('board'),self::label($single?'white':'team1'),self::label($single?'black':'team2'),self::label('score')];
        if (isset($phase['games'])) {
            $games=$phase['games'];
        } elseif ($single) {
            $published=[];
            foreach (S::singleGames((int)$t->id) as $game) {
                if (!isset($rounds[$game->round_id])) continue;
                $published[]=$game;
                $games[$game->round_id][]=$game;
            }
            if (!empty($plan['double'])) {
                $offset=$plan['offset']??0;
                $tree=DoubleElimination::state($plan,Qualification::bracket($published,$offset));
                foreach ([...$tree['frames'],$tree] as $i=>$frame) {
                    if (isset($frame['kind'])) $titles[$offset+$i+1]=Text::_('COM_MATEMATE_KO_'.$frame['kind']).' '.($i+1);
                }
            }
        }
        $mode=$plan['mode']??'';
        $seeds=$phase?($plan['finals'][0]??[]):($plan['seeds']??[]);
        $total=count($seeds)>1?(int)ceil(log(count($seeds),2)):0;
        $level=0;
        $seen=[];
        foreach ($rounds as $rid=>$round) {
            $no=(int)$round->round_no;
            $r=$plan['map'][$rid]??null;
            $stage=$r['stage']??'';
            $local=$no-($plan['offset']??0);
            $extra=false;
            if ($phase && $stage==='final' && $mode==='ko') {
                // Replays get a new global round number but stay at the same bracket depth.
                $first=$games[$rid][0]??null;
                $extra=$first && isset($seen[$first->white_id][$first->black_id]);
                foreach ($games[$rid]??[] as $g) $seen[$g->black_id][$g->white_id]=$seen[$g->white_id][$g->black_id]=true;
                if (!$extra) ++$level;
                $local=$level;
            }
            if ($rotate && ParticipantInfo::automatic($t,$round)!=='pairs') continue;
            if (!$rotate && $selected && $rid!==(int)$selected->id) continue;
            if (!$selected && ($stage==='pool' || (!$phase && $local<=0))) continue;
            if (!$single) {
                $title=html_entity_decode(S::teamRoundLabel($t,$no),ENT_QUOTES|ENT_HTML5,'UTF-8');
            } elseif ($stage==='tie' || $stage==='pool') {
                $title=$plan['labels'][$r['group']].' · '.($stage==='tie'?Text::_('COM_MATEMATE_DUEL_STAGE'):self::label('round')).' '.$r['local'];
            } elseif ($phase && $mode!=='ko') {
                $title=self::finalLabel($plan,$r['group']).' · '.self::label('round').' '.$r['local'];
            } elseif ($local<1) {
                $title=Text::_('COM_MATEMATE_KO_QUALIFICATION').' '.$no;
            } else {
                $title=$titles[$no]??($local<=$total?Knockout::roundName($local,$total,count($seeds)):self::label('round').' '.$no);
            }
            $duels=$single && !$phase && $local>0 && !empty($games[$rid][0]->ko_meta)
                ? SingleEngine::knockoutGroups($games[$rid]) : [];
            if (array_filter($duels,static fn($duel)=>count($duel)>1)) {
                $rows=[];
                foreach ($duels as $i=>$group) {
                    $summary=KnockoutDuel::summary($group);
                    $scores=$totals=[];
                    foreach ($summary['stages'] as $stage=>$part) {
                        $prefix=$stage?Text::_('COM_MATEMATE_DUEL_STAGE').' '.$stage.' ':'';
                        if (($part['meta']['mode']??'')==='armageddon') $prefix='Armageddon ';
                        $scores[]=$prefix.implode(' ',array_map(fn($colour,$score)=>$colour.$score,$part['colours'],$part['scores']));
                        $totals[]=$part['total'];
                    }
                    $player=static fn($pid)=>($summary['winner']===$pid?'✓ ':'').$name($pid);
                    $place=KnockoutDuel::meta($group[0])['place'];
                    $rows[]=[$place>1?Text::_('COM_MATEMATE_KO_PLACE').' '.$place:$i+1,
                        $player($summary['a']),$player($summary['b']),implode(' · ',$scores),
                        implode(' · ',$totals).($summary['winner']?'':' …')];
                }
                foreach (S::individualByes($rid) as $bye) $rows[]=['–',$name($bye->player_id),self::label('bye'),'',''];
                $panels[]=['title'=>$title,'head'=>['#','A','B',Text::_('COM_MATEMATE_DUEL_GAME').' (A ○/●)',self::label('score')],'rows'=>$rows];
                continue;
            }
            $sections=[];
            foreach (self::pairs($t,$round,$name,$team,$ratings,$games[$rid]??[]) as $i=>$row) {
                $meta=isset($games[$rid][$i])?KnockoutDuel::meta($games[$rid][$i]):[];
                $place=$r['places'][$i]??$meta['place']??1;
                $label=match ($place) {
                    1=>$title,
                    3=>Text::_('COM_MATEMATE_DUEL_BRONZE'),
                    default=>Text::_('COM_MATEMATE_KO_PLACE').' '.$place,
                };
                if (($meta['mode']??'')==='armageddon') $label.=' · '.Text::_('COM_MATEMATE_DUEL_ARMAGEDDON');
                elseif ($extra || !empty($meta['stage'])) $label.=' · '.Text::_('COM_MATEMATE_DUEL_STAGE').($extra?'':' '.$meta['stage']);
                $sections[$label][]=$row;
            }
            foreach ($sections as $label=>$rows) $panels[]=['title'=>$label,'head'=>$head,'rows'=>$rows];
        }
        return $panels?array_reverse($panels):[['title'=>self::label('bracket'),'head'=>$head,'rows'=>[],'empty'=>self::label('waiting')]];
    }

    private static function pairs(object $t,object $round,callable $name,callable $team,bool $ratings,?array $games=null): array
    {
        $rid=(int)$round->id;
        $tid=(int)$t->id;
        $scored=static fn(int $pid): string=>$name($pid).DrawScores::label($round,$pid);
        $rows=[];
        if (S::isSingle($t)) {
            foreach ($games??S::singleGames($tid) as $g) {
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
