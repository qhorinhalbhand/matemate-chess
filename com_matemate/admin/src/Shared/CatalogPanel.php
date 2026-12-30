<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

require_once __DIR__.'/CatalogService.php';
require_once __DIR__.'/TournamentRules.php';

final class CatalogPanel
{
    private const URLS = [
        'dsb'=>'https://www.schachbund.de/download-dwz-daten.html?file=files%2Fwertungsportal%2Fdownloads%2Fexport%2Fcsv%2FLV-0-csv.zip',
        'fide'=>'https://ratings.fide.com/download/players_list_xml.zip',
    ];

    private static function allowed(object $user): bool
    {
        if (!TournamentRules::canManagePlayers($user)) return false;
        foreach (['B16','B14','B15','B17','B18'] as $code) {
            if (Rights::allows($user,$code)) return true;
        }
        return false;
    }

    private static function permits(object $user, array $codes): bool
    {
        foreach ($codes as $code) if (!Rights::allows($user,$code)) return false;
        return true;
    }

    private const READ = ['B02','B03','B04','B05','B20'];
    private const REVIEW = [...self::READ,'B07','B11','B16'];

    private const MERGE = [...self::READ,'B13','B14','B15','B19'];

    private static function duplicates(int $keep,int $remove): string
    {
        $html='<details class="my-3"'.($remove?' open':'').'><summary>'.self::t('MERGE').'</summary>'
            .'<form method="get" action="index.php"><input type="hidden" name="option" value="com_matemate">'
            .'<input type="hidden" name="view" value="players"><input type="hidden" name="id" value="'.$keep.'">'
            .'<label>'.self::t('DUPLICATE').' <input type="number" min="1" name="duplicate" required></label> '
            .'<button class="btn btn-secondary">'.self::t('COMPARE').'</button></form>';
        if (!$remove) return $html.'</details>';
        $pair=CatalogService::compare($keep,$remove);
        if (!$pair) return $html.'<p>'.self::t('CONFLICT').'</p></details>';
        $html.='<p>'.self::t('MERGE_NOTE').'</p>';
        foreach ([$keep,$remove] as $id) {
            $player=$pair['players'][$id];
            $values=[];
            foreach (['first_name','last_name','nickname','club','birth_date','birth_year','active','public_visibility','gender','age_prizes','dwz','elo','rapid_elo','blitz_elo','tandem_elo','chess960_elo'] as $key) {
                $values[]=$key.'='.($player->$key ?? '–');
            }
            foreach ($pair['links'] as $link) if ((int)$link->player_id===$id) $values[]=$link->source.'='.$link->external_id;
            $html.='<p><strong>#'.$id.'</strong> '.MateMateService::h(implode(' · ',$values)).'</p>';
        }
        return $html.'<form method="post">'.self::fields($keep)
            .'<input type="hidden" name="duplicate" value="'.$remove.'"><input type="hidden" name="digest" value="'.$pair['digest'].'">'
            .'<label><input type="checkbox" required name="catalog_confirm" value="1"> '.self::t('REVIEW').'</label> '
            .'<button class="btn btn-danger" name="matemate_task" value="catalog_merge">'.self::t('MERGE').'</button></form></details>';
    }

