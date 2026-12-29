<?php
$root=__DIR__.'/../com_matemate/';
$sql=file_get_contents($root.'admin/sql/install.mysql.utf8.sql');
$installer=file_get_contents($root.'script.php');
foreach (['players'=>['show_directory','show_ranking'],'tournaments'=>['show_calendar','calendar_config'],'series'=>['calendar_config']] as $table=>$fields) {
    $ddl=explode(';',explode('#__matemate_'.$table.chr(96),$sql,2)[1])[0];
    foreach ($fields as $key) {
        $type=$key==='calendar_config'?'TEXT NULL':'TINYINT NOT NULL DEFAULT 1';
        if (!str_contains($ddl,chr(96).$key.chr(96).' '.$type) || !str_contains($installer,"'$key' => ".chr(34).$type.chr(34))) throw new RuntimeException($table.'.'.$key);
    }
}
echo "PASS 1.1.1 defaults for new and existing sites\n";
