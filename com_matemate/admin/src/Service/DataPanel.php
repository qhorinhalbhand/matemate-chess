<?php
namespace MateMate\Component\MateMate\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\{Archive, ArchiveZip, PlayerTransfer, Rights};

final class DataPanel
{
    private const SESSION = 'com_matemate.archive.preview';
    private const ACL = [
        'create'=>'M02','download'=>'M03','verify'=>'M04','upload'=>'M05',
        'preview'=>'M06','restore'=>'M06','delete'=>'M07',
        'selected'=>'L01','all'=>'L02','import'=>'L03','apply'=>'L03',
    ];

    public static function visible(object $user): bool
    {
        foreach (['M01','M02','M05','M10','L01','L02','L03','L12'] as $right) {
            if (Rights::allows($user,$right,['import'=>'player'])) return true;
        }
        return false;
    }

    private static function upload(object $input): string
    {
        $file = $input->files->get('archive');
        ArchiveZip::check(is_array($file) && $file['error']===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
            && filesize($file['tmp_name'])<=ArchiveZip::LIMIT);
        return file_get_contents($file['tmp_name']);
    }

    /** Invoked by DisplayController after Joomla management, token and write-lock checks. */
    public static function execute(object $db, string $op): ?string
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $session = $app->getSession();
        $input = $app->getInput();
        $post = $input->post;
        $id = $post->getInt('copy',0);
        ArchiveZip::check(isset(self::ACL[$op]) && Rights::allows($user,self::ACL[$op]));
        if (in_array($op,['download','all','selected','delete','restore','apply'],true)) {
            ArchiveZip::check($post->getInt('confirm')===1);
        }
        $bytes = null;
        switch ($op) {
            case 'create':
                Archive::checkpoint($db);
                break;
            case 'upload':
                ArchiveZip::check(count(Archive::history($db))<10);
                Archive::store($db,self::upload($input));
                break;
            case 'delete':
                Archive::remove($db,$id);
                break;
            case 'verify':
            case 'download':
                $saved = Archive::load($db,$id);
                Archive::inspect($db,$saved);
                if ($op==='download') $bytes = $saved;
                break;
            case 'selected':
            case 'all':
                $ids = $op==='all' ? null : array_map('intval',explode(',',$post->getString('players')));
                $data = PlayerTransfer::select(Archive::rows($db,PlayerTransfer::TABLES),$ids);
                $bytes = ArchiveZip::write($data,'players');
                break;
            case 'preview':
            case 'restore':
            case 'import':
            case 'apply':
                $players = in_array($op,['import','apply'],true);
                $payload = $players ? self::upload($input) : Archive::load($db,$id);
                $data = $players ? ArchiveZip::read($payload,'players') : Archive::inspect($db,$payload);
                $local = Archive::rows($db,$players ? PlayerTransfer::TABLES : Archive::TABLES);
                $summary = array_map('count',$data);
                if ($players) $summary['+'] = count(PlayerTransfer::plan($local,$data));
                $preview = [
                    'actor'=>(int)$user->id,'op'=>$players?'apply':'restore','copy'=>$id,
                    'digest'=>hash('sha256',$payload),'state'=>hash('sha256',serialize($local)),
                    'summary'=>$summary,
                ];
                if ($op==='preview' || $op==='import') {
                    $session->set(self::SESSION,$preview+['expires'=>time()+600]);
                    break;
                }
                $stored = $session->get(self::SESSION,[]);
                $session->remove(self::SESSION);
                ArchiveZip::check(($stored['expires']??0)>=time() && $stored===$preview+['expires'=>$stored['expires']]
                    && $post->getString('digest')===$preview['digest']);
                if ($players) PlayerTransfer::apply($db,$data,$preview['state']);
                else Archive::restore($db,$data,$preview['state']);
                break;
        }
        $db->setQuery('INSERT INTO #__matemate_archive_log (created,actor,operation) VALUES (UTC_TIMESTAMP(),'
            .(int)$user->id.','.$db->quote($op).')')->execute();
        return $bytes;
    }

    private static function form(object $user, string $op, int $id=0, string $digest=''): string
    {
        if (!Rights::allows($user,self::ACL[$op])) return '';
        $label = Text::_('COM_MATEMATE_DATA_'.strtoupper($op));
        $html = '<form class="my-2" method="post" enctype="multipart/form-data">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="return_view" value="data"><input type="hidden" name="copy" value="'.$id.'">'
            .'<input type="hidden" name="digest" value="'.$digest.'">';
        if (in_array($op,['upload','import','apply'],true)) {
            $html .= '<label>'.$label.' <input type="file" name="archive" accept=".zip" required></label> ';
        }
        if ($op==='selected') $html .= '<label>'.$label.' <input name="players" placeholder="4,7,11" required></label> ';
        if (in_array($op,['download','all','selected','delete','restore','apply'],true)) {
            $html .= '<label><input type="checkbox" required name="confirm" value="1"> '.Text::_('COM_MATEMATE_DATA_CONFIRM').'</label> ';
        }
        return $html.'<button type="submit" class="btn btn-primary" name="matemate_task" value="data_'.$op.'">'.$label.'</button></form>';
    }

    public static function render(object $db): string
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        if (!self::visible($user)) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        $html = '<p class="alert alert-warning">'.Text::_('COM_MATEMATE_DATA_WARNING').'</p>';
        $preview = $app->getSession()->get(self::SESSION,[]);
        if (($preview['expires']??0)>=time() && $preview['actor']===(int)$user->id && Rights::allows($user,self::ACL[$preview['op']])) {
            $html .= '<section><h3>'.Text::_('COM_MATEMATE_DATA_SUMMARY').'</h3><ul>';
            foreach ($preview['summary'] as $table=>$count) $html .= '<li>'.$table.' · '.$count.'</li>';
            $html .= '</ul>'.self::form($user,$preview['op'],$preview['copy'],$preview['digest']).'</section>';
        }
        foreach (['selected','all','import','create','upload'] as $op) $html .= self::form($user,$op);
        if (Rights::allows($user,'M01')) {
            foreach (Archive::history($db) as $id=>$item) {
                $html .= '<details><summary>#'.(int)$id.' · '.htmlspecialchars($item['created']).' UTC · '.(int)$item['bytes'].' B</summary>';
                foreach (['verify','download','preview','delete'] as $op) $html .= self::form($user,$op,(int)$id);
                $html .= '</details>';
            }
        }
        $logs = [];
        if (Rights::allows($user,'M10')) $logs = ['create','upload','verify','download','preview','restore','delete'];
        if (Rights::allows($user,'L12',['import'=>'player'])) {
            array_push($logs,'apply','import');
            if (Rights::allows($user,'L12')) array_push($logs,'selected','all');
        }
        if ($logs) {
            $html .= '<h3>'.Text::_('COM_MATEMATE_DATA_LOG').'</h3><ol>';
            $where = implode(',',array_map([$db,'quote'],$logs));
            foreach ($db->setQuery("SELECT * FROM #__matemate_archive_log WHERE operation IN ($where) ORDER BY id DESC",0,50)->loadAssocList() as $row) {
                $html .= '<li>'.htmlspecialchars($row['created']).' UTC · #'.(int)$row['actor'].' · '.Text::_('COM_MATEMATE_DATA_'.strtoupper($row['operation'])).'</li>';
            }
            $html .= '</ol>';
        }
        return $html;
    }
}
