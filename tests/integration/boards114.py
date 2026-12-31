import sys
from playwright.sync_api import sync_playwright,expect
import os
from urllib.parse import urlparse
if len(sys.argv)!=3 or sys.argv[2]!='--synthetic-local-test' or urlparse(sys.argv[1]).hostname!='127.0.0.1':
    raise ValueError('Disposable Joomla with at least 16 synthetic players only')
origin=sys.argv[1].rstrip('/')
base=origin+'/administrator/index.php'
def formfields(selector):
    return page.locator(selector+' input[type=hidden]').evaluate_all('els=>Object.fromEntries(els.map(e=>[e.name,e.value]))')
with sync_playwright() as pw:
    browser=pw.chromium.launch()
    page=browser.new_context(viewport={"width":1366,"height":900}).new_page()
    page.set_default_timeout(90000)
    page.on('pageerror',lambda e: print('JS',str(e)[:110],flush=True))
    page.route("**/*",lambda r:r.continue_() if r.request.url.startswith(origin+'/') else r.abort())
    page.goto(base,wait_until='domcontentloaded')
    login=formfields('form:has(#mod-login-username)')
    login.update(username=os.environ['MM_QA_USER'],passwd=os.environ['MM_QA_PASSWORD'])
    page.request.post(base,form=login,max_redirects=0)
    page.set_default_timeout(60000)
    page.goto(base+'?option=com_matemate&view=tournaments&kind=single',wait_until='domcontentloaded',timeout=80000)
    page.locator('a[data-switch][href*="kind=boards"]').click(timeout=5000)
    assert not page.locator('[name=fixed_tandem]').count()
    page.locator('[data-team-names] summary').click()
    for key in ['team_alias','team_random']:
        page.locator('[name='+key+']').check()
    page.locator('[name=event_time]').fill('18:30')
    page.locator('[name=published]').check()
    page.locator('input[name=title]').first.fill('PSV Mannschaftsturnier 2027')
    page.locator('input[name=event_date]').first.fill('2027-01-02')
    page.locator('select[name=system]').select_option('rr')
    page.locator('[name=time_control]').first.fill('5+3')
    page.locator('form[data-seat-preview] button.btn-primary').last.click()


    tid=page.url.split('id=')[-1]
    print('ID',tid,flush=True)
    site=base.replace('/administrator','')
    page.goto(site+'?option=com_users&view=login')
    public=site+'?option=com_matemate&view=tournament&id='+tid
    guest=browser.new_context()
    assert 'PSV Mannschaftsturnier 2027' in guest.request.get(public).text()
    listing=site+'?option=com_matemate&view='
    def listed(view):
        doc=guest.request.get(listing+view).text()
        return 'id='+tid in doc and 'PSV Mannschaftsturnier 2027' in doc
    assert listed('tournaments')
    month=guest.request.get(listing+'calendar&ccmode=month&month=2027-01').text()
    assert 'event=-'+tid+'&amp;part=t'+tid+'-event' in month
    print('PASS automatic calendar',flush=True)
    print('PASS public',flush=True)
    data=formfields('form:has(input[name=username])')
    data.update(username=os.environ['MM_QA_USER'],password=os.environ['MM_QA_PASSWORD'],option='com_users',task='user.login')
    page.request.post(site+'?option=com_users&task=user.login',form=data,max_redirects=0)
    url=site+'?option=com_matemate&view=manage&id='+tid
    page.goto(url)

    picker=page.locator('[data-picker=participants]')
    for i in range(16):
        picker.locator('[data-player] input[type=checkbox]').nth(i).check()
    page.evaluate('window.mm114=1')
    with page.expect_response(lambda r:r.request.method=='POST') as event:
        picker.locator('[data-action=add]').click()
    assert event.value.json()['id']==int(tid)
    expect(page.locator('[data-pool-player]')).to_have_count(16)
    assert page.evaluate('window.mm114')==1
    print('PASS 16 registrations',flush=True)
    page.locator('[name=pool_role]').select_option('assigned')
    expect(page.locator('[data-pool-player]:visible')).to_have_count(0)
    page.locator('[name=pool_role]').select_option('free')
    expect(page.locator('[data-pool-player]:visible')).to_have_count(16)
    page.locator('[name=formation_count]').fill('4')
    page.locator('[data-preview=random]').click()
    ids=page.locator('[data-squad-preview] input').evaluate_all('els=>els.map(e=>e.value)')
    assert len(set(ids))==16
    page.locator('[data-preview=balanced]').click()
    expect(page.locator('[data-squad-preview]')).to_have_count(4)
    page.locator('button[value=formation]').click()
    expect(page.locator('button[value=draw]')).to_have_count(1,timeout=20000)
    assert page.evaluate('window.mm114')==1
    expect(page.locator('[data-pool-player]:visible')).to_have_count(0)
    page.locator('[name=pool_role]').select_option('team1')
    expect(page.locator('[data-pool-player]:visible')).to_have_count(4)
    manager=page.context.new_page()
    manager.goto(base+'?option=com_matemate&view=tournaments&id='+tid)
    names=manager.locator('form:has(input[name=team]):has(input[name=alias])')
    expect(names).to_have_count(4)
    values=names.locator('[name=alias]').evaluate_all('els=>els.map(e=>e.value)')
    assert len(set(values))==4 and not any(x.startswith('Team ') for x in values)
    manager.locator('details[data-signup]:has(input[name=alias]) summary').first.click()
    manager.evaluate('window.mm114=1')
    names.first.locator('[name=alias]').fill('PSV Duisburg')
    names.first.locator('[value=manual]').click()
    expect(manager.locator('[data-signup]:has(input[name=alias]) [role=status]').first).to_contain_text('Saved')
    names.first.locator('[value=lock]').click()
    expect(names.first.locator('[value=unlock]')).to_have_count(1)
    assert manager.evaluate('window.mm114')==1
    page.reload()
    print('PASS team names',flush=True)
    for r in range(3):
        page.locator('button[value=draw]').click()
        forms=page.locator('form:has(input[name=board_revision])')
        expect(forms).to_have_count(8,timeout=20000)
        page.evaluate('window.mm114=1')
        for i in range(8):
            f=forms.nth(i)
            f.locator('select[name=result]').select_option('white')
            with page.expect_response(lambda res:res.request.method=='POST') as event:
                f.locator('button[value=result]').click()
            assert event.value.json().get('id')
            expect(f.locator('[role=status]')).to_contain_text('✓',timeout=20000)
            assert page.evaluate('window.mm114')==1
        print('PASS round',r+1,flush=True)
    page.locator('button[value=draw]').click()
    expect(page.locator('button[value=draw]')).to_have_count(0)
    assert listed('archive')
    final=guest.new_page()
    final.goto(public)
    expect(final.locator('table:has(caption:text("Teams")) tbody tr')).to_have_count(4)
    for row in final.locator('table:has(caption:text("Teams")) tbody tr').all():
        assert row.locator('td').all_inner_texts()[2:4]==['3','6']
    expect(final.locator('body')).to_contain_text('PSV Duisburg')
    print('PASS finished',flush=True)
    browser.close()

