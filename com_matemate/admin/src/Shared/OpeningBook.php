<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use MateMate\Component\MateMate\Administrator\Shared\DirectoryTable as D;
require_once __DIR__.'/DirectoryTable.php';
require_once __DIR__.'/OpeningPosition.php';
require_once __DIR__.'/OpeningPlan.php';
require_once __DIR__.'/OpeningDisplay.php';
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Draw once per round. The stored text is independent of later library changes. */
final class OpeningBook
{
    public static function choose(int $round, array $plan, array $available, array $played): string
    {
        $manual = trim($plan[$round] ?? '');
        if ($manual !== '') {
            if (in_array($manual, $played, true)) throw new \DomainException(Text::_('COM_MATEMATE_OPENING_REPEAT'));
            return $manual;
        }
        $pool = array_values(array_diff(array_unique($available), $played, $plan));
        if (!$pool) throw new \DomainException(Text::_('COM_MATEMATE_OPENING_EMPTY'));
        return $pool[random_int(0,count($pool)-1)];
    }

    public static function all(): array
    {
        return S::db()->setQuery('SELECT id,name,moves,eco,notation FROM #__matemate_openings ORDER BY name,id')->loadObjectList();
    }

    public static function save(int $id, string $name, string $moves,string $eco='',string $notation='auto'): void
    {
        $eco=strtoupper(trim($eco));
        $row=(object)['name'=>EventDetails::plain($name,160),'moves'=>$moves,'eco'=>$eco,'notation'=>$notation];
        if (!preg_match('/^(?:[A-E][0-9]{2})?$/D',$eco) || !in_array($notation,['de','en','auto'],true)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_OPENING_INVALID'));
        }
        $result=OpeningPosition::parse($moves,$notation);
        if ($result['error']!=='' || !$result['steps']) {
            $old=$id>0 ? S::db()->setQuery('SELECT moves,notation FROM #__matemate_openings WHERE id='.$id)->loadObject() : null;
            if (!$old || $old->notation!=='' || $old->moves!==$moves) {
                throw new \InvalidArgumentException(Text::_('COM_MATEMATE_BOOK_PLY').' '.$result['ply']
                    .' ('.intdiv($result['ply']+1,2).($result['ply']%2?'.':'...').')');
            }
            $row->notation='';
        }
        if (!$row->name || !$row->moves || $id<0) throw new \InvalidArgumentException(Text::_('COM_MATEMATE_OPENING_INVALID'));
        if (!$id) {
            S::db()->insertObject('#__matemate_openings',$row,'id');
            return;
        }
        $row->id = $id;
        S::db()->updateObject('#__matemate_openings',$row,'id');
    }

