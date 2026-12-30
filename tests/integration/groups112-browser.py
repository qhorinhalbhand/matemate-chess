# Disposable synthetic eight-player fixture only
import os, re, sys
from playwright.sync_api import sync_playwright
base, tid=sys.argv[1:]
assert re.fullmatch(r'http://127\.0\.0\.1:\d+',base) and tid.isdigit()
admin=base+'/administrator/index.php'
with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    guest = browser.new_page()
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(admin)
    fields = page.locator("form:has(#mod-login-username) input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ["MM_QA_USER"], passwd=os.environ["MM_QA_PASSWORD"])
    page.request.post(admin, form=fields, max_redirects=0)
    page.set_default_timeout(3400)
    page.goto(admin+'?option=com_matemate&view=tournaments&id='+tid)
    def submit(op):
        f=page.locator(f'form:has(input[name="phase_action[op]"][value="{op}"])').first
        f.evaluate('f=>{for(let p=f.parentElement;p;p=p.parentElement)if(p.tagName==="DETAILS") p.open=true}')
        if op=='start':
            f.locator('[name="phase_action[confirm]"]').check()
        f.evaluate('e=>e.scrollIntoView({block:"center",behavior:"instant"})')
        with page.expect_navigation():
            f.locator('button[type=submit]').last.click()
    try:
        submit('preview')
        submit('start')
        submit('next')
        assert page.locator('#mm-phases form:has(input[name="game_id"])').count()==2
        for w in [375,768,1366,1920]:
            page.set_viewport_size(dict(width=w,height=950))
            assert page.locator('#mm-phases').evaluate('e=>e.scrollWidth<=e.clientWidth+2'), w
        assert not errors,errors
        print('PASS Joomla group preview, start, draw, width')
    except Exception:
        print(page.locator('body').inner_text()[:420],page.locator('body').inner_text()[-440:])
        raise
