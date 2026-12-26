<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\HistoryTransfer;
foreach (['ArchiveZip','PlayerTransfer','HistoryTransfer'] as $class) require __DIR__.'/../com_matemate/admin/src/Shared/'.$class.'.php';
$fixture = array_fill_keys(HistoryTransfer::TABLES,[]);
$uuid = 'aaaaaaaa-1111-2222-3333-444444444444';
$fixture['series'][]=['id'=>4,'uuid'=>$uuid,'title'=>'Trial'];
$fixture['series_events'][]=['series_id'=>4,'tournament_id'=>71];
$fixture['tournaments'][]=['id'=>71,'uuid'=>$uuid,'title'=>'A','created_by'=>5,'rr_start_order'=>'[7]'];
$fixture['tournaments'][]=['id'=>72,'uuid'=>'bbbbbbbb-1111-2222-3333-444444444444','title'=>'B'];
$fixture['players'][]=['id'=>7,'uuid'=>$uuid,'first_name'=>'Alex','last_name'=>'Trial'];
$fixture['tournament_players'][]=['id'=>1,'uuid'=>$uuid,'tournament_id'=>71,'player_id'=>7];
$fixture['rounds'][]=['id'=>1,'uuid'=>$uuid,'tournament_id'=>71,'draw_scores'=>'{"7":1}'];
$fixture['individual_byes'][]=['id'=>1,'uuid'=>$uuid,'tournament_id'=>71,'round_id'=>1,'player_id'=>7];
$fixture['model_history'][]=['id'=>71,'tournament_id'=>null,'player_id'=>7,'uuid'=>$uuid];
$fixture['tournaments'][0]+=['discipline'=>'960','opening_plan'=>'{"mode":"round","numbers":{"1":0,"2":519},"released":{"1":true}}',
 'decisions_json'=>'[{"reason":"private","actor":48,"out":[7],"from":2}]'];
$data=HistoryTransfer::select($fixture,'series',4);
if ($data['model_history'] || count($data['tournaments'])!==1 || !empty($data['tournaments'][0]['created_by']) || $data['rounds'][0]['draw_scores']!=='{"7":1}') throw new Exception('Wrong event scope');
$event=$data['tournaments'][0];
if(json_decode($event['opening_plan'],true)['numbers']!==[1=>0] || str_contains($event['decisions_json'],'private') || str_contains($event['decisions_json'],'48')) throw new Exception('Private fields exported');
HistoryTransfer::validate($data,'series');
$data['individual_byes'][0]['round_id']=999;
try { HistoryTransfer::validate($data,'series'); throw new Exception('Unresolved reference'); }
catch (DomainException) {}
echo "Historical records checked\n";