    public static function remove(int $id,?string $name=null): void
    {
        if ($id<1) throw new \InvalidArgumentException(Text::_('COM_MATEMATE_OPENING_INVALID'));
        $db=S::db();
        if ($name!==null && $name!==$db->setQuery('SELECT name FROM #__matemate_openings WHERE id='.$id)->loadResult()) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_OPENING_INVALID'));
        }
        $db->setQuery('DELETE FROM #__matemate_openings WHERE id='.$id.($name===null?'':' AND name='.$db->quote($name)))->execute();
    }

    public static function draw(object $t, array $rounds): string
    {
        $plan = json_decode($t->opening_plan ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $entries = array_map(static fn($o) => $o->name.' · '.$o->moves, self::all());
        return self::choose(count($rounds)+1, $plan, $entries, array_column($rounds,'opening_text'));
    }

    public static function comment(string $input): string
    {
        $input = trim(str_replace(["\r\n","\r"],"\n",$input));
        if (mb_strlen($input)>2000 || preg_match('/[<>\x00-\x09\x0b-\x1f]/u',$input)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_BAD_TEXT'));
        }
        return $input;
    }

    public static function commentHtml(object $t): string
    {
        return empty($t->event_comment) ? '' : '<p class="matemate-event-comment">'.nl2br(S::h($t->event_comment)).'</p>';
    }

    public static function commentField(?object $t): string
    {
        return '<label class="d-block mb-3">'.Text::_('COM_MATEMATE_EVENT_COMMENT')
            .'<textarea name="event_comment" class="form-control" rows="2" maxlength="2000">'.S::h($t->event_comment??'').'</textarea></label>';
    }

    public static function planFields(object $t, int $drawn): string
    {
        if ($t->discipline!=='opening') return '';
        if (OpeningPlan::read($t)) return '<input type="hidden" name="drawn" value="'.$drawn.'">';
        $plan = json_decode($t->opening_plan??'[]',true);
        $html='<p>'.Text::_('COM_MATEMATE_OPENING_HINT').'</p><input type="hidden" name="drawn" value="'.$drawn.'">';
        for ($i=$drawn+1;$i<=(int)$t->rounds;$i++) {
            $html.='<label class="d-block">'.Text::_('COM_MATEMATE_DAYS_ROUND').' '.$i
                .'<input class="form-control" name="opening_plan['.$i.']" maxlength="2200" value="'.S::h($plan[$i]??'').'"></label>';
        }
        return $html;
    }

    public static function library(callable $form, object $user): string
    {
        $app=Factory::getApplication();
        $id=$app->getInput()->getInt('id');
        $mode=$app->getInput()->getCmd('mode','list');
        $url=Route::_('index.php?option=com_matemate&view=openings',false);
        $html='<section data-openings><h2>'.Text::_('COM_MATEMATE_OPENINGS').'</h2>';
        $new=Rights::allows($user,'J02');
        $edit=Rights::allows($user,'J03');
        $delete=Rights::allows($user,'J04');
        $moves=Text::_('COM_MATEMATE_OPENING_MOVES');
        if ($mode==='list') {
            $items=self::all();
            $html.=D::start(['ECO',D::label('name'),$moves],D::label('search'),$new?D::link($url.'&mode=new',D::label('new').' · '.D::label('catalog'),'primary'):'');
            foreach ($items as $item) {
                $base=$url.'&id='.(int)$item->id.'&mode=';
                $html.='<tr><td>'.S::h($item->eco).'</td><td>'.S::h($item->name)
                    .($item->notation===''?' · '.D::label('legacy'):'').'</td><td>'.S::h(mb_substr($item->moves,0,50))
                    .(mb_strlen($item->moves)>50?'<span class="visually-hidden">'.S::h(mb_substr($item->moves,50,2000)).'</span>…':'')
                    .'</td><td><div class="d-flex flex-wrap gap-2">'.D::link($base.'preview',D::label('preview'))
                    .($edit?D::link($base.'edit',D::label('edit')):'').($new?D::link($base.'copy',D::label('copy')):'')
                    .($delete?D::link($base.'delete',D::label('delete'),'danger'):'').'</div></td></tr>';
            }
            return $html.D::end(!$items,D::label('empty')).'</section>';
        }
        $back=D::link($url,D::label('back'));
        $row=$id ? S::db()->setQuery('SELECT * FROM #__matemate_openings WHERE id='.$id)->loadObject() : null;
        if ($mode==='delete' && $delete && $row) {
            return $html.D::confirm($form('delete_opening'),$row,D::label('effect'),$back).'</section>';
        }
        $preview=$mode==='preview';
        if (!match ($mode) {
            'preview'=>(bool)$row,'edit'=>$row && $edit,'copy'=>$row && $new,'new'=>!$id && $new,default=>false,
        }) throw new \RuntimeException(Text::_('COM_MATEMATE_SERIES_FORBIDDEN'),403);
        $assets=$app->getDocument()->getWebAssetManager();
        $assets->registerAndUseStyle('com_matemate.diagram','com_matemate/diagram.css',['version'=>'auto']);
        $assets->registerAndUseScript('com_matemate.diagram','com_matemate/diagram.js',['version'=>'auto'],['defer'=>true]);
        if ($mode==='new') {
            require_once __DIR__.'/EcoCatalog.php';
            $assets->registerAndUseScript('com_matemate.catalog','com_matemate/catalog.js',['version'=>'auto'],['defer'=>true],['com_matemate.diagram']);
            $html.=EcoCatalog::picker();
        }
        $labels=$mode==='edit' && !$row->notation?' data-legacy="1"':'';
        foreach (['white','black','w','b','ply','last','failed','pieces','checking'] as $key) $labels.=' data-'.$key.'="'.D::label($key).'"';
        $readonly=$preview?' readonly':'';
        $html.='<form method="post" class="row g-3" data-opening-editor'.$labels.'><div class="col-lg-6">'
            .$form($preview?'opening_preview':'save_opening').'<input type="hidden" name="id" value="'.($mode==='edit'?$id:0).'">'
            .'<h3>'.D::label($mode).'</h3><label class="d-block mb-2">'.Text::_('COM_MATEMATE_OPENING_NAME')
            .'<input class="form-control" required name="opening_name" maxlength="160" value="'.S::h($row->name??'').'"'.$readonly.'></label>'
            .'<label class="d-block mb-2">'.D::label('eco').'<input class="form-control" name="eco" maxlength="3" pattern="[A-Ea-e][0-9]{2}" value="'.S::h($row->eco??'').'"'.$readonly.'></label>'
            .'<label class="d-block mb-2">'.D::label('notation').'<select class="form-select" name="notation">';
        foreach (['auto','de','en'] as $lang) $html.='<option value="'.$lang.'"'.(($row->notation??'')===$lang?' selected':'').'>'.D::label($lang).'</option>';
        return $html.'</select></label>'.($row && !$row->notation?'<p>'.D::label('legacy').'</p>':'')
            .'<label class="d-block mb-3">'.$moves.'<textarea name="opening_moves" class="form-control" rows="4" required maxlength="2000" spellcheck="false"'.$readonly.'>'.S::h($row->moves??'').'</textarea></label>'
            .$back.($preview?'':' <button class="btn btn-primary" data-book-save>'.D::label($mode==='edit'?'save':'add').'</button>')
            .'</div><div class="col-lg-6"><p role="status" class="text-break"></p><div data-diagram role="img"></div>'
            .'<button type="button" class="btn btn-secondary mt-2" data-flip>'.D::label('flip').'</button>'
            .'<p class="text-break mt-2" data-fen></p></div></form></section>';
    }
}
