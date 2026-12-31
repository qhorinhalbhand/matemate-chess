<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;
require_once __DIR__.'/TournamentRules.php';
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

final class AliasBook
{
    /** Seed only on the first installation. All later edits live in the club catalogue. */
    public static function defaults(): array
    {
        $topics=[
            'Weihnachtszeit'=>'Wichtelpost Christstollen Schneekugel Engelschor Rentierschlitten Nussknacker Spekulatius Adventskranz Keksdose Marzipan',
            'Halloween'=>'Kürbisgeist Spukschloss Fledermaus Nachtnebel Monsterparty Hexenbesen Mumie Zombieschreck Werwolf Gespenst Gruselkeks Vampir Spinnennetz Vollmond Geisterbahn Grabstein Zaubertrank Hexenhut Rabenfeder Kröte Knochenmann Schattenkater Zauberkessel Mitternacht Spukhaus Skelett Kürbislaterne Geisterstunde Poltergeist Nebelkrähe',
            'Silvester'=>'Wunderkerzen Konfetti Raketen Krapfen Glücksklee Neujahr Countdown Partyhut Luftschlangen Glücksschwein Marzipanschwein Knallbonbon Feuerwerk Sektkorken Sternregen Glückspilz Tischfeuerwerk Berliner Böller Mitternachtsuhr Schornsteinfeger Glitzer Silvesterknaller Jahreswechsel Partytröten Knallfrosch Funkenregen Neujahrswunsch Wachsgießen Glücksbringer',
            'Ostern'=>'Osterhase Schokoei Weidenkätzchen Frühlingsnest Osterfeuer Küken Eiersuche Möhren Schokohase Osterlamm Osterglocken Eierbecher Hasenpfote Eierkorb Hoppelhase Osterinsel Dotter Eierfarbe Hasenohr Nestbau Ostersonntag Eierschale Hasenbau Karottenkuchen Eierlauf Blumenkranz Zuckerei Ostergras Pinselstrich Osterzopf',
            'Frühling'=>'Krokus Tulpen Blütenstaub Märzsonne Regenbogen Amsel Bienenflug Gartenzaun Maiglöckchen Schmetterling Pfützen Froschkonzert Schneeglöckchen Gänseblümchen Knospen Kirschblüten Schwalben Waldmeister Flieder Sonnenschein Vogelnest Storch Löwenzahn Hummel Maibaum Aprilwetter Marienkäfer Rhabarber Gartenbank Frühlingswind',
            'Sommer'=>'Freibad Eiswaffel Strandkorb Wassermelonen Sonnenhut Flipflop Seestern Bademeister Sonnencreme Hitzefrei Sandburg Grillzange Strandball Campingplatz Gartenschlauch Himbeereis Sonnenbrand Luftmatratze Kokosnuss Sonnenbrille Zitronenlimo Planschbecken Badeente Sonnenschirm Surfbretter Ferienlager Strandmuschel Schwimmring Nachtfalter Sommerregen',
            'Herbst'=>'Laub Kastanien Drachenwind Regentropfen Gummistiefel Apfelernte Eichelhäher Nebelbank Pilzkorb Kürbissuppe Herbststurm Eichhörnchen Regenschirm Ahornblatt Matschhose Buchecker Zimtapfel Igelbau Laternenzug Eulenruf Birnenkuchen Walnuss Windböe Maisfeld Blätterwirbel Erntedank Weintraube Regenjacke Vogelzug Haselnuss',
            'Winter'=>'Frost Eisbahn Schneeflocken Pinguin Wollmütze Schneemann Schlittschuh Eisbär Schlittenfahrt Eisblume Handschuh Rodelberg Gletscher Skiwachs Schneeball Eiszapfen Pudelmütze Winterstiefel Schneesturm Hüttenzauber Eisloch Schneeschuh Nordlicht Lawine Schneehase Kakao Winterschlaf Eisberg Kuscheldecke Wärmflasche',
            'Karneval'=>'Kamellen Pappnase Funkenmariechen Rosenmontag Narrenkappe Kostüm Jecken Konfettikanone Karnevalswagen Luftballon Clownsnase Maskenball Trommel Büttenrede Tanzgarde Prinzenpaar Bonbonregen Alaaf Helau Straßenumzug Trillerpfeife Zirkuszelt Piratenhut Luftschlange Zauberstab Schminke Federboa Narrenschiff Krachmacher Dreigestirn',
            'Allgemeines Schach'=>'Zeitnot Gambit Schachbrett Damenflügel Springergabel Doppelbauer Königsmarsch Randbauer Zwischenzug Rochade Felderschwäche Pattfalle Läuferpaar Turmendspiel Abtausch Zugzwang Mattnetz Eröffnung Buchzug Blitzpartie Bauernkette En-passant Zentrum Schachuhr Endspiel Turmverdopplung Remisangebot Freibauer Fianchetto Grundreihe',
        ];
        $suffix=explode(' ','Gambit Läufer Matt Turm Königsjagd Bauernopfer Springergabel Dame Zeitnot Rochade Endspiel Blitz Attacke Mattfalle Eröffnung Patt Konter Freibauer Springer König Zwickmühle Taktik Schachzug Doppelangriff Remis Kombination Zugzwang Damenfang Turmopfer Mattnetz');
        $out=['Weihnachtszeit'=>TournamentRules::CHRISTMAS_NAMES];
        $used=array_flip(array_map('mb_strtolower',$out['Weihnachtszeit']));
        foreach ($topics as $topic=>$words) {
            foreach (explode(' ',$words) as $i=>$word) {
                for ($j=0;$j<4;++$j) {
                    $k=$i+7*$j;
                    do {
                        $tail=$suffix[$k++%count($suffix)];
                        $name=match($j) {
                            0=>$word.'-'.$tail,
                            1=>$tail.'-mit-'.$word,
                            2=>'Team-'.$word.'-'.$tail,
                            3=>$word.'-statt-'.$tail,
                        };
                    } while (isset($used[mb_strtolower($name)]));
                    $used[mb_strtolower($name)]=true;
                    $out[$topic][]=$name;
                }
            }
        }
        return $out;
    }