    private static function preview(): string
    {
        $html='<form method="post">'.self::fields(0).'<p>'.self::t('SELECT_FIELDS').'</p>';
        $count=$players=0;
        foreach (CatalogService::review() as $id=>$item) {
            if (!$item['linked']) continue;
            $p=$item['p'];
            $html.='<fieldset class="border-top py-2"><legend class="h6">'.MateMateService::h($p->first_name.' '.$p->last_name).' #'.$id.'</legend>';
            foreach ($item['status'] as $source=>$state) {
                $html.='<div>'.strtoupper($source).' '.MateMateService::h($item['linked'][$source]->external_id ?? '–').' · '.PlayerProfile::label($state).'</div>';
            }
            if (!empty($item['linked']['dsb']->fide_id) && !isset($item['linked']['fide'])) {
                $suggestion=$item['linked']['dsb']->fide_id;
                $html.='<a href="index.php?option=com_matemate&amp;view=players&amp;id='.$id.'&amp;catalog_q='.rawurlencode($suggestion).'">'
                    .self::t('FIND').' FIDE '.MateMateService::h($suggestion).'</a>';
            }
            if ($item['changes']) ++$players;
            foreach ($item['changes'] as $key=>$value) {
                ++$count;
                [$source,$field]=explode('.',$key);
                $html.='<label class="d-block"><input type="checkbox" name="choices[]" value="'.$id.':'.$item['digest'].':'.$key.'"> '
                    .strtoupper($source).' '.PlayerProfile::label($field).' · '.MateMateService::h((string)($p->$field ?: '–')).' → '
                    .MateMateService::h((string)$value).'</label>';
            }
            if ($item['uncertain']) $html.='<p>'.self::t('UNCERTAIN').' '.implode(', ',$item['uncertain']).'</p>';
            $html.='</fieldset>';
        }
        $html.='<p>'.Text::sprintf('COM_MATEMATE_CATALOG_SUMMARY',$players,$count).'</p>';
        if ($count) $html.='<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('REVIEW').'</label> '
            .'<button class="btn btn-primary" name="matemate_task" value="catalog_refresh">'.self::t('UPDATE').'</button>';
        return $html.'</form>';
    }

    private static function t(string $key): string
    {
        return Text::_('COM_MATEMATE_CATALOG_'.$key);
    }

    private static function import(string $source, string $path, string $country): string
    {
        $count = CatalogService::replace($source, $path, $country, $skipped);
        return self::t('OK').' ('.$count.')'.($skipped ? ' · '.self::t('SKIPPED').' '.$skipped : '');
    }

    private static function download(string $source, string $country): string
    {
        $file = tmpfile();
        if (!$file || !function_exists('curl_init')) throw new DomainException('COM_MATEMATE_CATALOG_STAGE_DOWNLOAD');
        try {
            $curl = curl_init(self::URLS[$source]);
            curl_setopt_array($curl, [
                CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT=>15, CURLOPT_TIMEOUT=>180, CURLOPT_FAILONERROR=>true,
                CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_WRITEFUNCTION=>static function ($handle, string $chunk) use ($file): int {
                    if (ftell($file) + strlen($chunk) > CatalogParser::ZIP_LIMIT) return 0;
                    return (int)fwrite($file, $chunk);
                },
            ]);
            if (class_exists(\Composer\CaBundle\CaBundle::class) && !ini_get('curl.cainfo')) {
                $certs = \Composer\CaBundle\CaBundle::getSystemCaRootBundlePath();
                curl_setopt($curl, is_dir($certs) ? CURLOPT_CAPATH : CURLOPT_CAINFO, $certs);
            }
            if (!curl_exec($curl) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200
                || !rewind($file) || fread($file, 2) !== 'PK') throw new DomainException('COM_MATEMATE_CATALOG_STAGE_DOWNLOAD');
            return self::import($source, stream_get_meta_data($file)['uri'], $country);
        } finally {
            fclose($file);
        }
    }

