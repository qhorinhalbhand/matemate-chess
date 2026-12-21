<?php
use Joomla\CMS\Factory;
use Joomla\CMS\TestInput;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;
use MateMate\Component\MateMate\Administrator\Shared\Venues;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Service\AdminRenderer;
use MateMate\Component\MateMate\Site\Service\SiteRenderer;

check('Venue directory access, public rendering and frontend role separation',static function () {
    $old=[Factory::$rights,Factory::$guest];
    try {
        Factory::$guest=false;
        Factory::$rights=['core.manage','matemate.organize'];
        $id=Venues::save(0,['name'=>'Hall & Club','internal_notes'=>'Secret key','active'=>'1']);
        $html=(new AdminRenderer())->render('venues',$id);
        if (str_contains($html,'Secret key') || str_contains($html,'venue[internal_notes]')) return false;
        Factory::$rights[]='core.admin';
        $html=(new AdminRenderer())->render('venues',$id);
        if (!str_contains($html,'Secret key') || !str_contains($html,'test-token')) return false;
        $event=S::createTournament(['title'=>'Tandem','format'=>'monster_dyp','published'=>1,'venue'=>['mode'=>'saved','id'=>$id]],1);
        Factory::$rights=['matemate.run'];
        $user=Factory::getApplication()->getIdentity();
        if (!Rules::canFrontendTask($user,'change_venue') || Rules::canFrontendTask($user,'save_venue')
            || Rules::canAdminTask($user,'save_venue')) return false;
        try { Venues::choice(new TestInput(['venue'=>['store'=>1]]),$user,true); return false; }
        catch (DomainException) {}
        $site=new SiteRenderer();
        $html=$site->render('manage',$event);
        if (!str_contains($html,'change_venue') || str_contains($html,'venue[store]') || str_contains($html,'Secret key')) return false;
        Factory::$guest=true;
        $html=$site->render('tournament',$event);
        return str_contains($html,'Hall &amp; Club') && !str_contains($html,'Secret key') && !str_contains($html,'change_venue');
    } finally {
        [Factory::$rights,Factory::$guest]=$old;
    }
});
