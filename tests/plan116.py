"""Exercise the opening picker against the real PHP markup and local rules engine."""
import json
import subprocess
import sys
from pathlib import Path
from shutil import which
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
media = root/'com_matemate/media'
render = r'''
namespace Joomla\CMS\Language {
 class Text {public static function _($key){static $ini; $ini??=parse_ini_file('com_matemate/admin/language/de-DE/com_matemate.ini',false,INI_SCANNER_RAW); return $ini[$key];}}
}
namespace {
 define('_JEXEC',1);
 require 'com_matemate/admin/src/Shared/MateMateService.php';
 use MateMate\Component\MateMate\Administrator\Shared\OpeningPlan as P;
 use MateMate\Component\MateMate\Administrator\Shared\OpeningPosition;
 $rows=[];
 foreach ([1=>'1. d4 d5 2. c4',2=>'1. e4 e5',3=>'1. d4 Nf6'] as $id=>$moves) {
    $steps=[]; $prefix='';
    foreach (OpeningPosition::parse($moves)['steps'] as $s) {
        $steps[]=[substr($s['moves'],strlen($prefix)),$s['fen'],$s['position']];
        $prefix=$s['moves'];
    }
    $rows[]=['id'=>(string)$id,'eco'=>'D0'.$id,'name'=>'Line '.$id,'moves'=>$moves,'steps'=>$steps];
 }
 echo json_encode([P::fields(),$rows],JSON_THROW_ON_ERROR);
}
'''
html, rows = json.loads(subprocess.check_output([sys.argv[1] if len(sys.argv)>1 else 'php','-r',render], cwd=root))
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=which('chromium') or which('chromium-browser'))
    page = browser.new_page(viewport={'width': 390,'height': 850})
    errors = []
    page.on('pageerror',lambda err: errors.append(err))
    page.set_default_timeout(4000)
    page.route('https://fixture.invalid/',lambda route:route.fulfill(json=rows) if route.request.method=='POST' else route.fulfill(
        content_type='text/html; charset=utf-8', body='<html lang="de"><form method="post"><select name="discipline"><option>opening</option><option>960</option></select><input name="rounds" value="2">'+html+'</form></html>'))
    page.goto('https://fixture.invalid/')
    for name in ['diagram','plan']:
        page.add_style_tag(path=media/'css'/(name+'.css'))
        page.add_script_tag(path=media/'js'/(name+'.js'))
    page.wait_for_selector('[data-preview]:visible')
    assert 'Schwarz am Zug' in page.inner_text('[data-line]')
    page.click('[data-prev]')
    assert 'Weiß am Zug' in page.inner_text('[data-line]'), page.inner_text('[data-line]')
    page.select_option('[data-source]','selected')
    page.locator('[data-list] input').first.check()
    page.fill('[data-filter]','D02')
    page.locator('[data-list] input').check()
    page.fill('[data-filter]','')
    assert page.locator('[data-list] input:checked').count()==2
    page.select_option('[data-method]','mixed')
    page.locator('[data-slots] button').first.click()
    config = json.loads(page.input_value('[name=opening_config]'))
    assert config['selected']==['1','2'] and config['manual']=={'1':'2'} and config['limits']=={'1':2}, config
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    page.select_option('[data-frequency]','fixed')
    assert not page.is_visible('[data-unique]')
    page.select_option('[name=discipline]','960')
    assert not page.is_visible('[data-plan]')
    assert not errors, errors
    browser.close()
    print('PASS opening picker, preview and reservation')
