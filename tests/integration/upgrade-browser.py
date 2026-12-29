"""Only for disposable Joomla QA sites. Test an in-place Joomla update on synthetic data."""
import json
import os
import sys
import zipfile
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright

base, path, consent = sys.argv[1:]
if consent != '--synthetic-local-test' or urlparse(base).hostname != "127.0.0.1":
    raise ValueError("Isolated, local fixtures only")
admin = base + "/administrator/index.php"
dashboard = admin + "?option=com_matemate&view=dashboard"
old = os.environ.get('MM_QA_FROM','1.0.7')
with zipfile.ZipFile(path) as source:
    new = json.loads(source.read('release.json'))['version']
    repair = os.getenv('MM_QA_REPAIR')=='1'
    assert (new == old) == repair
    assert source.testzip() is None
package=Path(path).read_bytes()

with sync_playwright() as pw:
    browser = pw.chromium.launch(headless=True)
    page = browser.new_page()
    page.set_default_timeout(90000)
    page.goto(admin,wait_until="domcontentloaded")
    def fields(selector):
        return page.locator(selector+' input[type=hidden]').evaluate_all(
            'els=>Object.fromEntries(els.map(e=>[e.name,e.value]))')
    login = fields('form:has(#mod-login-username)')
    login.update(username=os.environ['MM_QA_USER'],passwd=os.environ['MM_QA_PASSWORD'])
    page.request.post(admin,form=login,max_redirects=0,timeout=90000)
    page.goto(dashboard)
    def settings():
        return fields('form:has(select[name=channel])')
    def upload():
        form = settings()
        form.pop('matemate_task')
        form.update(installtype='upload',install_package=dict(name=Path(path).name,mimeType='application/zip',buffer=package))
        res = page.request.post(admin+'?option=com_installer&task=install.install',multipart=form,max_redirects=0,timeout=90000)
        assert res.status in (200,302,303), res.status
        page.goto(dashboard)
    assert page.locator('input[name=target]').count()==(0 if os.environ.get('MM_QA_EMPTY')=='1' else 1)
    page.request.post(dashboard,form=dict(settings(),channel='rc'),max_redirects=0)
    page.goto(dashboard)
    assert page.locator('select[name=channel]').input_value()=='rc'
    def verify_original():
        heading = page.locator('.matemate-release summary').inner_text()
        assert heading.startswith(f'Version {old} '), (old,heading)
    verify_original()
    upload()
    if repair:
        verify_original()
        print('Reinstalled',old)
        browser.close()
        sys.exit(0)
    if os.environ.get('MM_QA_EMPTY')=='1':
        assert new in page.locator('.matemate-release summary').inner_text()
        assert page.locator('select[name=channel]').input_value()=='rc'
        print('PASS: empty installation updated from '+old+' to '+new)
        browser.close()
        sys.exit(0)
    verify_original()
    print('PASS: channel switch, active tournament still on '+old,flush=True)
    approval=fields('form:has(input[name=target])')
    page.request.post(dashboard,form=dict(approval,target=new,confirm='1'),max_redirects=0)
    upload()
    if os.environ.get('MM_QA_BLOCK_KO') or os.environ.get('MM_QA_BLOCK_DYP'):
        assert ('Version '+old+' ') in page.locator('.matemate-release').text_content()
        print('PASS: forced update refused with incompatible event')
        browser.close()
        sys.exit(0)
    assert new+(' Release Candidate' if '-rc.' in new else ' Pre-Release' if new in {f'1.1.{i}' for i in range(1,8)} else ' Stable') in page.locator('.matemate-release').text_content()
    assert page.locator('select[name=channel]').input_value()=='rc'
    assert not page.locator('input[name=automatic]').is_checked()
    print('PASS: explicit update and channel retained')
    browser.close()
