"""Only on disposable installations with synthetic players."""
import os
import sys
import uuid
from pathlib import Path
from playwright.sync_api import sync_playwright

base = sys.argv[1]
assert base.startswith('http://127.0.0.1:')
admin = base + '/administrator/index.php'
root = admin + '?option=com_matemate&view=squads'
name = 'QA-' + uuid.uuid4().hex[:6]
with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    page.set_default_timeout(30000)
    page.goto(admin)
    fields = page.locator("form:has(#mod-login-username) input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ["MM_QA_USER"], passwd=os.environ["MM_QA_PASSWORD"])
    page.request.post(admin, form=fields, max_redirects=0)

    def visit(url):
        page.goto(url)
        assert page.locator('[data-squads]').count(), page.locator('body').inner_text()[:600]

    def form(op, index=0):
        f = page.locator(f'form[data-op="{op}"]').nth(index)
        assert f.count(), (op, page.locator('body').inner_text()[:650])
        f.evaluate('el=>{for(let p=el;p;p=p.parentElement)if(p.tagName==="DETAILS")p.open=true}')
        return f

    def send(op, index=0, **values):
        f = form(op, index)
        for k, v in values.items():
            field = f.locator(f'[name="{k}"]')
            if isinstance(v, bool):
                field.set_checked(v)
            elif field.evaluate('e=>e.tagName') == 'SELECT':
                field.select_option(str(v))
            else:
                field.fill(str(v))
        with page.expect_navigation():
            f.locator('button[type="submit"]').click()
        assert page.locator('[data-squads]').count() and not page.locator('joomla-alert[type=warning]').count(), (op, page.locator('body').inner_text()[:800])

    def shot(key):
        for width, height in [(375,812),(768,1024),(1366,768),(1920,1080)]:
            page.set_viewport_size(dict(width=width,height=height))
            for theme in ['light','dark']:
                page.evaluate('t=>document.documentElement.dataset.bsTheme=t',theme)
                page.locator('[data-squads]').evaluate('s=>window.scrollTo({top:s.getBoundingClientRect().top+window.scrollY-120,behavior:"instant"})')
                assert page.locator('[data-squads]').evaluate('s=>s.scrollWidth<=s.clientWidth+2'), (key,width)
                if os.getenv('MM_QA_SCREENSHOTS'):
                    page.screenshot(path=f"{os.environ['MM_QA_SCREENSHOTS']}/{key}-{width}-{theme}.png")
    visit(root+'&pane=seasons')
    send('season', title=name, start='2026-08-01', end='2027-07-31', year=2026)
    visit(root+'&pane=seasons')
    send('season', title=name+'Next', start='2027-08-01', end='2028-07-31', year=2027)
    visit(root+'&pane=teams')
    assert not page.locator('[data-op=entry],[data-op=planning]').count()
    season=form('squad').locator('select[name=season] option').last.get_attribute('value')
    send('squad',title=name+' Foreign',season=season)
    foreign=page.url
    assert page.locator('[data-entry]').get_attribute('data-entry')!='0'
    shot('club')
    import subprocess
    from urllib.parse import parse_qs,urlsplit
    site=sys.argv[2]
    fixture=["php","tests/integration/club118.php",site,"--synthetic-local-test"]
    ensure=["php",site+"/cli/joomla.php","user:add","--no-interaction","--username=captain118","--name=Captain118",
            "--email=captain118@example.org","--password="+os.environ['MM_QA_PASSWORD'],"--usergroup=Registered"]
    if not os.getenv('MM_QA_REUSE'):
        subprocess.run(ensure,check=True)
    prior=subprocess.check_output(fixture+['assign'],text=True)
    try:
        page=browser.new_page()
        page.set_default_timeout(30000)
        page.goto(base+'/index.php?option=com_users&view=login')
        fields=page.locator('form:has(input[name=username])').first.locator('input[type=hidden]').evaluate_all(
            "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
        fields.update(username='captain118',password=os.environ['MM_QA_PASSWORD'],task='user.login',option='com_users')
        page.request.post(base+'/index.php?option=com_users&task=user.login',form=fields,max_redirects=0)
        root=base+'/index.php?option=com_matemate&view=squads'
        visit(root+'&pane=teams')
        assert not page.locator('[name=captain],[data-tab=seasons]').count()
        f=form('squad')
        f.locator('details summary').first.click()
        send('squad',title=name,season=season,time='14:00',competition='League',visibility='public',
             **{'links[0][label]':'Table','links[0][url]':'https://example.org/results'})
        entry=page.locator('[data-entry]').get_attribute('data-entry')
        assert int(entry)>0
        own=root+'&entry='+entry
        other=parse_qs(urlsplit(foreign).query)['entry'][0]
        assert page.goto(root+'&entry='+other).status==403
        visit(own+'&pane=fixtures')
        def save_days():
            send('schedule')
            visit(own+'&pane=fixtures')
        assert page.locator('[data-day]').count()==1
        for i in range(9):
            if i:
                page.locator('[data-add-day]').click()
            row=page.locator('[data-day]').nth(i)
            assert row.locator('[name$="[time]"]').input_value()=='14:00'
            assert row.locator('[name$="[round]"]').input_value()==str(i+1)
            row.locator('[name$="[date]"]').fill(f'2027-{8+i//3:02d}-{1+i%3*7:02d}')
            row.locator('[name$="[title]"]').fill(f'Rival {i}')
            if i%2:
                row.locator('[name$="[away]"]').select_option('1')
            if i==1:
                row.locator('summary').first.click()
                row.locator('[name$="[newvenue]"]').fill('Away '+name)
                row.locator('[name$="[internal]"]').fill('Private118')
        shot('matches')
        save_days()
        assert page.locator('[data-day]').count()==9
        first=page.locator('[data-day]').first
        first.locator('[name$="[date]"]').fill('2027-08-02')
        first.locator('summary').first.click()
        first.locator('[name$="[state]"]').select_option('postponed')
        save_days()
        assert page.locator('[data-day]').first.locator('[type=date]').input_value()=='2027-08-02'
        visit(own+'&pane=roster')
        rows=page.locator('[data-person]')
        assert rows.count()>=2
        scores=rows.evaluate_all('rs=>rs.map(r=>+r.dataset.dwz)')
        assert scores==sorted(scores,reverse=True)
        for i in range(2):
            rows.nth(i).locator('input[type=checkbox]').check()
        send('members')
        visit(own+'&pane=availability')
        form('availability').locator('select').first.select_option('1')
        send('availability')
        visit(own+'&pane=availability')
        assert form('availability').locator('select').first.input_value()=='1'
        visit(own+'&pane=edit')
        assert not page.locator('select[name=captain],form[data-op=delete]').count()
        values=form('squad').evaluate('el=>Object.fromEntries(new FormData(el))')
        for action,target in [('squad',other),('planning',entry),('confirm',entry)]:
            data=dict(values,action113=action,entry=target,title='Intrusion')
            page.request.post(root,form=data,max_redirects=0)
            visit(own)
            assert 'Intrusion' not in page.locator('[data-squads]').inner_text()
        visit(own+'&pane=edit')
        send('squad',competition='League II')
        visit(own+'&pane=edit')
        assert form('squad').locator('[name=competition]').input_value()=='League II'
        form('copy')
        send('copy')
        assert page.locator('[data-entry]').get_attribute('data-entry')!=entry
        visit(own+'&pane=edit')
        send('archive')
        visit(own+'&pane=edit')
        send('restore')
        visit(own+'&pane=fixtures')
        assert page.locator('[data-day]').count()==9
        print('PASS RC8 captain creates team, nine fixtures, venue, roster, availability, scope, copy and archive')
    finally:
        subprocess.run(fixture+['restore'],input=prior,text=True,check=True)
