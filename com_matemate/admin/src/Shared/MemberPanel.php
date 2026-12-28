<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

/** Administrator-only member register. Project every row before filtering, display or CSV. */
final class MemberPanel
{
    private const BASE='index.php?option=com_matemate&view=players&members=1';
    private const ACCESS=['number'=>1,'status'=>1,'periods'=>3,'permit'=>5,'contact'=>7,'address'=>9,'guardian'=>11,'fees'=>13];
    private const OPTIONS=[
        'type'=>'regular passive honorary','status'=>'unknown guest trial former other member planned',
        'permit'=>'unknown active none paused','fee'=>'full reduced temporary waived',
        'after'=>'full reduced waived','preferred'=>'email phone mobile','extra'=>'0 1',
        'interval'=>'monthly quarterly halfyearly yearly',
    ];
    private object $user;
    private object $db;
    private string $today;
    private array $permissions=[];

    public static function link(): string
    {
        return '<a class="btn btn-primary mb-2" href="'.self::h(self::BASE).'">'.Text::_('COM_MATEMATE_MEMBERS_TITLE').'</a>';
    }

    private static function h(mixed $v): string
    {
        return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    }

    private static function t(string $key): string
    {
        return self::h(Text::_('COM_MATEMATE_REG_'.strtoupper(str_replace('.','_',$key))));
    }

    private static function check(bool $ok): void
    {
        if (!$ok) throw new \DomainException();
    }

    private function can(int $id,int $n): bool
    {
        return $this->permissions[$id][$n]??=Rights::member($this->user,sprintf('P%02d',$n),$id);
    }

    private function write(int $id,string $key): bool
    {
        $n=self::ACCESS[$key]??0;
        return $n && $this->can($id,$n) && $this->can($id,$n+1)
            && ($key!=='periods' || $this->write($id,'number'));
    }

    private static function choice(string $name,string $options,string $value='',bool $blank=true): string
    {
        $html='<select class="form-select" name="'.self::h($name).'">'.($blank?'<option value="">–</option>':'');
        foreach (explode(' ',$options) as $v) {
            $html.='<option value="'.$v.'"'.($v===$value?' selected':'').'>'.self::t($options===self::OPTIONS['permit'] && $v==='active'?'eligible':$v).'</option>';
        }
        return $html.'</select>';
    }

    private static function field(string $name,string $key,string $v='',string $type='text'): string
    {
        $options=self::OPTIONS[$key]??null;
        $input=$options ? self::choice($name,$options,$v,!in_array($key,['extra','after','interval','status'],true))
            : '<input class="form-control" type="'.$type.'" name="'.self::h($name).'" value="'.self::h($v).'">';
        return '<label>'.self::t($key).$input.'</label>';
    }

    private static function form(): string
    {
        return '<form method="post" autocomplete="off" action="'.self::h(self::BASE).'">'.HTMLHelper::_('form.token');
    }

    private static function button(string $action): string
    {
        return '<button class="btn btn-primary my-2" name="reg_action" value="'.$action.'">'.self::t($action).'</button>';
    }

