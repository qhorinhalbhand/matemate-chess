<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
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
        return S::db()->setQuery('SELECT id,name,moves FROM #__matemate_openings ORDER BY name,id')->loadObjectList();
    }

    public static function save(int $id, string $name, string $moves): void
    {
        $row = (object)['name'=>EventDetails::plain($name,160),'moves'=>EventDetails::plain($moves,2000)];
        if (!$row->name || !$row->moves || $id<0) throw new \InvalidArgumentException(Text::_('COM_MATEMATE_OPENING_INVALID'));
        if (!$id) {
            S::db()->insertObject('#__matemate_openings',$row,'id');
            return;
        }
        $row->id = $id;
        S::db()->updateObject('#__matemate_openings',$row,'id');
    }

    public static function remove(int $id): void
    {
        if ($id<1) throw new \InvalidArgumentException(Text::_('COM_MATEMATE_OPENING_INVALID'));
        S::db()->setQuery('DELETE FROM #__matemate_openings WHERE id='.$id)->execute();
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
        $html='<details open class="card card-body mb-3"><summary>'.Text::_('COM_MATEMATE_OPENINGS').'</summary>';
        $items=self::all();
        array_unshift($items,(object)['id'=>0,'name'=>'','moves'=>'']);
        foreach ($items as $row) {
            $id=(int)$row->id;
            $hidden='<input type="hidden" name="id" value="'.$id.'">';
            if (TournamentRules::canAdminTask($user,'save_opening',$id)) {
                $html.='<form method="post" class="my-2">'.$form('save_opening').$hidden
                    .'<label class="d-block">'.Text::_('COM_MATEMATE_OPENING_NAME').'<input class="form-control" required name="opening_name" maxlength="160" value="'.S::h($row->name).'"></label>'
                    .'<label class="d-block">'.Text::_('COM_MATEMATE_OPENING_MOVES').'<input class="form-control" required name="opening_moves" maxlength="2000" value="'.S::h($row->moves).'"></label>'
                    .'<button class="btn btn-primary mt-2">'.Text::_($id?'JSAVE':'JNEW').'</button></form>';
            } elseif ($id) {
                $html.='<p>'.S::h($row->name.' · '.$row->moves).'</p>';
            }
            if ($id && TournamentRules::canAdminTask($user,'delete_opening')) {
                $html.='<form method="post">'.$form('delete_opening').$hidden
                    .'<button class="btn btn-outline-danger btn-sm" onclick="return confirm(this.textContent+\'?\')">'.Text::_('JDELETE').'</button></form>';
            }
        }
        return $html.'</details>';
    }
}