    /** Called by the administrator controller after its POST token check. */
    public static function execute(object $user, object $input): string
    {
        if (!self::allowed($user)) throw new DomainException('COM_MATEMATE_CATALOG_DENIED');
        try {
            $post = $input->post;
            $task = $post->getCmd('matemate_task', '');
            $codes = match ($task) {
                'catalog_refresh' => self::REVIEW,
                'catalog_merge' => self::MERGE,
                'catalog_create' => [...self::READ,'B06','B14','B17'],
                'catalog_club' => [...self::READ,'B06','B14','B18'],
                'catalog_link' => [...self::READ,'B14'],
                'catalog_unlink' => [...self::READ,'B15'],
                default => ['B16'],
            };
            if (!self::permits($user,$codes)) throw new DomainException('COM_MATEMATE_CATALOG_DENIED');
            $source = $post->getCmd('catalog_source', '');
            if ($post->getInt('catalog_confirm') !== 1 || (!in_array($task,['catalog_refresh','catalog_merge'],true) && !isset(self::URLS[$source]))) {
                throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
            }
            $country = $source === 'fide' ? strtoupper(trim($post->getString('catalog_country', ''))) : '';
            if ($country !== '' && !preg_match('/^[A-Z]{3}$/D', $country)) {
                throw new DomainException('COM_MATEMATE_CATALOG_STAGE_COUNTRY');
            }
            if (in_array($task, ['catalog_download','catalog_upload','catalog_refresh','catalog_club'], true) && function_exists('set_time_limit')) {
                // Both official feeds can exceed a normal page request's CPU budget.
                $timeout = (int)ini_get('max_execution_time');
                if ($timeout > 0 && $timeout < 900) set_time_limit(900);
            }
            $player = $post->getInt('return_id');
            $id = $post->getString('external_id', '');
            switch ($task) {
                case 'catalog_merge':
                    CatalogService::merge($player,$post->getInt('duplicate'),$post->getCmd('digest',''));
                    break;
                case 'catalog_refresh':
                    $selection=$digests=[];
                    foreach ($post->get('choices',[],'array') as $choice) {
                        if (!preg_match('/^([1-9][0-9]*):([a-f0-9]{64}):([a-z._]+)$/D',$choice,$m)) {
                            throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
                        }
                        $selection[$m[1]][]=$m[3];
                        $digests[$m[1]]=$m[2];
                    }
                    return self::t('CHANGED').' '.CatalogService::applySelection($selection,$digests);
                case 'catalog_download':
                    return self::download($source, $country);
                case 'catalog_upload':
                    $upload = $input->files->get('catalog_file');
                    if (in_array($upload['error']??null,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)) {
                        throw new DomainException('COM_MATEMATE_CATALOG_UPLOAD_SIZE');
                    }
                    $suffix = $source === 'dsb' ? 'csv' : 'xml';
                    if (!is_array($upload) || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])
                        || !in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), [$suffix, 'zip'], true)) {
                        throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
                    }
                    return self::import($source, $upload['tmp_name'], $country);
                case 'catalog_clear':
                    CatalogService::clear($source);
                    break;
                case 'catalog_club':
                    if (!Rights::sport($user,'core.create')) throw new DomainException('COM_MATEMATE_CATALOG_DENIED');
                    $club = self::decodeClub($post->getCmd('club_key',''));
                    if (!$club) throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
                    $ids = $post->getString('club_ids','');
                    $selection = $ids !== '' ? explode(',', $ids) : $post->get('club_member', [], 'array');
                    require_once __DIR__.'/Archive.php';
                    Archive::automatic(MateMateService::db(),'club');
                    $counts = CatalogService::importClub($source,$club,$post->getCmd('digest',''),$selection,
                        false);
                    return Text::sprintf('COM_MATEMATE_CATALOG_CLUB_REPORT',...$counts);
                case 'catalog_create':
                    if (!Rights::sport($user,'core.create')) throw new DomainException('COM_MATEMATE_CATALOG_DENIED');
                    $created = CatalogService::create($source, $id, $post->getCmd('digest'), $post->getString('first_name'), $post->getString('last_name'));
                    $post->set('return_id', $created);
                    break;
                case 'catalog_link':
                    CatalogService::link($player, $source, $id, false, $post->getCmd('digest', ''));
                    break;
                case 'catalog_unlink':
                    CatalogService::unlink($player, $source, $id);
                    break;
                default:
                    throw new DomainException('COM_MATEMATE_CATALOG_INVALID');
            }
            return self::t('OK');
        } catch (\Throwable $e) {
            $key = $e->getMessage();
            throw new DomainException(in_array($key, ['COM_MATEMATE_CATALOG_UPLOAD_SIZE','COM_MATEMATE_CATALOG_INVALID','COM_MATEMATE_CATALOG_CONFLICT','COM_MATEMATE_CATALOG_DENIED',
                'COM_MATEMATE_CATALOG_STAGE_COUNTRY','COM_MATEMATE_CATALOG_STAGE_XML','COM_MATEMATE_CATALOG_STAGE_ROWS',
                'COM_MATEMATE_CATALOG_STAGE_ID','COM_MATEMATE_CATALOG_STAGE_DOWNLOAD','COM_MATEMATE_CATALOG_STAGE_UNPACK','COM_MATEMATE_CATALOG_STAGE_READ','COM_MATEMATE_CATALOG_STAGE_STORE'], true)
                ? Text::_($key) : self::t('ERROR'));
        }
    }

    private static function fields(int $player): string
    {
        return HTMLHelper::_('form.token').'<input type="hidden" name="return_view" value="players">'
            .'<input type="hidden" name="return_id" value="'.$player.'">';
    }

    private static function result(object $user, object $row, ?object $profile, bool $linked, bool $canCreate): string
    {
        $player = (int)($profile->id ?? 0);
        $source = MateMateService::h($row->source);
        $id = MateMateService::h($row->external_id);
        $html = '<div class="border-top py-2"><strong>'.strtoupper($source).' '.$id.' · '
            .($row->name === null ? self::t('MISSING') : MateMateService::h($row->name)).'</strong>';
        if ($row->name !== null) {
            $birth = $row->birth_date ?: ((int)$row->birth_year ?: '–');
            if ($profile && !$row->birth_date && $profile->birth_date) $birth = self::t('KEEP');
            $html .= '<div>'.self::t('CLUB').' '.MateMateService::h($row->club ?: ($profile ? self::t('KEEP') : '–'))
                .' · '.self::t('BIRTH').' '.MateMateService::h((string)$birth).'</div>';
        }
        $fields = self::fields($player).'<input type="hidden" name="catalog_source" value="'.$source.'">'
            .'<input type="hidden" name="external_id" value="'.$id.'">';
        $owner = (int)($row->player_id ?? 0);
        if ($owner && $owner !== $player) {
            return $html.' <a href="index.php?option=com_matemate&amp;view=players&amp;id='.$owner.'">'.self::t('OPEN').' #'.$owner.'</a></div>';
        }
        if ($row->name !== null && CatalogService::personalId($source, $row->external_id)) {
            $labels = ['dwz'=>'DWZ','elo'=>'Standard','rapid_elo'=>'Rapid','blitz_elo'=>'Blitz'];
            $html .= '<div>';
            foreach ($profile ? CatalogService::ratingFields($source) : array_keys($labels) as $field) {
                $value = (int)$row->$field;
                $html .= $labels[$field].' '.($profile ? ((int)$profile->$field ?: '–').' → ' : '')
                    .($value ?: ($profile ? self::t('KEEP') : '–')).' &nbsp; ';
            }
            $html .= '</div>';
            $digest = '<input type="hidden" name="digest" value="'.CatalogService::digest($row,$profile).'">';
            if ($profile && !$linked && Rights::allows($user,'B14')) {
                $html .= '<form method="post">'.$fields.$digest
                    .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('REVIEW').'</label> '
                    .'<button class="btn btn-sm btn-primary" name="matemate_task" value="catalog_link">'.self::t($linked ? 'UPDATE' : 'LINK').'</button></form>';
            } elseif (!$profile && $canCreate) {
                $html .= '<form method="post">'.$fields.$digest
                    .'<label>'.self::t('FIRST').' <input name="first_name" value="'.MateMateService::h($row->first_name).'" maxlength="120" required></label> '
                    .'<label>'.self::t('LAST').' <input name="last_name" value="'.MateMateService::h($row->last_name).'" maxlength="120" required></label> '
                    .'<span>'.MateMateService::h($row->gender).'</span> '
                    .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('REVIEW').'</label> '
                    .'<button class="btn btn-sm btn-primary" name="matemate_task" value="catalog_create">'.self::t('CREATE').'</button></form>';
            }
        }
        if ($linked && Rights::allows($user,'B15')) $html .= '<form method="post">'.$fields.'<input type="hidden" name="catalog_confirm" value="1">'
            .'<button class="btn btn-sm btn-outline-danger" name="matemate_task" value="catalog_unlink">'.self::t('UNLINK').'</button></form>';
        return $html.'</div>';
    }

    private static function decodeClub(string $key): ?object
    {
        if ($key === '' || strlen($key)>1200) return null;
        $pair = json_decode((string)base64_decode(strtr($key,'-_','+/'),true),true,3);
        if (!is_string($pair[0] ?? null) || !is_string($pair[1] ?? null)
            || strlen($pair[0])>24 || mb_strlen($pair[1])>190) return null;
        return (object)['club_id'=>$pair[0],'club'=>$pair[1]];
    }

    private static function clubPanel(object $input): string
    {
        $source = $input->getCmd('club_source','dsb')==='fide' ? 'fide' : 'dsb';
        $query = trim($input->getString('club_search',''));
        $key = $input->getCmd('club_key','');
        $get = '<form method="get" action="index.php" class="mb-2"><input type="hidden" name="option" value="com_matemate">'
            .'<input type="hidden" name="view" value="players">';
        $html = '<h3 class="h6">'.self::t('CLUB_TITLE').'</h3>'.$get
            .'<label>'.self::t('SOURCE').' <select name="club_source"><option value="dsb">DSB</option>'
            .'<option value="fide"'.($source==='fide'?' selected':'').'>FIDE</option></select></label> '
            .'<label>'.self::t('CLUB_SEARCH').' <input name="club_search" maxlength="190" value="'.MateMateService::h($query).'" required></label> '
            .'<button class="btn btn-primary">'.self::t('CLUB_FIND').'</button></form>';
        if ($query !== '') {
            $clubs = CatalogService::clubs($source,$query);
            if (!$clubs) return $html.'<p>'.self::t('EMPTY').'</p>';
            if (count($clubs)>100) $html .= '<p>'.self::t('CLUB_LIMIT').'</p>';
            $html .= $get.'<input type="hidden" name="club_source" value="'.$source.'">';
            foreach (array_slice($clubs,0,100) as $club) {
                $value = rtrim(strtr(base64_encode(json_encode([$club->club_id,$club->club],JSON_UNESCAPED_UNICODE)),'+/','-_'),'=');
                $html .= '<button class="btn btn-outline-primary m-1" name="club_key" value="'.$value.'">'
                    .MateMateService::h(trim($club->club.' '.$club->club_id)).'</button>';
            }
            return $html.'</form>';
        }
        if (!($club = self::decodeClub($key))) return $html;
        $rows = CatalogService::members($source,$club);
        if (!$rows) return $html.'<p>'.self::t('EMPTY').'</p>';
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.clubs','com_matemate/clubs.js',['version'=>'auto'],['defer'=>true]
        );
        $html .= '<form method="post" class="mb-3" data-club-import>'.self::fields(0)
            .'<input type="hidden" name="catalog_source" value="'.$source.'">'
            .'<input type="hidden" name="club_key" value="'.MateMateService::h($key).'">'
            .'<input type="hidden" name="digest" value="'.CatalogService::clubDigest($rows).'">'
            .'<input type="hidden" name="club_ids" value="">'
            .'<strong>'.MateMateService::h(trim(strtoupper($source).' '.$club->club.' '.$club->club_id)).' · '
            .self::t('CLUB_COUNT').' '.count($rows).'</strong><p>'.self::t('CLUB_NOTE').'</p>'
            .'<button type="button" class="btn btn-sm btn-secondary" data-select="all">'.self::t('CLUB_ALL').'</button> '
            .'<button type="button" class="btn btn-sm btn-secondary" data-select="none">'.self::t('CLUB_NONE').'</button>'
            .'<div class="overflow-auto my-2" style="max-height:45vh">';
        foreach ($rows as $row) {
            $html .= '<label class="d-block border-bottom py-1"><input type="checkbox" name="club_member[]" value="'
                .MateMateService::h($row->external_id).'"> '.MateMateService::h($row->name.' · '.$row->external_id
                    .($row->fide_id!==''?' · FIDE '.$row->fide_id:'')).'</label>';
        }
        return $html.'</div><p>'.self::t('CLUB_SKIP').'</p>'
            .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('CLUB_CONFIRM').'</label> '
            .'<button class="btn btn-primary" name="matemate_task" value="catalog_club">'.self::t('CLUB_IMPORT').'</button></form>';
    }

    public static function render(object $user, object $input, int $player): string
    {
        if (!self::allowed($user)) return '';
        $query = trim($input->getString('catalog_q', ''));
        $review = $input->getInt('catalog_review')===1;
        $duplicate = $input->getInt('duplicate', 0);
        $open = $duplicate || $review || $query !== '' || $input->getString('club_search','') !== '' || $input->getCmd('club_key','') !== '';
        $html = '<details class="card p-3 mb-3"'.($open ? ' open' : '').'><summary>'.self::t('TITLE').'</summary>'
            .'<p>'.self::t('HELP').'</p>';
        if (Rights::allows($user,'B16')) {
        $html.='<p>'.self::t('UPLOAD_SIZE').' '.MateMateService::h('upload_max_filesize='.ini_get('upload_max_filesize').', post_max_size='.ini_get('post_max_size')).'</p>';
        foreach (MateMateService::db()->setQuery('SELECT * FROM #__matemate_catalog_status')->loadObjectList() as $status) {
            $html .= '<p>'.MateMateService::h(strtoupper($status->source).' · '.$status->imported.' UTC · '.$status->entries.' '.$status->country)
                .($status->skipped ? ' · '.self::t('SKIPPED').' '.(int)$status->skipped : '').'</p>';
        }
        $html .= '<form method="post" enctype="multipart/form-data" class="mb-3">'.self::fields($player)
            .'<label>'.self::t('SOURCE').' <select name="catalog_source"><option value="dsb">DSB</option><option value="fide">FIDE</option></select></label> '
            .'<label>'.self::t('COUNTRY').' <input name="catalog_country" list="fide-country" pattern="[A-Za-z]{3}" maxlength="3" size="5" placeholder="GER"></label> '
            .'<datalist id="fide-country"><option value="GER"><option value="AUT"><option value="SUI"><option value="NED"><option value="BEL"><option value="FRA"><option value="POL"></datalist>'
            .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('IMPORT').'</label> '
            .'<button class="btn btn-outline-primary" name="matemate_task" value="catalog_download">'.self::t('DOWNLOAD').'</button>'
            .'<div class="mt-2"><input type="file" name="catalog_file" accept=".csv,.xml,.zip"> '
            .'<button class="btn btn-outline-primary" name="matemate_task" value="catalog_upload">'.self::t('UPLOAD').'</button></div></form>';
        $html .= '<form method="post" class="mb-3">'.self::fields($player)
            .'<label>'.self::t('SOURCE').' <select name="catalog_source"><option value="dsb">DSB</option><option value="fide">FIDE</option></select></label> '
            .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('CLEAR_CONFIRM').'</label> '
            .'<button class="btn btn-outline-danger" name="matemate_task" value="catalog_clear">'.self::t('CLEAR').'</button></form>';
        }
        if (!self::permits($user,self::READ)) return $html.'</details>';
        if (self::permits($user,self::REVIEW)) {
            $html.='<a class="btn btn-primary mb-3" href="index.php?option=com_matemate&amp;view=players&amp;catalog_review=1">'.self::t('PREVIEW').'</a>';
            if ($review) $html.=self::preview();
        }
        $create=Rights::sport($user,'core.create') && self::permits($user,['B06','B14']);
        if ($create && Rights::allows($user,'B18')) $html .= self::clubPanel($input);
        $profile = null;
        if ($player && ($profile = MateMateService::player($player))) {
            $html .= '<h3 class="h6">'.MateMateService::h($profile->first_name.' '.$profile->last_name).' (#'.$player.')</h3>';
            if (self::permits($user,self::MERGE)) $html.=self::duplicates($player,$duplicate);
            foreach (CatalogService::links($player) as $row) $html .= self::result($user,$row, $profile, true, false);
        } else {
            $player = 0;
        }
        $html .= '<form method="get" action="index.php" class="my-3"><input type="hidden" name="option" value="com_matemate">'
            .'<input type="hidden" name="view" value="players"><input type="hidden" name="id" value="'.$player.'">'
            .'<label>'.self::t('SEARCH').' <input name="catalog_q" maxlength="190" value="'.MateMateService::h($query).'" required></label> '
            .'<button class="btn btn-primary">'.self::t('FIND').'</button></form>';
        if ($query !== '') {
            $results = CatalogService::search($query);
            if (!$results) $html .= '<p>'.self::t('EMPTY').'</p>';
            foreach ($results as $row) $html .= self::result($user,$row, $profile, false, $create && Rights::allows($user,'B17'));
        }
        return $html.'</details>';
    }
}
