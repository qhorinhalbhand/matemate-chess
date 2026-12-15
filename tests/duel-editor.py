"""Exercise the actual knockout template controls, including JS → PHP submission."""
from pathlib import Path
import json
import subprocess
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
bootstrap = r"""
namespace Joomla\CMS\Language { class Text {public static function _($key){return $key;}} }
namespace MateMate\Component\MateMate\Administrator\Shared {
    define('_JEXEC',1);
    require 'com_matemate/admin/src/Shared/MateMateService.php';
    %s
}
"""

def php(code, data=''):
    return subprocess.check_output(['php','-r',bootstrap % code],input=data,encoding='utf-8',cwd=root)

panel = php('echo KnockoutDuelRenderer::fields();')
with sync_playwright() as pw:
    browser = pw.chromium.launch(headless=True)
    page = browser.new_page(viewport={'width':390,'height':844})
    errors = []
    page.on('pageerror',lambda e: errors.append(str(e)))
    page.set_content('<form class="matemate-admin"><select name="format"><option>single_swiss</option><option>single_ko</option></select>'+panel+'</form>')
    page.add_script_tag(path=str(root/'com_matemate/media/js/time-control.js'))
    assert page.locator('[data-duel]').is_hidden()
    page.select_option('select[name=format]','single_ko')
    page.locator('summary').first.click()
    page.select_option('[data-ko-preset]','world')
    assert page.locator('[data-ko-stages] fieldset').count()==5
    page.locator('[data-key=color]').last.select_option('bid')
    page.locator('[data-key=white_inc]').last.fill('3')
    page.locator('[data-key=white_from]').last.fill('61')
    result = page.locator('form').evaluate('f=>new URLSearchParams(new FormData(f)).toString()')
    config = json.loads(php("parse_str(stream_get_contents(STDIN),$post);echo json_encode(KnockoutDuel::config($post['ko_rules'],1,'classic'));",result))
    assert config['main']['games']==2
    assert [s['time'] for s in config['stages']]==['15+10','10+10','5+3','3+2','']
    arm = config['stages'][-1]
    assert arm['color']=='bid' and arm['white_inc']==3 and arm['white_from']==61 and arm['rating']=='none'
    page.select_option('[data-ko-preset]','simple')
    page.click('[data-ko-add]')
    page.locator('[data-ko-remove]').first.click()
    assert page.locator('[data-ko-stages] fieldset').count()==1
    page.locator('details:has(> label > [data-ko-target]) > summary').click()
    page.select_option('[data-ko-target]','semi')
    page.click('[data-ko-copy]')
    page.locator('[data-phase=semi] input[type=number]').first.fill('4')
    page.select_option('[data-ko-source]','semi')
    page.select_option('[data-ko-target]','final')
    page.click('[data-ko-copy]')
    page.locator('[data-phase=semi] button').last.click()
    custom = json.loads(page.locator('input[name="ko_rules[overrides]"]').input_value())
    assert list(custom)==['final'] and custom['final']['games']=='4'
    assert not errors,errors
    browser.close()
    print('PASS: KO presets, staged Armageddon, PHP submission')
