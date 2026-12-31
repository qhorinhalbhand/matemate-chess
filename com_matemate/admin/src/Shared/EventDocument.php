<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** One document per owning entity. No web directory or user-supplied path. */
final class EventDocument
{
    private const TABLE='#__matemate_event_documents';

    public static function migrate(object $db): void
    {
        $db->setQuery('CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tournament_id INT UNSIGNED NULL UNIQUE, calendar_id INT UNSIGNED NULL UNIQUE,
            label VARCHAR(120) NOT NULL, url TEXT NOT NULL, bytes INT UNSIGNED NOT NULL,
            token CHAR(32) NOT NULL, content LONGTEXT CHARACTER SET ascii NOT NULL,
            FOREIGN KEY (tournament_id) REFERENCES #__matemate_tournaments(id) ON DELETE CASCADE,
            FOREIGN KEY (calendar_id) REFERENCES #__matemate_calendar(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
    }

    private static function limit(): int
    {
        $limit=max(1,min(32,(int)ComponentHelper::getParams('com_matemate')->get('pdf_mb',10)))*1048576;
        foreach (['upload_max_filesize','post_max_size'] as $name) {
            $server=ini_parse_quantity(ini_get($name));
            if ($server>0) $limit=min($limit,$server);
        }
        return $limit;
    }

    public static function valid(string $pdf,int $limit): bool
    {
        if (strlen($pdf)>$limit || !preg_match('/\A%PDF-(?:1\.[0-7]|2\.0)\s/',$pdf)
            || !preg_match('/startxref\s+(\d+)\s+%%EOF\s*\z/',substr($pdf,-1024),$m)
            || (int)$m[1]>=strlen($pdf) || !preg_match('/^(xref\b|\d+\s+\d+\s+obj\b)/',substr($pdf,(int)$m[1],40))
            || !str_contains($pdf,'endobj') || !str_contains($pdf,'/Root')
            || preg_match('~<\?(?:php|=)|/(?:JS|JavaScript|Launch|EmbeddedFile|OpenAction|RichMedia|AA)\b~i',$pdf)!==0) return false;
        return !class_exists(\finfo::class) || (new \finfo(FILEINFO_MIME_TYPE))->buffer($pdf)==='application/pdf';
    }

    public static function external(string $url): bool
    {
        return strlen($url)<=2048 && filter_var($url,FILTER_VALIDATE_URL) && str_starts_with($url,'https://')
            && !isset(parse_url($url)['user']) && str_ends_with(strtolower((string)parse_url($url,PHP_URL_PATH)),'.pdf');
    }

    private static function check(bool $valid): void
    {
        if (!$valid) throw new \DomainException(Text::_('COM_MATEMATE_PDF_INVALID'));
    }

    private static function owner(string $kind,int $id): string
    {
        self::check($id>0 && in_array($kind,['calendar','tournament'],true));
        return $kind.'_id='.$id;
    }

    private static ?array $metadata=null;

    private static function find(string $kind,int $id): ?object
    {
        if (!$id) return null;
        if (self::$metadata===null) {
            self::$metadata=[];
            $sql='SELECT tournament_id,calendar_id,label,url,bytes,token FROM '.self::TABLE;
            foreach (S::db()->setQuery($sql)->loadObjectList() as $row) {
                if ($row->tournament_id) self::$metadata['tournament'][$row->tournament_id]=$row;
                else self::$metadata['calendar'][$row->calendar_id]=$row;
            }
        }
        return self::$metadata[$kind][$id]??null;
    }

    public static function fields(string $kind,int $id): string
    {
        $old=self::find($kind,$id);
        $name=S::h($old->label??'');
        $url=S::h($old->url??'');
        return '<fieldset><legend>'.Text::_('COM_MATEMATE_PDF_TITLE').' · PDF · '.round(self::limit()/1048576,1).' MB</legend>'
            .'<input type="hidden" name="pdf_revision" value="'.S::h($old->token??'').'">'
            .'<label>'.Text::_('COM_MATEMATE_PDF_LABEL').'<input class="form-control" name="pdf_label" maxlength="120" value="'.$name.'"></label>'
            .'<label>PDF<input class="form-control" type="file" name="mm_pdf" accept="application/pdf,.pdf"></label>'
            .'<label>HTTPS · PDF URL<input class="form-control" type="url" name="pdf_url" value="'.$url.'"></label>'
            .($old?'<p>'.($old->bytes?ceil($old->bytes/1024).' KiB':'').'</p><label><input type="checkbox" name="pdf_remove" value="1"> '.Text::_('COM_MATEMATE_PDF_REMOVE').'</label>':'').'</fieldset>';
    }

    /** Caller holds the owner write lock and has validated the action's token and ACL. */
    public static function save(string $kind,int $id,object $post,bool $allowed=true): void
    {
        $revision=$post->get('pdf_revision',null,'raw');
        if ($revision===null) return;
        $db=S::db();
        $where=self::owner($kind,$id);
        $old=$db->setQuery('SELECT id,token,url,label,bytes FROM '.self::TABLE.' WHERE '.$where.' FOR UPDATE')->loadObject();
        self::check(is_string($revision) && hash_equals($old->token??'',$revision));
        if ($post->getInt('pdf_remove')) {
            self::check($allowed);
            $db->setQuery('DELETE FROM '.self::TABLE.' WHERE '.$where)->execute();
            self::$metadata=null;
            return;
        }
        $file=Factory::getApplication()->getInput()->files->get('mm_pdf',null,'array');
        $url=trim($post->getString('pdf_url',''));
        $label=trim($post->getString('pdf_label',''));
        self::check(mb_strlen($label)<=120);
        $upload=($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
        if (!$old && !$upload && $url==='') return;
        if (!$upload && $old && $old->url===$url && $old->label===$label) return;
        self::check($allowed);
        $row=(object)['label'=>$label,'url'=>$url,'token'=>bin2hex(random_bytes(16))];
        if ($upload) {
            self::check($url==='' && $file['error']===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
                && strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))==='pdf' && filesize($file['tmp_name'])<=self::limit());
            $pdf=file_get_contents($file['tmp_name']);
            self::check(is_string($pdf) && self::valid($pdf,self::limit()));
            $row->bytes=strlen($pdf);
            $row->content=base64_encode($pdf);
        } elseif ($url!=='') {
            self::check(self::external($url));
            $row->bytes=0;
            $row->content='';
        } else self::check(!empty($old->bytes));
        if ($old) {
            $row->id=$old->id;
            $db->updateObject(self::TABLE,$row,'id');
        } else {
            $row->{$kind.'_id'}=$id;
            $db->insertObject(self::TABLE,$row,'id');
        }
        // Reject an oversized aggregate before the owning transaction commits.
        if ($upload) {
            $total=(int)$db->setQuery('SELECT SUM(LENGTH(content)) FROM '.self::TABLE)->loadResult();
            self::check($total<ArchiveZip::SNAPSHOT_LIMIT);
            Archive::validateCapacity($db);
        }
        self::$metadata=null;
    }

