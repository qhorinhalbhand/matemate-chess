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
    page.set_default_timeout(6000)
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
                assert page.locator('[data-squads]').evaluate('s=>s.scrollWidth<=s.clientWidth+2'), (key,width)
                if os.getenv('MM_QA_SCREENSHOTS'):
                    page.screenshot(path=f"{os.environ['MM_QA_SCREENSHOTS']}/{key}-{width}-{theme}.png")
    visit(root)
    send('season', title=name, start='2026-08-01', end='2027-07-31', year=2026)
    entries = []
    players = []
    offset = 0
    for i, (boards, size) in enumerate([(8,12),(8,10),(4,9),(4,14)],1):
        visit(root)
        send('team', title=f'{name} {i}', number=i)
        f = form('entry')
        team = f.locator('[name=team] option').last.get_attribute('value')
        season = f.locator('[name=season] option').last.get_attribute('value')
        category = f.locator('[name=category] option').last.get_attribute('value')
        send('entry', title='Team Cup', team=team, season=season, boards=boards, level=i, category=category,
             lowest=i==4, profile='regional', deadline='2026-08-01', **{'class':str(i)})
        url = page.url.split('&pane=')[0]
        entries.append(url)
        visit(url+'&pane=roster')
        f = form('roster')
        group = f.locator('[data-person]').evaluate_all("""(rows,[start,size])=>rows.slice(start,start+size).map((row,i)=>{
            const box=row.querySelector('input[type=checkbox]');box.checked=true;
            row.querySelector('input[type=number]').value=i+1;return box.value;
        })""",[offset,size])
        assert len(group)==size
        offset+=size
        players.append(group)
        send('roster')
        send('send')
        send('approve')
        send('activate')
    visit(entries[0]+'&pane=fixtures')
    send('fixture', title='Visitors', round='1', date='2026-11-18', time='14:00', roundKey=name, sync=bool(int(category)))
    line = players[0][:4]+[players[0][9],players[1][6],players[3][6],players[3][13]]
    for pid in line[5:]:
        btn = page.locator(f'form[data-op=ask]:has(input[name=player][value="{pid}"]) button')
        with page.expect_navigation():
            btn.click()
    for i in [1,3,3]:
        visit(entries[i])
        send('answer', accept=1)
    visit(entries[0]+'&pane=fixtures')
    for i, pid in enumerate(line):
        form('line').locator('select').nth(i).select_option(pid)
    send('line')
    shot('boards')
    send('confirm', reason='Synthetic verification')
    send('nominate', reason='Synthetic verification')
    assert form('played').locator('select').count()==8
    visit(entries[0]+'&pane=availability')
    shot('availability')
    visit(root)
    shot('teams')
    assert browser.new_page().goto(base+'/index.php?option=com_matemate&view=squads').status==403
    print('PASS 8/8/4/4, substitute releases, nominations and team pages')
