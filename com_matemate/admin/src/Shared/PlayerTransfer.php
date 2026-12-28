<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Restricted, additive import. Internal ratings, current publication and local identifiers stay local. */
final class PlayerTransfer
{
    public const TABLES = ['players','catalog_links'];
    private const FIELDS = ['id','uuid','first_name','last_name','nickname','club','birth_year','birth_date',
        'gender','dwz','elo','rapid_elo','blitz_elo'];

    public static function select(array $data, ?array $ids): array
    {
        $out = ['players'=>[],'catalog_links'=>[]];
        $selection = $ids === null ? null : array_fill_keys($ids,true);
        foreach ($data['players'] as $row) {
            if ($selection === null || isset($selection[$row['id']])) {
                $out['players'][] = array_intersect_key($row,array_flip(self::FIELDS));
            }
        }
        ArchiveZip::check(count($out['players'])>0 && ($selection===null || count($out['players'])===count($selection)));
        foreach ($data['catalog_links'] as $row) {
            if ($selection === null || isset($selection[$row['player_id']])) $out['catalog_links'][] = $row;
        }
        return $out;
    }

    private static function index(array $data, bool $upload): array
    {
        ArchiveZip::check(array_keys($data)===self::TABLES && is_array($data['players']) && is_array($data['catalog_links']));
        $ids = $objects = $external = [];
        foreach ($data['players'] as $row) {
            $id = $row['id'] ?? 0;
            $uuid = $row['uuid'] ?? '';
            ArchiveZip::check(is_array($row) && preg_match('/^[1-9]\d*$/D',(string)$id) && !isset($ids[$id])
                && preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$uuid) && !isset($objects[$uuid]));
            if ($upload) {
                // Older transfers carried the originating club's local membership assertions.
                // Never grant membership or a licence as a side effect of a sporting import.
                unset($row['membership_status'],$row['joined_on'],$row['eligible_from']);
                ArchiveZip::check(!array_diff(array_keys($row),self::FIELDS) && trim($row['last_name']??'')!=='');
                foreach ($row as $key=>$value) {
                    ArchiveZip::check($value===null || is_int($value) || is_string($value));
                    $text = (string)$value;
                    ArchiveZip::check(!preg_match('/[\x00-\x1f<>]/',$text) && mb_strlen($text)<=($key==='club'?190:120));
                    if (in_array($key,['dwz','elo','rapid_elo','blitz_elo','birth_year'],true)) {
                        ArchiveZip::check(ctype_digit($text) && (int)$text<=9999);
                    }
                    if ($value!==null && $key==='birth_date') {
                        ArchiveZip::check(\DateTimeImmutable::createFromFormat('!Y-m-d',$text)?->format('Y-m-d')===$text);
                    }
                }
            }
            $ids[$id] = $uuid;
            unset($row['id']);
            $objects[$uuid] = ['player'=>$row,'links'=>[]];
        }
        foreach ($data['catalog_links'] as $link) {
            $uuid = $ids[$link['player_id']??0] ?? null;
            $source = $link['source'] ?? '';
            $id = $link['external_id'] ?? '';
            ArchiveZip::check($uuid !== null && in_array($source,['dsb','fide'],true)
                && preg_match($source==='dsb'?'/^(?:NU)?[1-9]\d{0,15}$/D':'/^[1-9]\d{0,15}$/D',$id)
                && !isset($external[$source][$id]) && !isset($objects[$uuid]['links'][$source]));
            $external[$source][$id] = $uuid;
            $objects[$uuid]['links'][$source] = (string)$id;
        }
        return [$objects,$external];
    }

    public static function plan(array $local, array $incoming, bool $historical=false): array
    {
        [$current,$external] = self::index($local,false);
        [$objects] = self::index($incoming,true);
        $new = [];
        foreach ($objects as $uuid=>$record) {
            foreach ($record['links'] as $source=>$id) {
                ArchiveZip::check(($external[$source][$id]??$uuid)===$uuid);
            }
            if (isset($current[$uuid])) {
                ArchiveZip::check(!array_diff_assoc($record['links'],$current[$uuid]['links']));
                if ($historical) continue;
                foreach ($record['player'] as $key=>$value) {
                    ArchiveZip::check((string)$value===(string)($current[$uuid]['player'][$key]??''));
                }
                continue;
            }
            $new[] = $record;
        }
        return $new;
    }

    public static function apply(object $db, array $incoming, string $expected): void
    {
        Archive::checkpoint($db);
        Archive::atomic($db,static function() use ($db,$incoming,$expected) {
            $local = Archive::rows($db,self::TABLES,true);
            ArchiveZip::check(hash('sha256',serialize($local))===$expected);
            foreach (self::plan($local,$incoming) as $record) {
                $now = gmdate('Y-m-d H:i:s');
                $player = (object)($record['player']+['created'=>$now,'modified'=>$now,'active'=>0,'public_visibility'=>'hidden']);
                ArchiveZip::check($db->insertObject('#__matemate_players',$player,'id'));
                foreach ($record['links'] as $source=>$id) {
                    $link = (object)['player_id'=>$player->id,'source'=>$source,'external_id'=>$id];
                    ArchiveZip::check($db->insertObject('#__matemate_catalog_links',$link));
                }
            }
            Archive::validateCapacity($db);
        });
    }
}