    public static function pick(array $pool,array $rows,bool $number): string
    {
        if (!$pool) return '';
        $used=array_flip(array_map('mb_strtolower',array_column($rows,'name')));
        shuffle($pool);
        for ($cycle=1;$cycle<=count($rows)+1;++$cycle) {
            foreach ($pool as $base) {
                $name=$base.($cycle===1?'':'-'.$cycle);
                if (!isset($used[mb_strtolower($name)])) return $name;
            }
            if (!$number) break;
        }
        return '';
    }

    private const TABLE='#__matemate_alias_book';

    public static function migrate(object $db): void
    {
        $db->setQuery('CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tournament_id INT UNSIGNED NULL UNIQUE, payload MEDIUMTEXT NOT NULL,
            FOREIGN KEY (tournament_id) REFERENCES #__matemate_tournaments(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        if (!$db->setQuery('SELECT id FROM '.self::TABLE.' WHERE id=1')->loadResult()) {
            $book=['topics'=>[],'names'=>[]];
            foreach (self::defaults() as $title=>$list) {
                $id=count($book['topics'])+1;
                $book['topics'][$id]=['name'=>$title,'active'=>true];
                foreach ($list as $name) $book['names'][]=['name'=>$name,'active'=>true,'topics'=>[$id]];
            }
            $row=(object)['id'=>1,'payload'=>json_encode($book,JSON_THROW_ON_ERROR)];
            $db->insertObject(self::TABLE,$row);
        }
        foreach ($db->setQuery('SELECT t.id FROM #__matemate_tournaments t LEFT JOIN '.self::TABLE.' a ON a.tournament_id=t.id WHERE a.id IS NULL AND t.nickname_only=1')->loadColumn() as $id)
            self::fill($db,(int)$id,[],true);
    }

    private static function read(object $db,int $tid=0,bool $lock=false): array
    {
        $where=$tid?'tournament_id='.$tid:'id=1';
        $raw=$db->setQuery('SELECT payload FROM '.self::TABLE.' WHERE '.$where.($lock?' FOR UPDATE':''))->loadResult();
        return $raw?json_decode($raw,true,32,JSON_THROW_ON_ERROR):[];
    }

    private static function store(object $db,int $tid,array $data): void
    {
        $json=$db->quote(json_encode($data,JSON_THROW_ON_ERROR));
        if (!$tid) $db->setQuery('UPDATE '.self::TABLE." SET payload=$json WHERE id=1")->execute();
        else $db->setQuery('INSERT INTO '.self::TABLE." (tournament_id,payload) VALUES ($tid,$json) ON DUPLICATE KEY UPDATE payload=$json")->execute();
    }

