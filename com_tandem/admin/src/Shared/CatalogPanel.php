<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

require_once __DIR__.'/CatalogService.php';
require_once __DIR__.'/TournamentRules.php';

final class CatalogPanel
{
    private const URLS = [
        'dsb'=>'https://www.schachbund.de/index.php/download-dwz-daten.html?file=files%2Fwertungsportal%2Fdownloads%2Fexport%2Fcsv%2FLV-0-csv.zip',
        'fide'=>'https://ratings.fide.com/download/players_list_xml.zip',
    ];

    private static function allowed(object $user): bool
    {
        return $user->authorise('core.admin', 'com_tandem') && $user->authorise('core.edit', 'com_tandem')
            && TournamentRules::canManagePlayers($user);
    }

    private static function t(string $key): string
    {
        return Text::_('COM_TANDEM_CATALOG_'.$key);
    }

    private static function download(string $source): int
    {
        $file = tmpfile();
        if (!$file) throw new DomainException();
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
            if (!curl_exec($curl) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200
                || !rewind($file) || fread($file, 2) !== 'PK') throw new DomainException();
            return CatalogService::replace($source, stream_get_meta_data($file)['uri']);
        } finally {
            fclose($file);
        }
    }

    /** Called by the administrator controller after its POST token check. */
    public static function execute(object $user, object $input): string
    {
        if (!self::allowed($user)) throw new DomainException('COM_TANDEM_CATALOG_DENIED');
        try {
            $post = $input->post;
            $task = $post->getCmd('tandem_task', '');
            $source = $post->getCmd('catalog_source', '');
            if (!isset(self::URLS[$source]) || $post->getInt('catalog_confirm') !== 1) {
                throw new DomainException('COM_TANDEM_CATALOG_INVALID');
            }
            $player = $post->getInt('return_id');
            $id = $post->getString('external_id', '');
            switch ($task) {
                case 'catalog_download':
                    return self::t('OK').' ('.self::download($source).')';
                case 'catalog_upload':
                    $upload = $input->files->get('catalog_file');
                    $suffix = $source === 'dsb' ? 'csv' : 'xml';
                    if (!is_array($upload) || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])
                        || !in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), [$suffix, 'zip'], true)) {
                        throw new DomainException('COM_TANDEM_CATALOG_INVALID');
                    }
                    return self::t('OK').' ('.CatalogService::replace($source, $upload['tmp_name']).')';
                case 'catalog_link':
                    CatalogService::link($player, $source, $id, $post->getInt('catalog_apply') === 1, $post->getCmd('digest', ''));
                    break;
                case 'catalog_unlink':
                    CatalogService::unlink($player, $source, $id);
                    break;
                default:
                    throw new DomainException('COM_TANDEM_CATALOG_INVALID');
            }
            return self::t('OK');
        } catch (\Throwable $e) {
            $key = $e->getMessage();
            throw new DomainException(in_array($key, ['COM_TANDEM_CATALOG_INVALID','COM_TANDEM_CATALOG_CONFLICT'], true)
                ? Text::_($key) : self::t('ERROR'));
        }
    }

    private static function fields(int $player): string
    {
        return HTMLHelper::_('form.token').'<input type="hidden" name="return_view" value="players">'
            .'<input type="hidden" name="return_id" value="'.$player.'">';
    }

    private static function result(object $row, int $player, bool $linked): string
    {
        $source = TandemService::h($row->source);
        $id = TandemService::h($row->external_id);
        $label = strtoupper($source).' '.$id.' · '.($row->name === null ? self::t('MISSING') : TandemService::h($row->name)
            .' · '.($source === 'dsb' ? 'DWZ '.(int)$row->dwz : 'Standard '.(int)$row->elo.' / Rapid '.(int)$row->rapid_elo.' / Blitz '.(int)$row->blitz_elo));
        $html = '<div class="border-top py-2"><strong>'.$label.'</strong>';
        if ($player) {
            $fields = self::fields($player).'<input type="hidden" name="catalog_source" value="'.$source.'">'
                .'<input type="hidden" name="external_id" value="'.$id.'">';
            if ($row->name !== null) {
                $html .= '<form method="post">'.$fields.'<input type="hidden" name="digest" value="'.CatalogService::digest($row).'">'
                    .'<label><input type="checkbox" name="catalog_apply" value="1"'.($linked ? ' required' : '').'> '.self::t('APPLY').'</label> '
                    .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('REVIEW').'</label> '
                    .'<button class="btn btn-sm btn-primary" name="tandem_task" value="catalog_link">'.self::t('LINK').'</button></form>';
            }
            if ($linked) $html .= '<form method="post">'.$fields.'<input type="hidden" name="catalog_confirm" value="1">'
                .'<button class="btn btn-sm btn-outline-danger" name="tandem_task" value="catalog_unlink">'.self::t('UNLINK').'</button></form>';
        }
        return $html.'</div>';
    }

    public static function render(object $user, object $input, int $player): string
    {
        if (!self::allowed($user)) return '';
        $query = trim($input->getString('catalog_q', ''));
        $html = '<details class="card p-3 mb-3"'.($query !== '' ? ' open' : '').'><summary>'.self::t('TITLE').'</summary>'
            .'<p>'.self::t('HELP').'</p>';
        foreach (TandemService::db()->setQuery('SELECT * FROM #__tandem_catalog_status')->loadObjectList() as $status) {
            $html .= '<p>'.TandemService::h(strtoupper($status->source).' · '.$status->imported.' UTC · '.$status->entries).'</p>';
        }
        $html .= '<form method="post" enctype="multipart/form-data" class="mb-3">'.self::fields($player)
            .'<label>'.self::t('SOURCE').' <select name="catalog_source"><option value="dsb">DSB</option><option value="fide">FIDE</option></select></label> '
            .'<label><input type="checkbox" name="catalog_confirm" value="1" required> '.self::t('IMPORT').'</label> '
            .'<button class="btn btn-outline-primary" name="tandem_task" value="catalog_download">'.self::t('DOWNLOAD').'</button>'
            .'<div class="mt-2"><input type="file" name="catalog_file" accept=".csv,.xml,.zip"> '
            .'<button class="btn btn-outline-primary" name="tandem_task" value="catalog_upload">'.self::t('UPLOAD').'</button></div></form>';
        if ($player && ($profile = TandemService::player($player))) {
            $html .= '<h3 class="h6">'.TandemService::h($profile->first_name.' '.$profile->last_name).' (#'.$player.')</h3>';
            foreach (CatalogService::links($player) as $row) $html .= self::result($row, $player, true);
        } else {
            $player = 0;
        }
        $html .= '<form method="get" action="index.php" class="my-3"><input type="hidden" name="option" value="com_tandem">'
            .'<input type="hidden" name="view" value="players"><input type="hidden" name="id" value="'.$player.'">'
            .'<label>'.self::t('SEARCH').' <input name="catalog_q" maxlength="190" value="'.TandemService::h($query).'" required></label> '
            .'<button class="btn btn-primary">'.self::t('FIND').'</button></form>';
        if ($query !== '') {
            $results = CatalogService::search($query);
            if (!$results) $html .= '<p>'.self::t('EMPTY').'</p>';
            foreach ($results as $row) $html .= self::result($row, $player, false);
        }
        return $html.'</details>';
    }
}
