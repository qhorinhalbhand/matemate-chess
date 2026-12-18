<?php
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use Joomla\CMS\Factory;

check('Chess960 profile separates real rated results, public history and private totals',function()use($renderer){
    $a=S::savePlayer(['first_name'=>'Check','last_name'=>'Profile','active'=>1]);
    $b=S::savePlayer(['first_name'=>'Other','last_name'=>'Profile','active'=>1]);
    if (S::playerRatingStats(S::player($a))['chess960']['played']!==0) return false;
    foreach ([['white',1,'auto'],['draw',1,'auto'],['black',0,'auto'],['white_forfeit',1,'auto'],['white',1,'unrated']] as $i=>[$score,$published,$mode]){
        $tid=S::createTournament(['title'=>'RatingEvent'.$i,'format'=>'single_swiss','discipline'=>'960','rounds'=>1,'published'=>$published,'rating_mode'=>$mode,'event_time'=>'17:00'],1);
        S::addParticipants($tid,[$a,$b]); S::nextRound($tid,false,0,'manual',[[$a,$b]]);
        S::setSingleResult($tid,(int)S::singleGames($tid)[0]->id,$score,'',1,true);
        S::finalizeTournament($tid);
    }
    $stats=S::playerRatingStats(S::player($a))['chess960'];
    $html=$renderer->render('player',$a);
    return $stats['played']===3 && $stats['wins']===1 && $stats['draws']===1 && $stats['losses']===1
        && $stats['peak']>1500 && !str_contains($html,'RatingEvent2') && str_contains($html,'mm-glicko2')
        && str_contains($html,'Chess960-ELO · COM_MATEMATE_PROFILE_CHANGES') && str_contains($html,'Chess960-ELO: 1500');
});
check('Directory rating rows and ranking filters use full public set',function()use($renderer){
    foreach ([['A',0,2000],['B',1800,1700],['C',1700,1800]] as [$last,$dwz,$elo]) {
        S::savePlayer(['first_name'=>'SortMe','last_name'=>$last,'dwz'=>$dwz,'elo'=>$elo,'club'=>'TestTeam','gender'=>'f','birth_year'=>date('Y')-12,'active'=>1]);
    }
    $names=static function($html){preg_match_all('/SortMe ([ABC])</',$html,$matches);return implode('',$matches[1]);};
    try {
        Factory::$request=[];
        $html=$renderer->render('players');
        if ($names($html)!=='BCA'||!str_contains($html,'mm_sort=elo')) return false;
        Factory::$request=['mm_sort'=>'name','mm_dir'=>'desc'];
        if ($names($renderer->render('players'))!=='CBA') return false;
        Factory::$request=['mm_sort'=>'elo','mm_dir'=>'asc'];
        if ($names($renderer->render('players'))!=='BCA') return false;
        Factory::$request=['mm_sort'=>'dwz','mm_dir'=>'asc'];
        if ($names($renderer->render('players'))!=='CBA') return false;
        Factory::$request=['mm_club'=>'TestTeam','mm_age'=>'u18','mm_gender'=>'f'];
        if ($names($renderer->render('ranking'))!=='BCABCA') return false;
        Factory::$request['mm_age']='senior';
        if ($names($renderer->render('ranking'))!=='') return false;
        Factory::$request['mm_age']='u18';
        Factory::$request['mm_gender']='m';
        if ($names($renderer->render('ranking'))!=='') return false;
        Factory::$request['mm_gender']='f';
        Factory::$request['mm_regular']=1;
        return $names($renderer->render('ranking'))==='';
    } finally { Factory::$request=[]; }
});

check('Rounded Tandem ties use DWZ, then full surname and given name',function()use($renderer){
    foreach ([['Meyer A',1400,1500.4],['Meyer',1400,1500.3],['Zulu',1500,1500.1]] as [$last,$dwz,$rating]){
        S::savePlayer(['first_name'=>'RoundTest','last_name'=>$last,'dwz'=>$dwz,'tandem_elo'=>$rating,'active'=>1]);
    }
    preg_match_all('/RoundTest ([^<]+)</',$renderer->render('ranking'),$matches);
    return array_slice($matches[1],0,3)===['Zulu','Meyer','Meyer A'];
});

check('Public filters preserve rating places and only search visible names',function()use($renderer){
    foreach ([['Černý','Péña',18,'full',1800],['Ábel','Đorđe',12,'full',1300],['SecretLast','SecretAlias',12,'first',1600],['HiddenLast','HiddenAlias',12,'hidden',1500]] as [$last,$alias,$age,$visibility,$rating]) {
        S::savePlayer(['first_name'=>'PublicTest','last_name'=>$last,'nickname'=>$alias,'club'=>'FilterClub','gender'=>'d','birth_year'=>date('Y')-$age,'active'=>1,'public_visibility'=>$visibility,'dwz'=>$rating]);
    }
    try {
        Factory::$request=['mm_club'=>'FilterClub','mm_gender'=>'d','mm_age'=>'u18','mm_q'=>'publictest','mm_sort'=>'name','mm_dir'=>'asc'];
        $html=$renderer->render('ranking');
        if (!str_contains($html,'data-mm-results') || !preg_match('~<td>2</td><td><a [^>]+>PublicTest Ábel<.*?<td>1</td><td><a [^>]+>PublicTest Černý<~s',$html)
            || substr_count($html,'PublicTest')!==4) return false;
        Factory::$request['mm_q']='Dorde';
        $html=$renderer->render('ranking');
        if (!preg_match('~<td>2</td><td><a [^>]+>PublicTest Ábel<~',$html) || str_contains($html,'PublicTest Černý')) return false;
        Factory::$request['mm_q']='publictest';
        Factory::$request['mm_age']='u14';
        $html=$renderer->render('ranking');
        if (!str_contains($html,'PublicTest Ábel') || str_contains($html,'PublicTest Černý')) return false;
        foreach (['players','ranking'] as $view) {
            Factory::$request=['mm_q'=>'pena'];
            $html=$renderer->render($view);
            if (!str_contains($html,'PublicTest Černý') || str_contains($html,'PublicTest Ábel')) return false;
            foreach (['secretalias','secretlast','hiddenalias','hiddenlast'] as $q) {
                Factory::$request=['mm_q'=>$q];
                if (str_contains($renderer->render($view),'PublicTest')) return false;
            }
        }
        return true;
    } finally { Factory::$request=[]; }
});