    private static function pool(object $db,array $cfg): array
    {
        $book=self::read($db);
        $topics=array_intersect($cfg['topics'],array_keys(array_filter($book['topics'],static fn($t)=>$t['active'])));
        $pool=[];
        foreach ($book['names'] as $entry) if ($entry['active'] && array_intersect($topics,$entry['topics'])) $pool[]=$entry['name'];
        return $pool;
    }

    public static function fill(object $db,int $tid,array $options=[],bool $historic=false): void
    {
        $state=self::read($db,$tid,true);
        $cfg=$state['cfg']??($options+['topics'=>[1],'personal'=>true,'random'=>true,'number'=>true,'wish'=>false]);
        $rows=$state['rows']??[];
        $players=$db->setQuery("SELECT id,player_id,snapshot_nickname FROM #__matemate_tournament_players WHERE tournament_id=$tid ORDER BY id")->loadObjectList();
        $previous=$historic?TournamentRules::eventAliases($tid,$players):[];
        $live=[];
        foreach ($players as $p) {
            $id=(int)$p->player_id;
            if (isset($previous[$id])) $live[$id]=['name'=>$previous[$id],'source'=>trim((string)$p->snapshot_nickname)===''?'random':'personal','fixed'=>false,'entry'=>(int)$p->id];
            elseif (isset($rows[$id]) && $rows[$id]['entry']==$p->id) $live[$id]=$rows[$id];
            elseif ($cfg['personal'] && trim((string)$p->snapshot_nickname)!=='')
                $live[$id]=['name'=>trim($p->snapshot_nickname),'source'=>'personal','fixed'=>false,'entry'=>(int)$p->id];
        }
        $rows=$live;
        $pool=$cfg['random'] && count($players)>count($rows)?self::pool($db,$cfg):[];
        foreach ($players as $p) {
            $id=(int)$p->player_id;
            if (!isset($rows[$id])) $rows[$id]=['name'=>self::pick($pool,$rows,$cfg['number']),'source'=>'random','fixed'=>false,'entry'=>(int)$p->id];
        }
        self::store($db,$tid,compact('cfg','rows')+$state);
    }

    public static function showRoster(int $id): bool
    {
        return self::read(S::db(),$id)['cfg']['team']['players']??true;
    }

    public static function hydrate(object $db,int $tid,array $players): void
    {
        $state=self::read($db,$tid);
        foreach ($players as $p) {
            $row=$state['rows'][$p->player_id]??null;
            if ($row && $row['entry']==$p->id) $p->event_alias=$row['name']!==''?$row['name']:'♟ '.$p->player_id;
        }
    }

    public static function options(object $post): array
    {
        if (!$post->getInt('alias_options')) return [];
        $opts=['topics'=>array_values(array_unique(array_filter(array_map('intval',$post->get('topics',[],'array')))))];
        foreach (['personal','random','number','wish'] as $key) $opts[$key]=(bool)$post->getInt('alias_'.$key);
        if ($post->getInt('team_alias')) {
            $opts['team']=['topics'=>array_values(array_unique(array_filter(array_map('intval',$post->get('team_topics',[],'array'))))),
                'number'=>$opts['number'],'random'=>(bool)$post->getInt('team_random'),'wish'=>(bool)$post->getInt('team_wish'),
                'players'=>(bool)$post->getInt('team_players')];
        }
        return $opts;
    }

    private static function h(string $s): string {return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}

