<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
require_once __DIR__.'/Signup.php';

final class SignupDesk
{
    private const TABLE='#__matemate_signups';

    public static function migrate(object $db): void
    {
        $db->setQuery('CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tournament_id INT UNSIGNED NULL UNIQUE, calendar_id INT UNSIGNED NULL UNIQUE,
            revision INT UNSIGNED NOT NULL, payload MEDIUMTEXT NOT NULL,
            FOREIGN KEY (tournament_id) REFERENCES #__matemate_tournaments(id) ON DELETE CASCADE,
            FOREIGN KEY (calendar_id) REFERENCES #__matemate_calendar(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
    }

    private static function label(string $de,string $en): string
    {
        return str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de')?$de:$en;
    }

    private static function unit(string $kind,int $id): string
    {
        $user=Factory::getApplication()->getIdentity();
        if ($id<=0 || $user->guest || !Factory::getApplication()->isClient('administrator')) throw new \DomainException('access');
        if ($kind==='calendar' && ClubCalendar::signupAccess($id)) return 'person';
        if ($kind!=='tournament') throw new \DomainException('access');
        $t=S::tournament($id);
        if (!$t || $t->archived || $t->status==='completed') throw new \DomainException('access');
        if (Rights::configured()) {
            foreach (['A04','D02','B03'] as $code) TaskRights::demand($user,$code,['tournament'=>$id]);
            if (!$t->published) TaskRights::demand($user,'C01',['tournament'=>$id]);
        } elseif (!$user->authorise('core.admin','com_matemate')) throw new \DomainException('access');
        if ($t->format==='team_boards') return 'team';
        if (S::isSingle($t) || S::isRandom($t) || S::isDyp($t)) return 'player';
        return 'pair';
    }

    private static function load(string $kind,int $id,bool $lock): ?object
    {
        if (!in_array($kind,['calendar','tournament'],true) || $id<=0) throw new \DomainException('invalid');
        $db=S::db();
        if ($lock) {
            $owner=$kind==='calendar'?'calendar':'tournaments';
            if (!$db->setQuery("SELECT id FROM #__matemate_$owner WHERE id=$id FOR UPDATE")->loadResult())
                throw new \DomainException('invalid');
        }
        return $db->setQuery('SELECT * FROM '.self::TABLE." WHERE {$kind}_id=$id".($lock?' FOR UPDATE':''))->loadObject();
    }

    private static function state(?object $record,string $unit): array
    {
        if ($record) return json_decode($record->payload,true,64,JSON_THROW_ON_ERROR);
        return Signup::start($unit,['verify'=>(bool)ComponentHelper::getParams('com_matemate')->get('signup_verify',1)]);
    }

    public static function panel(string $kind,int $id): string
    {
        if (!$id) return '';
        try { $unit=self::unit($kind,$id); } catch (\RuntimeException|\DomainException $e) {return '';}
        $record=self::load($kind,$id,false);
        $s=self::state($record,$unit);
        Signup::expire($s,time());
        $cfg=$s['cfg'];
        $t=self::label(...);
        $h=S::h(...);
        $form='<form method="post" class="d-flex flex-wrap gap-2 align-items-end mb-3">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="matemate_task" value="signup_admin"><input type="hidden" name="kind" value="'.$kind.'">'
            .'<input type="hidden" name="owner" value="'.$id.'"><input type="hidden" name="revision" value="'.(int)($record->revision??0).'">';
        $button=static fn($action,$label)=>'<button type="submit" class="btn btn-outline-primary" name="operation" value="'.$action.'">'.$label.'</button>';
        $html='<details data-signup class="card p-3 my-3"><summary>'.$t('Voranmeldungen','Pre-registration').' · '.Signup::used($s).' / '.($cfg['limit']?:'∞').'</summary>'
            .'<p role="status"></p>'.$form;
        foreach (['enabled'=>$t('Aktiv','Enabled'),'verify'=>$t('E-Mail bestätigen','Verify email'),'auto'=>$t('Automatisch freigeben','Auto approve'),
            'wait'=>$t('Warteliste','Waitlist'),'promote'=>$t('Automatisch nachrücken','Auto promote'),
            'notify'=>$t('Statusmail','Status email')] + ($unit==='person'?['companions'=>$t('Begleitung','Companions')]:[]) as $key=>$label)
            $html.='<label><input type="checkbox" name="cfg['.$key.']" value="1"'.($cfg[$key]?' checked':'').'> '.$label.'</label>';
        foreach (['opens'=>$t('Beginn','Start'),'closes'=>$t('Anmeldeschluss','Deadline')] as $key=>$label)
            $html.='<label>'.$label.' (UTC)<input type="datetime-local" class="form-control" name="'.$key.'" value="'.($cfg[$key]?gmdate('Y-m-d\TH:i',$cfg[$key]):'').'"></label>';
        $html.='<label>'.$t('Limit (0 unbegrenzt)','Limit (0 unlimited)').'<input class="form-control" type="number" min="0" name="capacity" value="'.$cfg['limit'].'"></label>'
            .$button('configure',$t('Speichern','Save')).'</form>';
        if ($cfg['enabled']) {
            $html.=$form.'<label>'.(in_array($unit,['pair','team'],true)?$t('Teamname','Team name'):'Name').'<input class="form-control" required name="person" maxlength="120"></label>'
                .'<label>E-Mail<input type="email" required name="email" class="form-control"></label>'
                .($cfg['companions']?'<label>'.$t('Begleitpersonen','Companions').'<input class="form-control" type="number" min="0" max="99" name="extra" value="0"></label>':'')
                .$button('add',$t('Voranmelden','Register')).'</form>';
        }
        $labels=['unverified'=>$t('E-Mail unbestätigt','Unverified'),'review'=>$t('Prüfung ausstehend','Review pending'),
            'confirmed'=>$t('Bestätigt','Confirmed'),'waiting'=>$t('Warteliste','Waiting'),'withdrawn'=>$t('Zurückgezogen','Withdrawn'),
            'expired'=>$t('Abgelaufen','Expired'),'rejected'=>$t('Abgelehnt','Rejected')];
        foreach ($s['rows'] as $key=>$r) {
            $html.=$form.'<input type="hidden" name="entry" value="'.$key.'"><strong>'.$h($r['name']).' × '.$r['size'].'</strong> '.$labels[$r['state']];
            if (in_array($r['state'],['review','waiting'],true)) $html.=$button('approve',$t('Freigeben','Approve'));
            if ($r['state']==='unverified') $html.=$button('resend',$t('Erneut senden','Resend'));
            if ($r['state']==='confirmed') $html.=$button('present',($r['present']?'✓ ':'').$t('Anwesend','Present'));
            if (in_array($r['state'],['review','waiting','unverified','confirmed'],true))
                $html.=$button('reject',$t('Ablehnen','Reject')).$button('withdraw',$t('Zurückziehen','Withdraw'));
            $html.='</form>';
        }
        return $html.'</details>';
    }

    private static function mail(string $kind,int $owner,int $id,array $row,array $tokens): bool
    {
        $params=ComponentHelper::getParams('com_matemate');
        $recipient=$params->get('signup_test',0)?trim((string)$params->get('signup_sink','')):$row['email'];
        if (!filter_var($recipient,FILTER_VALIDATE_EMAIL)) return false;
        $body=self::label('Voranmeldung','Pre-registration').' · '.$row['state'];
        foreach ($tokens as $op=>$value) {
            $body.="\n".($op==='verify'?self::label('Bestätigen (24 Stunden)','Verify (24 hours)'):self::label('Zurückziehen','Withdraw'))."\n"
                .Uri::root().'index.php?'.http_build_query(['option'=>'com_matemate','signup_link'=>$op,'kind'=>$kind,'owner'=>$owner,'entry'=>$id,'key'=>$value]);
        }
        try {
            $mail=Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mail->addRecipient($recipient);
            $mail->setSubject(self::label('Voranmeldung','Pre-registration').' · MateMate Chess');
            $mail->setBody($body);
            return $mail->send()===true;
        } catch (\Throwable $e) {return false;}
    }

    private static function timestamp(string $value): int
    {
        if ($value==='') return 0;
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new \DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d\TH:i')!==$value) throw new \DomainException('window');
        return $date->getTimestamp();
    }

    private static function write(object $post,bool $public): bool
    {
        $kind=$post->getCmd('kind');
        $owner=$post->getInt('owner');
        $op=$post->getCmd('operation');
        $id=$post->getInt('entry');
        $now=time();
        if ($public && !in_array($op,['verify','withdraw'],true)) throw new \DomainException('invalid');
        $db=S::db();
        $messages=[];
        UpdateGuard::lock($db);
        try {
            Archive::atomic($db,static function() use ($db,$kind,$owner,$op,$post,$public,$id,$now,&$messages) {
                $record=self::load($kind,$owner,true);
                if ($public && !$record) throw new \DomainException('invalid');
                $unit=$public?'':self::unit($kind,$owner);
                $s=self::state($record,$unit);
                $revision=(int)($record->revision??0);
                if (!$public && $revision!==$post->getInt('revision',-1)) throw new \DomainException('stale');
                $before=$s['rows'];
                Signup::expire($s,$now);
                $tokens=[];
                if ($public) {
                    Signup::change($s,$id,$op,$now,$post->getString('key',''));
                } elseif ($op==='configure') {
                    $flags=$post->get('cfg',[],'array');
                    $changes=[];
                    foreach (['enabled','verify','auto','wait','promote','notify','companions'] as $key) $changes[$key]=!empty($flags[$key]);
                    Signup::configure($s,$changes+['limit'=>$post->getInt('capacity',-1),
                        'opens'=>self::timestamp($post->getString('opens')),'closes'=>self::timestamp($post->getString('closes'))]);
                } elseif ($op==='add') {
                    $tokens=Signup::add($s,['name'=>$post->getString('person'),'email'=>$post->getString('email'),'extra'=>$post->getInt('extra')],$now);
                    $id=array_key_last($s['rows']);
                } elseif ($op==='resend') {
                    if (($s['rows'][$id]['state']??null)!=='unverified') throw new \DomainException('invalid');
                    $tokens=Signup::credentials($s,$id,$now);
                } else {
                    if (!in_array($op,['approve','withdraw','reject','present'],true)) throw new \DomainException('invalid');
                    Signup::change($s,$id,$op,$now);
                }
                foreach ($s['rows'] as $index=>$row) {
                    if (($index===$id && isset($tokens['verify'])) || ($s['cfg']['notify'] && ($before[$index]['state']??null)!==$row['state']))
                        $messages[$index]=[$row,$index===$id?$tokens:[]];
                }
                if ($messages) {
                    $s['mail']=array_values(array_filter($s['mail']??[],static fn($when)=>$when>$now-3600));
                    if (count($s['mail'])+count($messages)>100) throw new \DomainException('cooldown');
                    foreach ($messages as $_) $s['mail'][]=$now;
                }
                $s['log'][]=[$now,$public?0:(int)Factory::getApplication()->getIdentity()->id,$op,$id];
                $item=(object)[$kind.'_id'=>$owner,'revision'=>$revision+1,'payload'=>json_encode($s,JSON_THROW_ON_ERROR)];
                if ($record) $db->updateObject(self::TABLE,$item,$kind.'_id');
                else $db->insertObject(self::TABLE,$item);
            });
        } finally { UpdateGuard::unlock($db); }
        $ok=true;
        foreach ($messages as $key=>[$row,$tokens]) if (!self::mail($kind,$owner,$key,$row,$tokens)) $ok=false;
        return $ok;
    }

    public static function respond(object $app,bool $public): void
    {
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->setHeader('Referrer-Policy','no-referrer',true);
        $app->setHeader('Content-Type',$public?'text/html; charset=utf-8':'application/json',true);
        $app->sendHeaders();
        $request=$app->getInput();
        if ($public && $request->getMethod()==='GET') {
            $op=$request->getCmd('signup_link');
            $label=$op==='verify'?self::label('Anmeldung bestätigen','Confirm registration'):self::label('Anmeldung zurückziehen','Withdraw registration');
            echo '<form method="post" action="index.php?option=com_matemate">'.HTMLHelper::_('form.token').'<input type="hidden" name="matemate_task" value="signup_link">';
            foreach (['operation'=>$op,'kind'=>$request->getCmd('kind'),'owner'=>$request->getInt('owner'),'entry'=>$request->getInt('entry'),'key'=>$request->getString('key')] as $k=>$v)
                echo '<input type="hidden" name="'.$k.'" value="'.S::h($v).'">';
            echo '<button>'.$label.'</button></form>';
            $app->close();
            return;
        }
        try {
            if ($request->getMethod()!=='POST' || !Session::checkToken('post')) throw new \DomainException('invalid');
            $post=$request->post;
            $ok=self::write($post,$public);
            $message=$ok?self::label('Gespeichert','Saved'):self::label('Gespeichert, Mailversand fehlgeschlagen','Saved, mail delivery failed');
            $result=['message'=>$message];
            if (!$public) $result['html']=self::panel($post->getCmd('kind'),$post->getInt('owner'));
        } catch (\Throwable $e) {
            $result=['error'=>$public?self::label('Link ungültig oder abgelaufen.','Invalid or expired link.'):
                match ($e->getMessage()) {
                    'stale'=>self::label('Stand geändert. Bitte neu laden.','State changed. Reload.'),
                    'duplicate'=>self::label('Bereits angemeldet.','Already registered.'),
                    'limit','full'=>self::label('Kapazität prüfen.','Check capacity.'),
                    'cooldown'=>self::label('Versandpause. Bitte später erneut versuchen.','Please retry later.'),
                    default=>self::label('Eingaben, Rechte und Anmeldezeit prüfen.','Check fields, permissions and registration period.')
                }];
        }
        echo $public?S::h($result['message']??$result['error']):json_encode($result,JSON_THROW_ON_ERROR);
        $app->close();
    }
}