    public static function link(string $kind,int $id,string $escapedUrl,bool $icon=false): string
    {
        $row=self::find($kind,$id);
        if (!$row) return '';
        $url=$row->url!==''?(self::external($row->url)?S::h($row->url):''):$escapedUrl;
        if (!$url) return '';
        $title=S::h($row->label?:Text::_('COM_MATEMATE_PDF_TITLE'));
        return '<a rel="noreferrer" class="mm-document" href="'.$url.'" aria-label="'.$title.'">📎'
            .($icon?'':' '.$title.' · PDF'.($row->bytes?' · '.ceil($row->bytes/1024).' KiB':'')).'</a>';
    }

    /** Only after resolving the public event using its original visibility rules. */
    public static function send(string $kind,int $id): never
    {
        $row=S::db()->setQuery('SELECT content,token,bytes FROM '.self::TABLE.' WHERE '.self::owner($kind,$id))->loadObject();
        $pdf=base64_decode($row->content??'',true);
        if (!$pdf || strlen($pdf)!==(int)$row->bytes || !self::valid($pdf,33554432)) throw new \RuntimeException('404',404);
        $app=Factory::getApplication();
        $app->setHeader('Content-Type','application/pdf',true);
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->setHeader('X-Content-Type-Options','nosniff',true);
        $app->setHeader('Content-Disposition','attachment; filename="'.bin2hex(random_bytes(12)).'.pdf"',true);
        $app->sendHeaders();
        echo $pdf;
        $app->close();
        exit;
    }
}