    public static function fields(bool $de,string $kind='single'): string
    {
        $book=self::read(MateMateService::db());
        $available=[];
        foreach ($book['names'] as $entry) if ($entry['active']) $available[]=$entry['topics'];
        $html='<details data-count-themes="'.self::h(json_encode($available,JSON_THROW_ON_ERROR)).'"><summary>'.($de?'Kampfnamen':'Aliases').'</summary><input type="hidden" name="alias_options" value="1">';
        foreach (['personal'=>$de?'Persönliche Kampfnamen bevorzugen':'Prefer profile aliases','random'=>$de?'Fehlende auslosen':'Draw missing names',
            'number'=>$de?'Nummerierte Varianten':'Numbered variants','wish'=>$de?'Namenswünsche zulassen':'Allow requested aliases'] as $key=>$label)
            $html.='<label class="m-2"><input type="checkbox" name="alias_'.$key.'" value="1"'.($key==='wish'?'':' checked').'> '.$label.'</label>';
        $html.='<fieldset><legend>'.($de?'Themen':'Themes').'</legend>';
        foreach ($book['topics'] as $key=>$topic) if ($topic['active'])
            $html.='<label class="m-2"><input type="checkbox" name="topics[]" value="'.$key.'"'.($key===1?' checked':'').'> '.self::h($topic['name']).'</label>';
        $html.='</fieldset><p>'.($de?'Verfügbare Namen':'Available names').' <output data-alias-count>'.count(array_filter($available,static fn($ids)=>!empty($book['topics'][1]['active']) && in_array(1,$ids,true))).'</output></p></details>';
        if (!in_array($kind,['boards','tandem'],true)) return $html;
        $html.='<details data-team-names><summary>'.($de?'Individuelle Teamnamen':'Individual team names').'</summary>';
        foreach (['alias'=>$de?'Teamnamen erlauben':'Allow team names','random'=>$de?'Zufällig vergeben':'Draw random names',
            'wish'=>$de?'Namenswünsche zulassen':'Allow name requests','players'=>$de?'Spieler anzeigen':'Show players'] as $key=>$label)
            $html.='<label class="m-2"><input type="checkbox" name="team_'.$key.'" value="1"'.($key==='players'?' checked':'').'> '.$label.'</label>';
        $html.='<fieldset><legend>'.($de?'Themen für Teams':'Team themes').'</legend>';
        foreach ($book['topics'] as $key=>$topic) if ($topic['active'])
            $html.='<label class="m-2"><input type="checkbox" name="team_topics[]" value="'.$key.'"'.($key===1?' checked':'').'> '.self::h($topic['name']).'</label>';
        return $html.'</fieldset></details>';
    }

    public static function library(string $token,bool $de): string
    {
        $book=self::read(MateMateService::db());
        $input=Factory::getApplication()->getInput();
        $topic=$input->getInt('theme',0);
        $q=trim($input->getString('search',''));
        $html='<form method="get"><input type="hidden" name="option" value="com_matemate"><input type="hidden" name="view" value="aliases">'
            .'<input name="search" value="'.self::h($q).'"><select name="theme"><option value="0">–</option>';
        foreach ($book['topics'] as $key=>$row) $html.='<option value="'.$key.'"'.($key===$topic?' selected':'').'>'.self::h($row['name']).'</option>';
        $html.='</select><button class="btn btn-primary">'.($de?'Filtern':'Filter').'</button></form>';
        foreach (['topics'=>$de?'Themen':'Themes','names'=>$de?'Kampfnamen':'Aliases'] as $kind=>$label) {
            $html.='<details'.($kind==='names'?' open':'').'><summary>'.$label.' ('.count($book[$kind]).')</summary><form method="post">'.$token
                .'<input type="hidden" name="kind" value="'.$kind.'"><input type="hidden" name="revision" value="'.hash('sha256',serialize($book)).'">'
                .'<label>'.($de?'Neu, ein Eintrag pro Zeile oder einen Eintrag umbenennen':'New, one per line or rename one entry').'<textarea class="form-control" name="lines"></textarea></label>';
            if ($kind==='names') foreach ($book['topics'] as $key=>$row)
                $html.='<label class="m-2"><input type="checkbox" name="themes[]" value="'.$key.'"'.($key===$topic?' checked':'').'> '.self::h($row['name']).'</label>';
            $html.='<div class="my-2">';
            foreach (['add'=>'＋','rename'=>$de?'Umbenennen':'Rename','enable'=>$de?'Aktivieren':'Enable','disable'=>$de?'Deaktivieren':'Disable','delete'=>$de?'Löschen':'Delete']+
                ($kind==='names'?['assign'=>$de?'Themen ersetzen':'Replace themes']:[]) as $op=>$caption)
                $html.='<button class="btn btn-outline-primary" name="op" value="'.$op.'">'.$caption.'</button>';
            $html.='</div><div style="max-height:50vh;overflow:auto">';
            foreach ($book[$kind] as $key=>$row) {
                if ($kind==='names' && (($topic && !in_array($topic,$row['topics'],true)) || ($q!=='' && mb_stripos($row['name'],$q)===false))) continue;
                $html.='<label class="d-block"><input type="checkbox" name="selected[]" value="'.$key.'"> '.($row['active']?'✓ ':'○ ').self::h($row['name']);
                if ($kind==='names') $html.=' · '.self::h(implode(', ',array_map(static fn($id)=>$book['topics'][$id]['name'],$row['topics'])));
                $html.='</label>';
            }
            $html.='</div></form></details>';
        }
        return $html;
    }

