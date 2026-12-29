<?php
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
use MateMate\Component\MateMate\Administrator\Service\AdminRenderer;
use MateMate\Component\MateMate\Site\Service\SiteRenderer;

check('Profile privacy is live across rankings, partners, events and series, independent of management access', static function () use ($db) {
    $oldRights=Factory::$rights;
    $oldGuest=Factory::$guest;
    try {
        Factory::$guest=false;
        Factory::$rights=['*'];
        $site=new SiteRenderer();
        $admin=new AdminRenderer();
        $firstProfile=['first_name'=>'Lena','last_name'=>'ProtectedOne','nickname'=>'RestrictedAlias','active'=>1];
        $privateProfile=['first_name'=>'Renate','last_name'=>'ProtectedTwo','nickname'=>'SecretAlias','active'=>1];
        $first=S::savePlayer($firstProfile);
        $hidden=S::savePlayer($privateProfile);
        $a=S::savePlayer(['first_name'=>'Adam','last_name'=>'VisibleOne','active'=>1]);
        $b=S::savePlayer(['first_name'=>'Bob','last_name'=>'VisibleTwo','active'=>1]);
        $tid=S::createTournament(['title'=>'Privacy fixture','rating_mode'=>'unrated','rounds'=>1,'format'=>'swiss_fixed','nickname_only'=>0,'published'=>1],1);
        S::addParticipants($tid,[$first,$a,$hidden,$b]);
        seedMatches($tid,[$first,$a],[$hidden,$b],[true]);
        $db->sql('UPDATE #__matemate_teams SET team_name=? WHERE tournament_id=?',['ProtectedOne and ProtectedTwo',$tid]);
        if(!str_contains($site->render('tournament',$tid),'ProtectedTwo')) throw new RuntimeException('Full default name missing');
        S::savePlayer($firstProfile+['public_visibility'=>'first'],$first);
        S::savePlayer($privateProfile+['public_visibility'=>'hidden'],$hidden);
        S::savePlayer($privateProfile,$hidden); // Omission must not widen visibility.
        foreach ([$admin->render('players',$hidden),$site->render('manage',$tid)] as $adminPage) {
            if(!str_contains($adminPage,'ProtectedTwo')) throw new RuntimeException('Director lost names');
        }
        S::finalizeTournament($tid);
        $series=SeriesService::save(0,'Privacy cup',1,0,1,'10',true);
        SeriesService::link($series,$tid);
        if(SeriesService::results($series,false)['names'][$hidden]!=='Renate ProtectedTwo') throw new RuntimeException('Admin series name missing');
        $ko=S::createTournament(['title'=>'Private KO','format'=>'single_ko','published'=>1],1);
        S::addParticipants($ko,[$first,$a,$hidden]);
        S::nextRound($ko);
        S::addPointAdjustment($ko,$hidden,0.5,'Renate ProtectedTwo',1);
        if (!str_contains($site->render('manage',$ko),'Renate ProtectedTwo')) throw new RuntimeException('Director KO labels');
        Factory::$rights=[];
        Factory::$guest=true;
        foreach (['players'=>0,'ranking'=>0,'tournament'=>$tid,'series'=>$series,'player'=>$b] as $view=>$id) {
            $page=$site->render($view,$id);
            foreach (['ProtectedOne','ProtectedTwo','Renate','RestrictedAlias','SecretAlias'] as $name) {
                if(str_contains($page,$name)) throw new RuntimeException("Name leaked on $view");
            }
            if(preg_match('/view=player(?:&amp;|&)id=(?:'.$first.'|'.$hidden.')(?:\D|$)/',$page)) throw new RuntimeException("Profile link on $view");
            if($view!=='player' && !str_contains($page,'Lena')) throw new RuntimeException("First name on $view");
            if(in_array($view,['tournament','series','player'],true) && !str_contains($page,'R.')) throw new RuntimeException("Initial on $view");
        }
        $bracket=$site->render('tournament',$ko);
        if(!str_contains($bracket,'matemate-bracket') || !str_contains($bracket,'Lena') || !str_contains($bracket,'R.')
            || str_contains($bracket,'Renate') || str_contains($bracket,'ProtectedOne') || str_contains($bracket,'ProtectedTwo')) {
            throw new RuntimeException('KO bracket or adjustment disclosed a restricted identity');
        }
        foreach([$first,$hidden] as $id) {
            if($site->render('player',$id)!==$site->render('player',999999)) throw new RuntimeException('Direct profile');
        }
        foreach ([1,0] as $directory) foreach ([1,0] as $ranking) {
            $data=['first_name'=>'Adam','last_name'=>'VisibleOne','active'=>1,'club'=>'PrivateClub111'];
            S::savePlayer($data+['show_directory'=>$directory,'show_ranking'=>$ranking],$a);
            S::savePlayer($data,$a);
            $rank=$site->render('ranking');
            $event=$site->render('tournament',$tid);
            if (str_contains($site->render('players'),'VisibleOne') !== (bool)$directory
                || str_contains($rank,'VisibleOne') !== (bool)$ranking
                || ($site->render('player',$a)!==$site->render('player',999999)) !== (bool)$directory
                || !str_contains($event,'VisibleOne') || !str_contains($site->render('series',$series),'VisibleOne')
                || (!$directory && (str_contains($rank,'PrivateClub111') || preg_match('/view=player(?:&amp;|&)id='.$a.'(?:\D|$)/',$event.$rank)))) {
                throw new RuntimeException("Public visibility $directory / $ranking");
            }
        }
        $revision=static fn($id)=>\MateMate\Component\MateMate\Administrator\Shared\PlayerProfile::visibilityRevision(S::player($id));
        $batch=['visibility'=>[$a=>$revision($a),$b=>$revision($b)],'confirmed'=>1,'show_directory'=>'1'];
        $save=static fn($post)=>S::playerVisibility(Factory::getApplication()->getIdentity(),new \Joomla\CMS\TestInput($post));
        try { $save($batch); return false; } catch (DomainException $expected) {}
        Factory::$guest=false;
        Factory::$rights=['*'];
        foreach ([['confirmed'=>0],['visibility'=>[$a=>$revision($a),$b=>'stale']],['show_directory'=>'2']] as $invalid) {
            try { $save($invalid+$batch); return false; } catch (DomainException $expected) {}
            if (S::player($a)->show_directory) return false;
        }
        $save($batch);
        if (!S::player($a)->show_directory || S::player($a)->show_ranking || !S::player($b)->show_ranking) return false;
        $edit=static fn($post)=>\MateMate\Component\MateMate\Administrator\Shared\TournamentActions::execute(
            'save_player',new \Joomla\CMS\TestInput([], $post+['id'=>$a,'membership_status'=>'unknown','permit_status'=>'unknown','show_directory'=>'1','show_ranking'=>'0']+$data));
        $old=$revision($a);
        $save(['visibility'=>[$a=>$old],'confirmed'=>1,'show_directory'=>'0']);
        foreach ([['visibility_revision'=>$old],[]] as $stale) {
            try { $edit($stale); throw new RuntimeException('Stale edit accepted'); } catch (DomainException $expected) {}
            if (S::player($a)->show_directory) return false;
        }
        $edit(['visibility_revision'=>$revision($a)]);
        return S::player($a)->show_directory && !S::player($a)->show_ranking;
    } finally {
        Factory::$rights=$oldRights;
        Factory::$guest=$oldGuest;
    }
});
