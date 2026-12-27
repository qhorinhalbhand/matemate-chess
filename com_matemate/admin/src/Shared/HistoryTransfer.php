<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/**
 * An imported history is an immutable document. Its local PK scopes ALL source
 * IDs (including map keys, draw logs and bracket links). No writes to live play.
 */
final class HistoryTransfer
{
    public const TABLES = ['players','catalog_links','series','series_events','series_archive',
        'tournaments','tournament_players','rounds','teams','matches','byes','individual_byes',
        'single_games','rating_starts','rating_history','model_history','predictions'];

    private static function stripAccounts(array $values): array
    {
        foreach ($values as $key=>$value) {
            if (in_array($key,['user','user_id','by','actor','created_by','reported_by'],true)) $values[$key]=0;
            elseif (is_array($value)) $values[$key]=self::stripAccounts($value);
        }
        return $values;
    }

    public static function select(array $rows, string $kind, int $id): array
    {
        ArchiveZip::check($id>0 && in_array($kind,['series','tournaments'],true));
        $result = array_fill_keys(self::TABLES,[]);
        $events = $players = [];
        if ($kind==='series') {
            foreach (['series','series_events','series_archive'] as $name) {
                foreach ($rows[$name] as $row) {
                    if (($row['series_id']??$row['id'])!=$id) continue;
                    $result[$name][]=$row;
                    if ($name==='series_events') $events[$row['tournament_id']]=true;
                }
            }
        } else $events[$id]=true;
        foreach (array_slice(self::TABLES,5) as $name) {
            foreach ($rows[$name] as $row) {
                if (!isset($events[$name==='tournaments'?$row['id']:($row['tournament_id']??0)])) continue;
                if ($name==='tournament_players') $players[$row['player_id']]=true;
                if ($name==='tournaments') {
                    if (($row['discipline']??'')==='960' && !empty($row['opening_plan'])) {
                        $plan=json_decode($row['opening_plan'],true,32,JSON_THROW_ON_ERROR);
                        $plan['numbers']=array_intersect_key($plan['numbers']??[],array_filter($plan['released']??[]));
                        $row['opening_plan']=json_encode($plan,JSON_THROW_ON_ERROR);
                    }
                    if (($row['discipline']??'')==='opening' && !empty($row['opening_plan'])) {
                        $plan=json_decode($row['opening_plan'],true,32,JSON_THROW_ON_ERROR);
                        $row['opening_plan']=json_encode(OpeningDisplay::history($plan),JSON_THROW_ON_ERROR);
                    }
                    if (!empty($row['decisions_json'])) {
                        $public=[];
                        foreach(json_decode($row['decisions_json'],true,32,JSON_THROW_ON_ERROR) as $entry){
                            if(isset($entry['out'])) $public[]=array_intersect_key($entry,array_flip(['out','from','undo','at']));
                        }
                        $row['decisions_json']=json_encode($public,JSON_THROW_ON_ERROR);
                    }
                }
                foreach (['ranking_config','point_adjustments','seed_audit','result_audit','result_log'] as $field) {
                    if (empty($row[$field])) continue;
                    $values = json_decode($row[$field],true,64,JSON_THROW_ON_ERROR);
                    $row[$field] = json_encode(self::stripAccounts($values),JSON_THROW_ON_ERROR);
                }
                $result[$name][] = self::stripAccounts($row);
            }
        }
        if ($players) {
            foreach (PlayerTransfer::select($rows,array_keys($players)) as $name=>$items) $result[$name]=$items;
        }
        self::validate($result,$kind);
        return $result;
    }

    public static function validate(array $data, string $kind): void
    {
        ArchiveZip::check(in_array($kind,['series','tournaments'],true) && array_keys($data)===self::TABLES && count($data[$kind])===1);
        $ids = $uuids = [];
        foreach ($data as $table=>$rows) {
            ArchiveZip::check(is_array($rows) && array_is_list($rows));
            foreach ($rows as $row) {
                ArchiveZip::check(is_array($row) && !array_is_list($row));
                foreach ($row as $value) ArchiveZip::check(is_scalar($value) || $value===null);
                if (in_array($table,['series_events','series_archive','catalog_links'],true)) continue;
                $id = $row['id']??0;
                $uuid = $row['uuid']??'';
                ArchiveZip::check(preg_match('/^[1-9]\d*$/D',(string)$id) && !isset($ids[$table][$id])
                    && preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$uuid) && !isset($uuids[$table][$uuid]));
                $ids[$table][$id] = $row['tournament_id']??$id;
                $uuids[$table][$uuid] = true;
            }
        }
        ArchiveZip::check(!empty($data[$kind][0]['title']));
        if ($kind==='tournaments') ArchiveZip::check(!$data['series'] && !$data['series_events'] && !$data['series_archive']);
        $linked = [];
        $refs = ['player_id'=>'players','player1_id'=>'players','player2_id'=>'players','ko_winner'=>'players',
            'white_id'=>'players','black_id'=>'players','series_id'=>'series','tournament_id'=>'tournaments',
            'team1_id'=>'teams','team2_id'=>'teams','team_id'=>'teams','winner_team_id'=>'teams',
            'round_id'=>'rounds','match_id'=>'matches'];
        foreach ($data as $table=>$rows) {
            foreach ($rows as $row) {
                if ($table==='series_events') $linked[$row['tournament_id']]=true;
                foreach ($refs as $field=>$target) {
                    if (empty($row[$field])) continue;
                    $parent = $ids[$target][$row[$field]]??null;
                    ArchiveZip::check($parent!==null);
                    if (in_array($target,['teams','rounds','matches'],true)) {
                        ArchiveZip::check($parent==$row['tournament_id']);
                    }
                }
            }
        }
        if ($kind==='series') ArchiveZip::check(!array_diff_key($ids['tournaments']??[],$linked));
    }

    public static function plan(array $local, array $data, string $kind): array
    {
        self::validate($data,$kind);
        $people = ['players'=>$data['players'],'catalog_links'=>$data['catalog_links']];
        PlayerTransfer::plan(['players'=>$local['players'],'catalog_links'=>$local['catalog_links']],$people,true);
        $uuid = $data[$kind][0]['uuid'];
        $json = json_encode($data,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $digest = hash('sha256',$json);
        foreach ($local['history_imports'] as $item) {
            if ($item['kind']===$kind && $item['uuid']===$uuid) {
                ArchiveZip::check($item['digest']===$digest);
                return [];
            }
        }
        return ['uuid'=>$uuid,'kind'=>$kind,'title'=>mb_substr($data[$kind][0]['title'],0,190),'digest'=>$digest,'payload'=>$json];
    }

    public static function apply(object $db, array $data, string $kind, string $expected): void
    {
        Archive::checkpoint($db);
        Archive::atomic($db,static function() use ($db,$data,$kind,$expected) {
            $local = Archive::rows($db,Archive::TABLES,true);
            ArchiveZip::check(hash('sha256',serialize($local))===$expected);
            $plan = self::plan($local,$data,$kind);
            if (!$plan) return;
            $item = (object)($plan+['created'=>gmdate('Y-m-d H:i:s')]);
            ArchiveZip::check($db->insertObject('#__matemate_history_imports',$item));
            // Reject imports that would prevent the next safety checkpoint.
            Archive::validateCapacity($db);
        });
    }
}
