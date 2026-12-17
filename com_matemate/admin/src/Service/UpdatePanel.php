<?php
namespace MateMate\Component\MateMate\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Updater\Updater;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo;
use MateMate\Component\MateMate\Administrator\Shared\UpdateGuard as Guard;

final class UpdatePanel
{
    private const RELEASES = 'https://github.com/qhorinhalbhand/matemate-chess/releases';
    private const ERROR = 'com_matemate.update.error';

    private static function label(string $key): string
    {
        return Text::_('COM_MATEMATE_UPDATE_'.$key);
    }

    private static function site(): object
    {
        $rows = S::db()->setQuery("SELECT s.*, x.extension_id,
            (SELECT COUNT(*) FROM #__update_sites_extensions y WHERE y.update_site_id=s.update_site_id) AS links
            FROM #__extensions e JOIN #__update_sites_extensions x ON x.extension_id=e.extension_id
            JOIN #__update_sites s ON s.update_site_id=x.update_site_id
            WHERE e.type='component' AND e.element='com_matemate'")->loadObjectList();
        if (count($rows)!==1 || (int)$rows[0]->links!==1 || $rows[0]->type!=='extension'
            || !empty($rows[0]->extra_query) || !in_array($rows[0]->location,Guard::CHANNELS,true)) {
            throw new \DomainException(self::label('SOURCE'));
        }
        return $rows[0];
    }

    private static function stability(): int
    {
        return (int)ComponentHelper::getParams('com_installer')->get('minimum_stability',Updater::STABILITY_STABLE);
    }

    // DisplayController verifies POST token and holds the update site mutex.
    public static function execute(string $task): string
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        if (!Guard::allowed($user)) throw new \DomainException(Text::_('JERROR_ALERTNOAUTHOR'));
        $post = $app->getInput()->post;
        $session = $app->getSession();
        $db = S::db();
        if ($task === 'software_approve') {
            $to = $post->getString('target','');
            $events = array_keys(Guard::active($db));
            if (!$events || $post->getInt('confirm')!==1 || !Guard::upgrade(ReleaseInfo::VERSION,$to)
                || implode(',',$events)!==$post->getString('events')) {
                throw new \DomainException(self::label('INVALID'));
            }
            $session->set(Guard::SESSION, Guard::grant((int)$user->id,ReleaseInfo::VERSION,$to,$events,time()));
            return self::label('APPROVED');
        }
        $site = self::site();
        $id = (int)$site->update_site_id;
        $eid = (int)$site->extension_id;
        if ($task === 'software_settings') {
            $channel = $post->getCmd('channel');
            if (!isset(Guard::CHANNELS[$channel])) throw new \DomainException(self::label('INVALID'));
            $enabled = (int)($post->getInt('automatic')===1);
            $db->transactionStart();
            try {
                $db->setQuery('UPDATE #__update_sites SET location='.$db->quote(Guard::CHANNELS[$channel])
                    .", enabled=$enabled, last_check_timestamp=0 WHERE update_site_id=$id")->execute();
                $db->setQuery("DELETE FROM #__updates WHERE extension_id=$eid OR update_site_id=$id")->execute();
                $db->transactionCommit();
            } catch (\Throwable $e) {
                $db->transactionRollback();
                throw $e;
            }
            $session->remove(Guard::SESSION);
            $session->remove(self::ERROR);
            return self::label('SAVED');
        }
        if ($task !== 'software_check') throw new \DomainException(self::label('INVALID'));
        $manual = !(int)$site->enabled;
        $messages = count($app->getMessageQueue());
        try {
            if ($manual) $db->setQuery("UPDATE #__update_sites SET enabled=1 WHERE update_site_id=$id")->execute();
            Updater::getInstance()->findUpdates($eid,0,self::stability());
            foreach (array_slice($app->getMessageQueue(),$messages) as $message) {
                if (in_array($message['type'],['warning','error'],true)) throw new \RuntimeException();
            }
            $session->remove(self::ERROR);
        } catch (\Throwable $e) {
            $session->set(self::ERROR,time());
            throw new \DomainException(self::label('FAILED'));
        } finally {
            if ($manual) $db->setQuery("UPDATE #__update_sites SET enabled=0 WHERE update_site_id=$id")->execute();
        }
        return self::label('CHECKED');
    }

    public static function render(): string
    {
        $app = Factory::getApplication();
        if (!Guard::allowed($app->getIdentity())) return '';
        $t = static fn(string $key): string => S::h(self::label($key));
        $form = static fn(string $task): string => '<form method="post" class="my-2">'.HTMLHelper::_('form.token')
            .'<input type="hidden" name="matemate_task" value="software_'.$task.'">';
        $html = '<details class="matemate-section mt-3"><summary>'.$t('TITLE').' · '.ReleaseInfo::VERSION.'</summary>'
            .'<p>'.$t('BACKUP').'</p><p>Joomla 6.2.2 – 6.x · PHP ≥ 8.5.0 · MySQL ≥ 8.0.13 / MariaDB ≥ 10.6 · InnoDB</p>';
        $version = '';
        try {
            $site = self::site();
            $rc = $site->location===Guard::CHANNELS['rc'];
            $candidate = S::db()->setQuery('SELECT * FROM #__updates WHERE extension_id='.(int)$site->extension_id
                .' AND update_site_id='.(int)$site->update_site_id." AND element='com_matemate' AND type='component'")->loadObject();
            if ($candidate && Guard::upgrade(ReleaseInfo::VERSION,$candidate->version)
                && (!str_contains($candidate->version,'-rc.') || ($rc && self::stability()<=Updater::STABILITY_RC))) {
                $version = $candidate->version;
            }
            $checked = (int)$site->last_check_timestamp;
            $error = (int)$app->getSession()->get(self::ERROR,0);
            $result = $version ?: $t($checked ? 'NONE' : 'NEVER');
            if ($error && $error >= $checked) $result = $t('FAILED');
            $html .= '<p>'.$t('LAST').' '.(max($error,$checked) ? gmdate('Y-m-d H:i:s',max($error,$checked)).' UTC · ' : '').$result.'</p>';
            if ($version) {
                $app->getLanguage()->load('com_installer',JPATH_ADMINISTRATOR);
                $html .= '<p>'.(isset($candidate->security) ? S::h(Text::_('COM_INSTALLER_SECURITY_SEVERITY_'.(int)$candidate->security)) : $t('UNKNOWN')).'</p>';
            }
            $html .= $form('check').'<button class="btn btn-primary">'.$t('CHECK').'</button></form>'
                .$form('settings').'<label>'.$t('CHANNEL').' <select name="channel" class="form-select"><option value="stable">Stable</option>'
                .'<option value="rc"'.($rc?' selected':'').'>Release Candidate</option></select></label> '
                .'<label><input type="checkbox" name="automatic" value="1"'.($site->enabled?' checked':'').'> '.$t('AUTO').'</label> '
                .'<button class="btn btn-secondary">'.$t('SAVE').'</button></form>';
            if ($rc && self::stability()>Updater::STABILITY_RC) $html .= '<p class="alert alert-warning">'.$t('STABILITY').'</p>';
        } catch (\Throwable $e) {
            $html .= '<p class="alert alert-warning">'.$t('SOURCE').'</p>';
        }
        $html .= '<p><a href="'.self::RELEASES.($version?'/tag/v'.$version:'').'">Changelog</a> · '
            .'<a href="https://github.com/qhorinhalbhand/matemate-chess#readme">'.$t('DOCS').'</a> · '
            .'<a href="index.php?option=com_installer&amp;view=update">'.$t('MANAGE').'</a></p>';
        $events = Guard::active(S::db());
        if ($events) {
            $html .= '<p class="alert alert-warning">'.$t('WARNING').' '.S::h(implode(', ',$events)).'</p>'
                .$form('approve').'<input type="hidden" name="events" value="'.implode(',',array_keys($events)).'">'
                .'<label>'.$t('TARGET').' <input required name="target" value="'.$version.'"></label> '
                .'<label><input type="checkbox" name="confirm" required value="1"> '.$t('CONFIRM').'</label> '
                .'<button class="btn btn-warning">'.$t('APPROVE').'</button></form>';
        }
        return $html.'</details>';
    }
}