    public function render(): string
    {
        $app=Factory::getApplication();
        $this->user=$app->getIdentity();
        if (!$app->isClient('administrator') || !Membership::enabled() || !Rights::memberAccess($this->user)) return '';
        $app->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.members','com_matemate/members.js',['version'=>'auto'],['defer'=>true]
        );
        $this->db=MateMateService::db();
        $this->today=Membership::today();
        $app->setHeader('Cache-Control','private, no-store',true);
        $prefix='<section class="mm-members">'.self::link().(!Rights::allows($this->user,'B02')?'':' <a class="btn btn-secondary mb-2" href="index.php?option=com_matemate&amp;view=players">'.Text::_('COM_MATEMATE_PLAYERS').'</a>');
        try {
            $input=$app->getInput();
            $post=$input->post;
            $action=$post->getCmd('reg_action','');
            if ($action!=='') self::check(Session::checkToken('post'));
            $id=$input->getInt('person',0);
            $players=[];
            foreach (MateMateService::players() as $p) {
                $pid=(int)$p->id;
                if ($id && $id!==$pid) continue;
                foreach (self::ACCESS as $n) {
                    if ($this->can($pid,$n)) { $players[$pid]=$p; break; }
                }
            }
            $records=Membership::records($this->db,$players);
            if ($id) {
                self::check(isset($players[$id]));
                $record=$records[$id];
                if (!$action) return $prefix.$this->editor($players[$id],$record).'</section>';
                self::check(in_array($action,['save','erase'],true) && $post->getInt('complete')===1);
                $rev=$post->getString('revision');
                if ($action==='erase') {
                    self::check($this->can($id,16) && $post->getInt('erase_ok')===1);
                    foreach (self::ACCESS as $key=>$n) self::check($this->write($id,$key));
                    $this->commit([$id=>[$rev,null]]);
                } else {
                    $patch=$post->get('record',[],'array');
                    foreach ($patch as $key=>$values) {
                        self::check($this->write($id,$key));
                        if ($key==='periods') {
                            self::check(is_array($values) && !array_diff_key($record[$key],$values));
                            $rows=[];
                            foreach ($values as $i=>$row) {
                                if (isset($row['remove'])) { self::check($this->can($id,16)); continue; }
                                if (empty($row['type']) && empty($row['from']) && empty($row['to'])) {
                                    self::check(!isset($record[$key][$i]));
                                    continue;
                                }
                                $rows[]=$row;
                            }
                            $patch[$key]=$rows;
                        }
                    }
                    self::check(!empty($patch));
                    $this->commit([$id=>[$rev,$patch]]);
                }
                $app->enqueueMessage(self::t('saved'));
                $app->redirect(self::BASE.'&person='.$id);
                return '';
            }
            if ($action==='confirm') {
                $session=$app->getSession();
                $key='mm.reg.'.$post->getCmd('preview');
                $preview=$session->get($key);
                $session->remove($key);
                self::check($preview && $preview[0]===(int)$this->user->id && $preview[1]>=time() && $post->getInt('ok')===1);
                foreach ($preview[2] as $pid=>[$rev,$patch]) {
                    self::check(isset($players[$pid]) && $this->can($pid,17));
                    foreach ($patch as $section=>$v) self::check($this->write($pid,$section));
                }
                $this->commit($preview[2]);
                $app->enqueueMessage(self::t('saved'));
                $app->redirect(self::BASE);
                return '';
            }
            return $prefix.$this->listing($players,$records,$post,$action).'</section>';
        } catch (\Throwable $e) {
            return $prefix.'<p role="alert" class="alert alert-danger">'.self::t('invalid').'</p></section>';
        }
    }

    private function commit(array $items): void
    {
        ksort($items,SORT_NUMERIC);
        UpdateGuard::lock($this->db);
        try {
            $this->db->transactionStart();
            try {
                foreach ($items as $id=>[$rev,$patch]) {
                    if ($patch===null) Membership::erase($this->db,$id,$rev,(int)$this->user->id);
                    else Membership::save($this->db,$id,$rev,$patch,(int)$this->user->id);
                }
                $this->db->transactionCommit();
            } catch (\Throwable $e) {
                $this->db->transactionRollback();
                throw $e;
            }
        } finally { UpdateGuard::unlock($this->db); }
    }

    private function editor(object $p,array $r): string
    {
        $id=(int)$p->id;
        $html='<p>'.self::t('edit_help').'</p><h2>'.self::h($p->first_name.' '.$p->last_name).'</h2>'.self::form()
            .'<input type="hidden" name="person" value="'.$id.'"><input type="hidden" name="revision" value="'.$r['revision'].'">';
        $any=false;
        $all=$this->can($id,16);
        foreach (self::ACCESS as $key=>$n) {
            $edit=$this->write($id,$key);
            $all=$all && $edit;
            if (!$this->can($id,$n)) continue;
            $any=$any || $edit;
            $html.='<fieldset class="mb-3"'.($edit?'':' disabled').'><legend>'.self::t($key).'</legend>';
            if ($key==='periods') {
                $html.='<p>'.self::t($key.'_help').'</p>';
                $rows=$r[$key];
                if ($edit && (!$rows || end($rows)['to']!=='')) $rows[]=[];
                foreach ($rows as $i=>$row) {
                    $prefix="record[$key][$i]";
                    $html.='<div class="mm-register-grid" data-membership-period'.($row?' data-persisted':'').'>'.self::field($prefix.'[from]','from',$row['from']??'','date')
                        .self::field($prefix.'[to]','to',$row['to']??'','date')
                        .self::field($prefix.'[type]','type',$row['type']??'');
                    if ($row && $edit && $this->can($id,16)) $html.='<label><input type="checkbox" name="'.$prefix.'[remove]" value="1"> '.self::t('remove').'</label>';
                    $html.='</div>';
                }
            } elseif ($key==='permit') {
                $html.='<label>'.self::t('permit').self::choice('record[permit]',self::OPTIONS['permit'],$r['permit'],false).'</label>';
            } elseif ($key==='status') {
                if ($r['periods']) $html.='<output>'.self::t(Membership::at($r,$this->today)['status']).'</output>';
                else $html.='<label>'.self::t('status').self::choice('record[status]','unknown guest trial former other',$r['status'],false).'</label>';
            } elseif (is_array($r[$key])) {
                $html.='<div class="mm-register-grid">';
                foreach ($r[$key] as $field=>$value) {
                    $kind=in_array($field,['from','to','start','end'],true)?'date':($field==='email'?'email':'text');
                    $html.=self::field("record[$key][$field]",$field==='state'?'fee':$field,$value,$kind);
                }
                $html.='</div>';
            } else {
                $html.=self::field("record[$key]",$key,$r[$key]);
            }
            $html.='</fieldset>';
        }
        if ($any) $html.=self::button('save');
        if ($all) $html.='<details><summary>'.self::t('erase').'</summary><label><input type="checkbox" name="erase_ok" value="1"> '.self::t('erase_help').'</label> '.self::button('erase').'</details>';
        $html.='<input type="hidden" name="complete" value="1"></form>';
        if ($this->can($id,3)) {
            $html.='<details><summary>'.self::t('audit').'</summary>';
            foreach (Membership::audit($this->db,$id) as $log) {
                $html.='<p>'.self::h($log['created'].' · #'.$log['actor']).' · '.self::t(str_starts_with($log['action'],'save')?'save':'erase').'</p>';
            }
            $html.='</details>';
        }
        return $html;
    }

    private static function present(string $key,mixed $v): string
    {
        if ($key==='permit' && $v==='active') return Text::_('COM_MATEMATE_REG_ELIGIBLE');
        if ($key==='activity' && $v!=='') return Text::_($v==='active'?'COM_MATEMATE_REG_ACTIVE':'COM_MATEMATE_REG_PLAYER_INACTIVE');
        if ($v!=='' && isset(self::OPTIONS[$key])) return Text::_('COM_MATEMATE_REG_'.strtoupper((string)$v));
        return (string)$v;
    }

    private function project(object $p,array $r,string $date): array
    {
        $id=(int)$p->id;
        $x=Membership::at($r,$date);
        $row=['name'=>$p->last_name.', '.$p->first_name];
        $allowed=fn($n)=>Rights::allows($this->user,$n,['player'=>$id]);
        if ($allowed('B04')) $row['born']=$allowed('B05') && !empty($p->birth_date)?$p->birth_date:($p->birth_year?:'');
        if ($allowed('B02')) $row['activity']=$p->active?'active':'inactive';
        if ($this->can($id,1)) $row+=['number'=>$r['number']]+array_intersect_key($x,array_flip(['status','type','joined','left']));
        if ($this->can($id,5)) $row+=array_intersect_key($x,array_flip(['permit']));
        if ($this->can($id,13)) $row+=['fee'=>$x['fee'],'extra'=>(int)$x['extra'],'amount'=>$r['fees']['amount'],'interval'=>$r['fees']['interval']];
        foreach (['contact','address','guardian'] as $group) {
            if (!$this->can($id,self::ACCESS[$group])) continue;
            foreach ($r[$group] as $k=>$v) $row[$group.'.'.$k]=$v;
        }
        return $row;
    }

    private function listing(array $players,array $records,object $post,string $action): string
    {
        $filters=$post->get('filters',[],'array');
        $day=$post->getString('asof','')?:$this->today;
        $query=mb_strtolower(trim($post->getString('q','')));
        $fields=$rows=$available=[];
        $bulk=$csv=false;
        $year=AgeClass::year();
        $limit=AgeClass::group((object)[])?:18;
        foreach ($players as $id=>$p) {
            if ($day!==$this->today && !$this->can($id,3)) continue;
            $row=$this->project($p,$records[$id],$day);
            $available+=$row;
            if ($query!=='' && !str_contains(mb_strtolower($row['name'].' '.($row['number']??'')),$query)) continue;
            foreach ($filters as $k=>$v) {
                if ($v==='') continue;
                if ($k==='youth') {
                    if (!isset($row['born']) || !AgeClass::youth((int)$p->birth_year,$year,$limit)) continue 2;
                } elseif ($k==='status' && $v==='leaving') {
                    if (($row['status']??'')!=='member' || !$row['left']) continue 2;
                } elseif ($k==='status' && $v==='planned') {
                    if (!isset($row['status']) || !array_filter($records[$id]['periods'],static fn($r)=>$r['from']>$day && ($row['status']!=='member' || ($row['left']!=='' && $r['from']>$row['left'])))) continue 2;
                } elseif (!isset($row[$k]) || (string)$row[$k]!==$v) continue 2;
            }
            $rows[$id]=$row;
            $fields+=$row;
            $bulk=$bulk || $this->can($id,17);
            $csv=$csv || $this->can($id,15);
        }
        $sort=$post->getString('sort','name');
        if (!isset($available[$sort])) $sort='name';
        $dir=$post->getInt('descending')?-1:1;
        uasort($rows,static fn($a,$b)=>$dir*strnatcasecmp((string)($a[$sort]??''),(string)($b[$sort]??'')));
        $ids=array_unique(array_map('intval',$post->get('pick',[],'array')));
        if ($ids && in_array($action,['preview','export'],true)) self::check(!array_diff($ids,array_keys($rows)));
        if ($action==='export') {
            self::check($csv && $post->getInt('csv_ok')===1);
            $chosen=$ids?array_intersect_key($rows,array_flip($ids)):$rows;
            $cols=$post->get('fields',[],'array');
            self::check($cols && !array_diff($cols,array_keys($fields)));
            $labels=[];
            foreach ($cols as $name) $labels[$name]=self::caption($name);
            foreach ($chosen as $id=>&$row) {
                self::check($this->can($id,15));
                foreach ($row as $k=>$v) $row[$k]=self::present($k,$v);
            }
            unset($row);
            $data=MemberCsv::make($labels,$chosen);
            $app=Factory::getApplication();
            $app->setHeader('Content-Type','text/csv; charset=UTF-8',true);
            $app->setHeader('Content-Disposition','attachment; filename="members-'.$day.'.csv"',true);
            $app->sendHeaders();
            echo $data;
            $app->close();
        }
        if ($action==='preview') return $this->preview($post,$rows,$records,$ids);

        $html=self::form().'<div class="mm-register-grid" data-member-filters>'.self::field('q','search',$query);
        if (Rights::allows($this->user,'P03')) $html.=self::field('asof','asof',$day,'date');
        foreach (['status','type','permit','fee','extra'] as $k) {
            if (isset($available[$k])) $html.='<label>'.self::t($k).self::choice("filters[$k]",self::OPTIONS[$k].($k==='status'?' leaving':''),$filters[$k]??'').'</label>';
        }
        if (isset($available['born'])) $html.='<label><input type="checkbox" name="filters[youth]" value="1"'.(!empty($filters['youth'])?' checked':'').'> U'.$limit.'</label>';
        $columns=array_intersect(['name','number','born','status','type','joined','left','permit','fee','extra','activity'],array_keys($available));
        $html.='<label>'.self::t('sort').self::choice('sort',implode(' ',$columns),$sort,false).'</label>'
            .'<label><input type="checkbox" name="descending" value="1"'.($dir<0?' checked':'').'> '.self::t('descending').'</label></div>'
            .self::button('filter').' <span role="status" data-filter-notice hidden>'.self::t('pending_filters').'</span> <span data-registered-count> · '.count($rows).' '.self::t('results').'</span><div class="table-responsive"><table class="table table-striped"><thead><tr><th>'.self::t('pick').'</th>';
        foreach ($columns as $k) $html.='<th>'.self::t($k).'</th>';
        $page=min(max(1,$post->getInt('reg_page',1)),max(1,(int)ceil(count($rows)/50)));
        $html.='</tr></thead><tbody>';
        foreach (array_slice($rows,50*($page-1),50,true) as $id=>$row) {
            $name=self::h($row['name']);
            $html.='<tr><td><input type="checkbox" name="pick[]" aria-label="'.$name.'" value="'.$id.'">'
                .'<input type="hidden" name="rev['.$id.']" value="'.$records[$id]['revision'].'"></td>';
            foreach ($columns as $k) {
                $html.='<td>'.($k==='name'?'<a href="'.self::h(self::BASE).'&amp;person='.$id.'">'.$name.'</a>':self::h(self::present($k,$row[$k]??''))).'</td>';
            }
            $html.='</tr>';
        }
        $html.='</tbody></table></div>';
        for ($i=1;$i<=ceil(count($rows)/50);$i++) $html.='<button class="btn btn-'.($page===$i?'primary':'secondary').'" name="reg_page" value="'.$i.'">'.$i.'</button> ';
        if ($bulk) {
            $html.='<details><summary>'.self::t('bulk').'</summary><p>'.self::t('keep').'</p><div class="mm-register-grid">';
            if (isset($fields['type'])) $html.=self::field('change_type','type').self::field('effective','effective','','date')
                .self::field('exit','left','','date').'<label><input type="checkbox" name="cancel_exit" value="1"> '.self::t('cancel_exit').'</label>';
            if (isset($fields['permit'])) $html.=self::field('change_permit','permit');
            if (isset($fields['fee'])) $html.='<label>'.self::t('fee').self::choice('change_fee','full reduced waived').'</label>';
            $html.='</div>'.self::button('preview').'</details>';
        }
        if ($csv) {
            $html.='<details><summary>'.self::t('export').'</summary><p>'.self::t('export_help').'</p><div class="mm-register-grid">';
            foreach ($fields as $key=>$v) $html.='<label><input type="checkbox" name="fields[]" value="'.$key.'"> '.self::h(self::caption($key)).'</label>';
            $html.='</div><label><input type="checkbox" name="csv_ok" value="1"> '.self::t('csv_ok').'</label> '.self::button('export').'</details>';
        }
        return $html.'</form>';
    }

    private static function caption(string $key): string
    {
        return implode(' · ',array_map(static fn($v)=>Text::_('COM_MATEMATE_REG_'.strtoupper($v)),explode('.',$key)));
    }

    private static function append(array $rows,string $start,string $column,string $value): array
    {
        self::check($start!=='' && (!$rows || end($rows)['from']<$start));
        if ($rows && end($rows)['to']==='') $rows[array_key_last($rows)]['to']=(new \DateTimeImmutable($start))->modify('-1 day')->format('Y-m-d');
        $rows[]=['from'=>$start,'to'=>'',$column=>$value];
        return $rows;
    }

    private function preview(object $post,array $rows,array $records,array $ids): string
    {
        self::check(count($ids)>0 && count($ids)<=50);
        $revs=$post->get('rev',[],'array');
        $html='<h3>'.self::t('preview').'</h3><ul>';
        $items=[];
        foreach ($ids as $id) {
            self::check($this->can($id,17) && ($revs[$id]??null)===$records[$id]['revision']);
            $r=$records[$id];
            $patch=$changes=[];
            if ($type=$post->getCmd('change_type')) {
                self::check($this->write($id,'periods'));
                $start=$post->getString('effective');
                $patch['periods']=self::append($r['periods'],$start,'type',$type);
                $changes[]=self::t('type').' '.self::t($type).' '.self::h($start);
            }
            $exit=$post->getString('exit','');
            if ($exit || $post->getInt('cancel_exit')) {
                self::check($this->write($id,'periods') && !($exit && $post->getInt('cancel_exit')));
                $periods=$patch['periods']??$r['periods'];
                self::check($periods && (!empty($exit) || end($periods)['to']>=$this->today));
                $periods[array_key_last($periods)]['to']=$exit;
                $patch['periods']=$periods;
                $changes[]=$exit?self::t('left').' '.self::h($exit):self::t('cancel_exit');
            }
            if ($permit=$post->getCmd('change_permit')) {
                self::check($this->write($id,'permit'));
                $patch['permit']=$permit;
                $changes[]=self::t('permit').' '.self::h(self::present('permit',$permit));
            }
            if ($fee=$post->getCmd('change_fee')) {
                self::check($this->write($id,'fees') && in_array($fee,['full','reduced','waived'],true));
                $patch['fees']=['state'=>$fee];
                $changes[]=self::t('fee').' '.self::t($fee);
            }
            self::check((bool)$changes);
            Membership::apply($r,$patch);
            $items[$id]=[$r['revision'],$patch];
            $html.='<li>'.self::h($rows[$id]['name']).' · '.implode(' · ',$changes).'</li>';
        }
        $token=bin2hex(random_bytes(16));
        Factory::getApplication()->getSession()->set('mm.reg.'.$token,[(int)$this->user->id,time()+600,$items]);
        return $html.'</ul>'.self::form().'<input type="hidden" name="preview" value="'.$token.'">'
            .'<label><input type="checkbox" name="ok" required value="1"> '.self::t('ok').'</label> '.self::button('confirm').'</form>';
    }
}