    public static function apply(array &$state,array $pool,string $op,int $id,string $value,string $personal): void
    {
        $invalid=static fn()=>throw new \DomainException('invalid');
        if (!$id && !in_array($op,['unlock','reroll','missing'],true)) $invalid();
        if ($id && !isset($state['rows'][$id])) $invalid();
        foreach ($state['rows'] as $pid=>&$row) {
            if ($id && $id!==$pid) continue;
            if ($op==='unlock' || $op==='lock') {
                $row['fixed']=$op==='lock';
                continue;
            }
            if ($row['fixed']) {
                if ($id) $invalid();
                continue;
            }
            if ($op==='missing' && $row['name']!=='') continue;
            if ($op==='reroll' && $row['source']!=='random') continue;
            if ($op==='restore' || $op==='manual') {
                $name=trim(strip_tags($op==='restore'?$personal:$value));
                if ($name==='' || mb_strlen($name)>80) $invalid();
                foreach ($state['rows'] as $other=>$item) if ($other!==$pid && mb_strtolower($item['name'])===mb_strtolower($name)) $invalid();
                $row['name']=$name;
                $row['source']=$op==='restore'?'personal':'manual';
            } elseif (in_array($op,['missing','draw','reroll'],true)) {
                $name=self::pick($pool,$state['rows'],$state['cfg']['number']);
                if ($name==='') $invalid();
                $row['name']=$name;
                $row['source']='random';
            } else $invalid();
        }
    }

    /** Keep the official roster and its original label independent of name draws. */
    public static function syncTeams(object $t,?array &$boards=null): void
    {
        if (!SeriesTeams::supported($t)) return;
        $db=S::db();
        $tid=(int)$t->id;
        $state=self::read($db,$tid,true);
        $cfg=$state['cfg']['team']??null;
        if (!$cfg) return;
        $labels=$boards!==null?array_column($boards['teams'],'name'):array_column(S::fixedTeams($tid),'team_name','id');
        if ($boards!==null) $labels=array_combine(array_keys($boards['teams']),$labels);
        $rows=array_intersect_key($state['teams']??[],$labels);
        $pool=$cfg['random']?self::pool($db,$cfg):[];
        foreach ($labels as $key=>$name) {
            if (isset($rows[$key]) && $name===$rows[$key]['name']) continue;
            if (!empty($rows[$key]['fixed'])) throw new \DomainException('COM_MATEMATE_SAVE_CONFLICT');
            $rows[$key]=['name'=>$name,'original'=>$name,'fixed'=>false,'source'=>'manual'];
            if ($cfg['random'] && !isset($state['teams'][$key]) && ($name==='' || $name==='Team '.$key)) {
                $draw=self::pick($pool,$rows,$cfg['number']);
                if ($draw!=='') {
                    $rows[$key]['name']=$draw;
                    $rows[$key]['source']='random';
                    if ($boards!==null) $boards['teams'][$key]['name']=$draw;
                    else {
                        $record=(object)['id'=>$key,'team_name'=>$draw];
                        $db->updateObject('#__matemate_teams',$record,'id');
                    }
                }
            }
        }
        $used=array_map('mb_strtolower',array_filter(array_column($rows,'name'),'strlen'));
        if (count($used)!==count(array_unique($used))) throw new \DomainException('COM_MATEMATE_SAVE_CONFLICT');
        $state['teams']=$rows;
        self::store($db,$tid,$state);
    }

    private static function manageTeams(int $tid): bool
    {
        $user=Factory::getApplication()->getIdentity();
        return Rights::configured()?Rights::allows($user,'D10',['tournament'=>$tid]):$user->authorise('core.admin','com_matemate');
    }

