"""Exercise the actual tournament ranking form at a narrow viewport."""
from pathlib import Path
import subprocess
from shutil import which
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
php = r"""
namespace Joomla\CMS\Language { class Text {public static function _($key){return $key;}} }
namespace Joomla\Database { interface DatabaseInterface {} }
namespace Joomla\CMS {
    class Factory implements \Joomla\Database\DatabaseInterface {
        public static function getContainer() {return new self();}
        public function get($type) {return $this;}
        public function setQuery($query) {return $this;}
        public function loadObjectList() {return [];}
        public static function getApplication() {return new self();}
        public function getDocument() {return $this;}
        public function getWebAssetManager() {return $this;}
        public function registerAndUseScript(...$args) {}
    }
}
namespace {
    define('_JEXEC',1);
    require 'com_matemate/admin/src/Shared/MateMateService.php';
    echo \MateMate\Component\MateMate\Administrator\Shared\RankingView::editor(
        (object)['id'=>1,'format'=>'single_swiss','status'=>'active','archived'=>0],'');
}
"""
html = subprocess.check_output(['php','-r',php],cwd=root).decode()
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=which('chromium') or which('chromium-browser'))
    page = browser.new_page(viewport={'width':360,'height':750})
    page.set_content(html)
    page.add_script_tag(path=str(root/'com_matemate/media/js/ranking.js'))
    page.locator('summary').click()
    page.locator('[data-key=buchholz] [data-up]').press('Enter')
    assert page.locator('[data-warning]').is_visible()
    assert page.locator('[data-key=buchholz] [data-priority]').inner_text()=='1.'
    page.locator('[data-standard]').click()
    assert page.locator('[data-warning]').is_hidden()
    page.locator('[data-key=sb] strong').drag_to(page.locator('[data-key=buchholz] strong'))
    assert page.eval_on_selector('form','e=>Array.from(new FormData(e).keys()).filter(k=>k.startsWith(\"ranking[\")).slice(0,3)') == [
        'ranking[points]', 'ranking[sb]', 'ranking[buchholz]']
    page.locator('[data-simple]').click()
    page.locator('[data-key=points] select').select_option('info')
    assert page.locator('.btn-primary').is_disabled()
    page.locator('[data-key=all_wins] select').select_option('active')
    assert page.locator('.btn-primary').is_enabled()
    assert not page.eval_on_selector('form','e=>e.checkValidity()')
    page.locator('[name=confirm_ranking]').check()
    assert page.eval_on_selector('form','e=>e.checkValidity()')
    browser.close()
    print('PASS: ranking form, keyboard controls, drag order, presets and confirmation')
