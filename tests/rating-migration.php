<?php
/** RC1 starts a new schema. A beta install must never be touched. */
$dir = __DIR__.'/../com_matemate/admin/sql/';
$schema = file_get_contents($dir.'install.mysql.utf8.sql');
$required = [
    'ranking_templates'=>['title','definition','created_by'], 'openings'=>['name','moves'],
    'players'=>['public_visibility','age_prizes','club','birth_date','tandem_elo','chess960_elo'],
    'tournaments'=>['venue_snapshot','rotation_config','rule_profile','event_comment','opening_plan','ko_plan','ko_rules','ranking_config','expected_entries','event_time','round_days','round_times','time_control'],
    'catalog'=>['birth_date','club'], 'catalog_status'=>['country','skipped'],
    'ratings'=>[], 'model_history'=>[], 'predictions'=>[], 'rating_starts'=>[],
    'rating_history'=>[], 'catalog_links'=>[], 'teams'=>[], 'matches'=>[],
    'tournament_players'=>[], 'rounds'=>['pairing_log','opening_text','draw_scores'], 'byes'=>[], 'individual_byes'=>[],
    'single_games'=>['result_audit','ko_meta','ko_winner'], 'venues'=>['active','name','internal_notes'], 'series'=>['venue_snapshot','ranking_order'], 'series_events'=>[], 'series_archive'=>[]
];
foreach ($required as $table=>$fields) {
    if (!preg_match('/CREATE TABLE IF NOT EXISTS \x60#__matemate_'.$table.'\x60\s*\((.*?)\)\s*ENGINE=InnoDB/is',$schema,$m)) {
        throw new RuntimeException("Missing InnoDB table $table");
    }
    foreach ($fields as $field) if (!str_contains($m[1],chr(96).$field.chr(96))) throw new RuntimeException("$table.$field");
}
if (str_contains($schema, '#__tandem_') || preg_match('/^\s*(DROP|DELETE|TRUNCATE)\b/im',$schema)
    || !is_file($dir.'updates/mysql/1.0.0-rc.2.sql') || glob($dir.'updates/mysql/*beta*') || !is_file($dir.'updates/mysql/1.0.0-rc.1.sql')) {
    throw new RuntimeException('RC schema boundary');
}
echo "PASS RC1 standalone schema and version boundary\n";
