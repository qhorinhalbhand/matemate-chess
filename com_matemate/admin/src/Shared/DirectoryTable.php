<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

final class DirectoryTable
{
    public static function label(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_BOOK_'.strtoupper($key)));
    }

    public static function link(string $url,string $label,string $style='secondary'): string
    {
        return '<a class="btn btn-'.$style.'" href="'.S::h($url).'">'.$label.'</a>';
    }

    public static function start(array $headings,string $search,string $new): string
    {
        $html='<div data-mm-list><div class="d-flex flex-wrap gap-2 align-items-end mb-3">'
            .'<label class="flex-grow-1">'.$search.'<input type="search" class="form-control" data-mm-search></label>'
            .'<label>'.self::label('size').'<select class="form-select" data-mm-size>';
        foreach ([10,25,50,100] as $n) $html.='<option>'.$n.'</option>';
        $html.='</select></label>'.$new.'</div><div class="table-responsive"><table class="table align-middle text-break"><thead><tr>';
        foreach ($headings as $i=>$text) {
            $html.='<th scope="col"><button class="btn btn-secondary" type="button" data-mm-sort="'.$i.'">'.$text.'</button></th>';
        }
        return $html.'<th scope="col">'.self::label('actions').'</th></tr></thead><tbody>';
    }

    public static function end(bool $empty,string $label): string
    {
        return '</tbody></table></div>'.($empty?'<p>'.$label.'</p>':'').'<div data-mm-pages></div></div>';
    }

    public static function confirm(string $form,object $row,string $effect,string $back): string
    {
        return '<form method="post" class="text-break">'.$form.'<input type="hidden" name="id" value="'.(int)$row->id.'">'
            .'<input type="hidden" name="confirm_name" value="'.S::h($row->name).'"><h3>'.self::label('delete').' · '.S::h($row->name).'</h3>'
            .'<p>'.$effect.'</p>'.$back.' <button class="btn btn-danger">'.self::label('delete').'</button></form>';
    }
}
