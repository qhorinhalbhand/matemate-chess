"""Render actual bracket PHP with stub translations, exercise the WAM script in Chromium."""
import os
import subprocess
from pathlib import Path
from shutil import which
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
media = root / 'com_matemate/media'
css = (media / 'css/site.css').read_text(encoding='utf-8')
with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=which('chromium') or which('chromium-browser'))
    page = browser.new_page()
    errors = []
    page.on('pageerror', lambda e: errors.append(e))
    for locale in ['de-DE', 'en-GB']:
        output = subprocess.check_output([os.getenv('PHP_BINARY', 'php'), 'tests/knockout112.php', locale], cwd=root).decode('utf-8')
        page.set_content('<style>form{display:none}' + css + '</style>' + output[output.index('<main>'):])
        page.add_script_tag(path=str(media / 'js/time-control.js'))
        assert 'COM_MATEMATE_' not in page.locator('main').text_content()
        page.locator('[data-ko-preset]').select_option('world', force=True, timeout=2000)
        page.locator('[data-key="odds"]').last.select_option('white', force=True)
        assert '"odds":"white"' in page.locator('[name="ko_rules[stages]"]').input_value()
        page.locator('[data-key="mode"]').last.select_option('decision', force=True)
        assert '{"mode":"decision"}' in page.locator('[name="ko_rules[stages]"]').input_value()
        assert not errors, errors
        for dark in [False, True]:
            page.evaluate("d=>document.body.style.cssText=d?'background:#171821;color:white':'background:white;color:black'", dark)
            for width in [375,768,1366,1920]:
                page.set_viewport_size(dict(width=width,height=820))
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
                assert page.locator('.matemate-bracket li > div').evaluate_all(
                    'items=>items.every(e=>e.scrollWidth<=e.clientWidth+1 && e.offsetHeight<=e.parentElement.offsetHeight+1)')
                if width==375:
                    assert page.locator('.matemate-bracket').evaluate_all('items=>items.every(e=>e.scrollWidth<=e.clientWidth+1)')
                summary = page.locator('.matemate-bracket summary').first
                summary.focus()
                page.keyboard.press('Enter')
                assert 'Armageddon' in page.locator('.matemate-bracket details[open]').first.inner_text()
                page.keyboard.press('Enter')
                print('PASS',locale,dark,width)
    browser.close()
