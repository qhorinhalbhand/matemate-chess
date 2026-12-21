<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\User\UserFactoryInterface;

final class RightsPanel
{
    private static function guard(object $user): void
    {
        if (!$user->authorise('core.admin','com_matemate') || !Rights::allows($user,'N08')) {
            throw new \RuntimeException('N08',403);
        }
    }

    private static function parse(string $json): array
    {
        $rows=json_decode($json,true,16,JSON_THROW_ON_ERROR);
        if (!is_array($rows) || !array_is_list($rows) || count($rows)>500) throw new \InvalidArgumentException('JSON');
        $db=MateMateService::db();
        $groups=array_map('intval',$db->setQuery('SELECT id FROM #__usergroups')->loadColumn());
        foreach ($rows as $row) {
            if (!is_array($row) || !in_array($row['group']??0,$groups,true)
                || !in_array($row['role']??0,range(2,15),true)
                || array_diff(array_keys($row),['group','role','tournament','series','area','venue','player','omit','delegate'])
                || !is_bool($row['delegate']??false)) throw new \InvalidArgumentException('group / role');
            foreach (['tournament','series','area','venue','player','omit'] as $key) {
                $values=$row[$key]??[];
                if (!is_array($values) || !array_is_list($values)) throw new \InvalidArgumentException($key);
                foreach ($values as $v) {
                    if ($key==='omit'?(!is_string($v) || !isset(Rights::matrix()[$v])):(!is_int($v)||$v<1)) {
                        throw new \InvalidArgumentException($key);
                    }
                }
            }
        }
        return $rows;
    }

    public static function save(object $user,object $post): void
    {
        self::guard($user);
        $rows=self::parse((string)$post->get('bindings','','raw'));
        if (!$post->getInt('confirm') || !hash_equals(hash('sha256',json_encode(Rights::bindings())),$post->getString('revision'))) {
            throw new \RuntimeException('N08 · Reload');
        }
        $db=MateMateService::db();
        $where=" WHERE type='component' AND element='com_matemate'";
        $raw=$db->setQuery('SELECT params FROM #__extensions'.$where)->loadResult();
        $params=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if (($params['rights_bindings']??null)!==Rights::bindings()) throw new \RuntimeException('N08 · Reload');
        $params['rights_bindings']=$rows;
        $db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode($params,JSON_THROW_ON_ERROR))
            .$where.' AND BINARY params='.$db->quote($raw))->execute();
        if (!$db->getAffectedRows() && $rows!==Rights::bindings()) throw new \RuntimeException('N08 · Reload');
        Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
            ->createCacheController('callback',['defaultgroup'=>'_system'])->clean();
    }

    public static function render(object $user): string
    {
        self::guard($user);
        $app=Factory::getApplication();
        $de=str_starts_with($app->getLanguage()->getTag(),'de');
        $input=$app->getInput();
        $preview=null;
        if ($input->post->getInt('rights_preview')) {
            if (!\Joomla\CMS\Session\Session::checkToken('post')) throw new \RuntimeException('CSRF',403);
            $preview=self::parse((string)$input->post->get('bindings','','raw'));
        }
        $query=$preview===null?$input:$input->post;
        $uid=$query->getInt('subject',(int)$user->id);
        $subject=Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($uid);
        if (!$subject->id) throw new \InvalidArgumentException('User ID');
        $tid=$query->getInt('event');
        $rows=Rights::bindings();
        $h=static fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
        $html='<h2>'.($de?'Rechte und Bereiche':'Permissions and scopes').'</h2><p>'
            .($de?'Ohne Aktivierung gelten die bisherigen Joomla-Rechte. Aktivierung gilt für alle Konten. Nur Joomla-Komponentenadministratoren haben Profil 01. Gruppen einschließlich geerbter Mitgliedschaften prüfen.'
                :'Activation replaces legacy access for all accounts. Only Joomla component administrators have profile 01. Check inherited group membership.').'</p><details><summary>'
            .($de?'Gruppenzuordnung bearbeiten':'Edit group mapping').'</summary><ol>';
        foreach (Rights::PROFILES as $name) $html.='<li>'.$h($name).'</li>';
        $html.='</ol><p><code>[{"group":45,"role":7,"tournament":[12],"omit":["E16"]}]</code></p>'
            .'<form method="post"><input type="hidden" name="return_view" value="rights">'
            .'<input type="hidden" name="revision" value="'.hash('sha256',json_encode($rows)).'">'.HTMLHelper::_('form.token')
            .'<label>JSON<textarea class="form-control" rows="9" cols="65" name="bindings">'.$h(json_encode($preview??$rows??[],JSON_PRETTY_PRINT)).'</textarea></label>'
            .'<label>User ID <input type="number" min="1" name="subject" value="'.$uid.'"></label> '
            .'<label>'.($de?'Turnier-ID':'Tournament ID').' <input type="number" min="0" name="event" value="'.$tid.'"></label>'
            .'<button class="btn btn-secondary" name="rights_preview" value="1" formnovalidate>'.($de?'Vorschau ohne Speichern':'Preview without saving').'</button>'
            .'<label><input required type="checkbox" name="confirm" value="1">'.($de?'Für alle Konten aktivieren':'Activate for all accounts').'</label>'
            .'<button class="btn btn-primary" name="matemate_task" value="rights_save">'.($de?'Speichern':'Save').'</button></form></details>'
            .'<form method="get"><input type="hidden" name="option" value="com_matemate"><input type="hidden" name="view" value="rights">'
            .'<label>User ID <input type="number" min="1" name="subject" value="'.$uid.'"></label> '
            .'<label>'.($de?'Turnier-ID':'Tournament ID').' <input type="number" min="0" name="event" value="'.$tid.'"></label>'
            .'<button class="btn btn-secondary">'.($de?'Prüfen':'Check').'</button></form>'
            .'<p>'.$h($subject->username).' · Joomla '.implode(', ',array_map('intval',$subject->getAuthorisedGroups())).'</p>';
        foreach (['core.manage','core.create','core.edit','core.delete','matemate.run','matemate.organize','matemate.correct','matemate.report','matemate.pair'] as $action) {
            $html.='<code>'.$action.' '.($subject->authorise($action,'com_matemate')?'✓':'–').'</code> ';
        }
        $html.='<p>'.($de?'Matrixfreigaben im gewählten Bereich. Zusätzlich gelten die Joomla-Rechte oben.':'Matrix grants in the selected scope. Joomla permissions above also apply.').'</p>';
        if ($preview!==null) $html.='<p class="alert alert-warning">'.($de?'Vorschau ohne Speicherung. Aktuell → vorgeschlagen':'Unsaved preview. Current → proposed').'</p>';
        $last=null;
        foreach (Rights::matrix() as $code=>$row) {
            if ($row['area']!==$last) {
                if ($last) $html.='</tbody></table></div></details>';
                $last=$row['area'];
                $html.='<details><summary>'.$h($last).'</summary><div class="table-responsive"><table class="table"><tbody>';
            }
            $context=$tid?['tournament'=>$tid]:[];
            $grants=Rights::sources($subject,$code,$context);
            $comparison=implode(', ',$grants)?:'–';
            if ($preview!==null) $comparison.=' → '.(implode(', ',Rights::sources($subject,$code,$context,$preview))?:'–');
            $html.='<tr><th scope="row">'.$code.' · '.$h($row['name']).'</th><td>'
                .($row['planned']?($de?'Geplant':'Planned'):$h($comparison)).'</td></tr>';
        }
        return $html.'</tbody></table></div></details>';
    }
}