    private static function rename(int $tid,array &$state,object $post): void
    {
        $key=$post->getInt('team');
        $t=S::tournament($tid);
        if (!self::manageTeams($tid) || !SeriesTeams::supported($t) || !isset($state['teams'][$key])) throw new \DomainException('invalid');
        $data=['cfg'=>$state['cfg']['team'],'rows'=>$state['teams']];
        $previous=$data['rows'][$key];
        self::apply($data,self::pool(S::db(),$data['cfg']),$post->getCmd('operation'),$key,$post->getString('alias',''),$previous['original']);
        $state['teams']=$data['rows'];
        $name=$state['teams'][$key]['name'];
        if ($t->format==='team_boards') {
            $s=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
            if (($s['teams'][$key]['name']??null)!==$previous['name']) throw new \DomainException('invalid');
            $s['teams'][$key]['name']=$name;
            $record=(object)['id'=>$tid,'rotation_config'=>json_encode($s,JSON_THROW_ON_ERROR)];
            S::db()->updateObject('#__matemate_tournaments',$record,'id');
        } else {
            if ((array_column(S::fixedTeams($tid),'team_name','id')[$key]??null)!==$previous['name']) throw new \DomainException('invalid');
            $record=(object)['id'=>$key,'team_name'=>$name];
            S::db()->updateObject('#__matemate_teams',$record,'id');
        }
    }

    private static function allowed(int $tid): bool
    {
        $user=Factory::getApplication()->getIdentity();
        $t=MateMateService::tournament($tid);
        if (!$t || $t->archived || $t->status==='completed') return false;
        if (!Rights::configured()) return $user->authorise('core.admin','com_matemate');
        foreach (['C01','C03','B03'] as $code) if (!Rights::allows($user,$code,['tournament'=>$tid])) return false;
        return true;
    }

    public static function panel(int $tid): string
    {
        if (!self::allowed($tid)) return '';
        $state=self::read(MateMateService::db(),$tid);
        if (empty($state['rows']) && empty($state['teams'])) return '';
        $de=str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de');
        $html='<details data-signup class="card p-3 my-2"><summary>'.($de?'Kampfnamen':'Aliases').'</summary><p role="status"></p>';
        $form='<form method="post" class="d-flex flex-wrap gap-2 align-items-center mb-2">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="matemate_task" value="event_alias"><input type="hidden" name="owner" value="'.$tid.'">'
            .'<input type="hidden" name="revision" value="'.hash('sha256',serialize($state)).'">';
        $button=static fn($op,$label)=>'<button class="btn btn-outline-secondary" name="operation" value="'.$op.'">'.$label.'</button>';
        $html.=$form.$button('missing',$de?'Lücken füllen':'Fill gaps').$button('reroll',$de?'Zufallsnamen neu losen':'Redraw random names')
            .$button('unlock',$de?'Alle lösen':'Unlock all').'</form>';
        foreach (MateMateService::tournamentPlayers($tid) as $p) {
            $pid=(int)$p->player_id;
            $row=$state['rows'][$pid]??null;
            if (!$row) continue;
            $source=$de?(['personal'=>'Profil','manual'=>'Manuell','random'=>'Los'][$row['source']]??'Wunsch'):$row['source'];
            $html.=$form.'<input type="hidden" name="player" value="'.$pid.'"><label>'.self::h($p->snapshot_first.' '.$p->snapshot_last).' · '.$source
                .'<input class="form-control" name="alias" maxlength="80" value="'.self::h($row['name']).'"'.($row['fixed']?' readonly':'').'></label>';
            $html.=($row['fixed']?$button('unlock',$de?'Lösen':'Unlock'):$button('manual',$de?'Speichern':'Save').$button('draw',$de?'Auslosen':'Draw')
                .$button('restore',$de?'Profilname':'Profile alias').$button('lock',$de?'Fixieren':'Lock')).'</form>';
        }
        if (!empty($state['teams']) && self::manageTeams($tid)) {
            $html.='<h4>'.($de?'Teamnamen':'Team names').'</h4>';
            foreach ($state['teams'] as $id=>$row) {
                $html.=$form.'<input type="hidden" name="team" value="'.$id.'"><label>Team '.(int)$id.' · '.self::h($row['original'])
                    .'<input class="form-control" name="alias" maxlength="80" value="'.self::h($row['name']).'"'.($row['fixed']?' readonly':'').'></label>';
                $html.=($row['fixed']?$button('unlock',$de?'Lösen':'Unlock'):$button('manual',$de?'Speichern':'Save').$button('draw',$de?'Auslosen':'Draw')
                    .($row['original']!==''?$button('restore',$de?'Ursprung':'Original'):'').$button('lock',$de?'Fixieren':'Lock')).'</form>';
            }
        }
        return $html.'</details>';
    }

