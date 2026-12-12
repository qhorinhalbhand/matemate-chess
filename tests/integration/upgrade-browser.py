"""Only for disposable Joomla QA sites. Installs an artificial successor in memory."""
import hashlib
import io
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
old, new = '1.0.0-rc.1', '1.0.0-rc.2'
with zipfile.ZipFile(path) as source:
    files = {n: source.read(n) for n in source.namelist() if n != 'SHA256SUMS.json'}
for name in ['matemate.xml', 'release.json', 'admin/src/Shared/ReleaseInfo.php']:
    assert old.encode() in files[name]
    files[name] = files[name].replace(old.encode(), new.encode())
files['admin/sql/updates/mysql/'+new+'.sql'] = b'ALTER TABLE #__matemate_players ADD qa_marker INT DEFAULT 1;\n'
files['SHA256SUMS.json'] = json.dumps({n: hashlib.sha256(b).hexdigest() for n,b in files.items()}).encode()
buf = io.BytesIO()
with zipfile.ZipFile(buf,'w',zipfile.ZIP_DEFLATED) as z:
    for n,b in files.items():
        z.writestr(n,b)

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
        form.update(installtype='upload',install_package=dict(name='fixture.zip',mimeType='application/zip',buffer=buf.getvalue()))
        res = page.request.post(admin+'?option=com_installer&task=install.install',multipart=form,max_redirects=0,timeout=90000)
        assert res.status in (200,302,303), res.status
        page.goto(dashboard)
    assert page.locator('input[name=target]').count()==1
    page.request.post(dashboard,form=dict(settings(),channel='rc'),max_redirects=0)
    page.goto(dashboard)
    assert page.locator('select[name=channel]').input_value()=='rc'
    upload()
    assert old in page.locator('.matemate-release').text_content()
    print('PASS: channel switch, active tournament still on RC1',flush=True)
    approval=fields('form:has(input[name=target])')
    page.request.post(dashboard,form=dict(approval,target=new,confirm='1'),max_redirects=0)
    upload()
    assert new in page.locator('.matemate-release').text_content()
    assert page.locator('select[name=channel]').input_value()=='rc'
    assert not page.locator('input[name=automatic]').is_checked()
    print('PASS: explicit update and channel retained')
    browser.close()