    public static function respond(object $app): void
    {
        $db=MateMateService::db();
        $post=$app->getInput()->post;
        $tid=$post->getInt('owner',0);
        $de=str_starts_with($app->getLanguage()->getTag(),'de');
        try {
            if (!\Joomla\CMS\Session\Session::checkToken('post') || !self::allowed($tid)) throw new \RuntimeException();
            UpdateGuard::lock($db);
            try {
                Archive::atomic($db,static function() use ($tid,$db,$post) {
                    $db->setQuery("SELECT id FROM #__matemate_tournaments WHERE id=$tid FOR UPDATE")->loadResult();
                    if (!self::allowed($tid)) throw new \RuntimeException();
                    $state=self::read($db,$tid,true);
                    if (!hash_equals(hash('sha256',serialize($state)),$post->getString('revision',''))) throw new \RuntimeException();
                    if ($post->getInt('team')) {
                        self::rename($tid,$state,$post);
                        self::store($db,$tid,$state);
                        return;
                    }
                    $pid=$post->getInt('player',0);
                    $personal='';
                    if ($pid) {
                        $snapshot=$db->setQuery("SELECT id,snapshot_nickname FROM #__matemate_tournament_players WHERE tournament_id=$tid AND player_id=$pid")->loadObject();
                        if (!$snapshot || $snapshot->id!=($state['rows'][$pid]['entry']??0)) throw new \RuntimeException();
                        $personal=(string)$snapshot->snapshot_nickname;
                    }
                    self::apply($state,self::pool($db,$state['cfg']),$post->getCmd('operation'),$pid,$post->getString('alias',''),$personal);
                    self::store($db,$tid,$state);
                });
            } finally {UpdateGuard::unlock($db);}
            $result=['html'=>self::panel($tid),'message'=>$de?'Gespeichert':'Saved'];
        } catch (\Throwable $e) {
            $result=['error'=>$de?'Name oder Themenauswahl prüfen. Bei geändertem Stand neu laden.':'Check name and themes. Reload if outdated.'];
        }
        $app->setHeader('Content-Type','application/json',true);
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->sendHeaders();
        echo json_encode($result,JSON_THROW_ON_ERROR);
        $app->close();
    }

    public static function edit(object $post): void
    {
        $user=Factory::getApplication()->getIdentity();
        if (!$user->authorise('core.admin','com_matemate')) throw new \RuntimeException('Access denied',403);
        $db=MateMateService::db();
        Archive::atomic($db,static function() use ($db,$post) {
            $book=self::read($db,0,true);
            $kind=$post->getCmd('kind');
            $op=$post->getCmd('op');
            $ids=array_unique(array_map('intval',$post->get('selected',[],'array')));
            $topics=array_values(array_unique(array_map('intval',$post->get('themes',[],'array'))));
            $lines=array_values(array_filter(array_map('trim',preg_split('/\R/u',$post->getString('lines',''))),'strlen'));
            $invalid=static fn()=>throw new \DomainException('COM_MATEMATE_RANK_INVALID');
            if (!hash_equals(hash('sha256',serialize($book)),$post->getString('revision',''))
                || !in_array($kind,['topics','names'],true) || array_diff($ids,array_keys($book[$kind]))
                || array_diff($topics,array_keys($book['topics'])) || ($op!=='add' && !$ids)) $invalid();
            if ($kind==='names' && in_array($op,['assign','add'],true) && !$topics) $invalid();
            if ($op==='add') {
                if (!$lines) $invalid();
                foreach ($lines as $name) $book[$kind][]=['name'=>$name,'active'=>true,'topics'=>$topics];
            } else foreach ($ids as $id) {
                if ($op==='delete') {
                    if ($kind==='topics') foreach ($book['names'] as &$name) $name['topics']=array_values(array_diff($name['topics'],[$id]));
                    unset($name,$book[$kind][$id]);
                } elseif ($op==='rename' && count($ids)===1 && count($lines)===1) $book[$kind][$id]['name']=$lines[0];
                elseif ($op==='assign' && $kind==='names') $book[$kind][$id]['topics']=$topics;
                elseif (in_array($op,['enable','disable'],true)) $book[$kind][$id]['active']=$op==='enable';
                else $invalid();
            }
            $seen=[];
            foreach ($book[$kind] as $row) {
                $key=mb_strtolower($row['name']);
                if (isset($seen[$key]) || mb_strlen($key)>80) $invalid();
                $seen[$key]=true;
            }
            self::store($db,0,$book);
        });
    }
}


