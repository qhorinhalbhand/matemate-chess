"""Disposable Joomla only. Browser acceptance for a scoped director, projector and guest."""
import os
import re
import sys
import uuid
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright, expect

base = sys.argv[1].rstrip('/')
if urlparse(base).hostname != "127.0.0.1":
    raise ValueError("Only the disposable loopback installation")
site = base + "/index.php"
admin = base + "/administrator/index.php"
view = "?option=com_matemate&view="
marker = 'Test' + uuid.uuid4().hex[:6]
password = os.environ["MM_QA_PASSWORD"]
shots = os.getenv("MM_QA_SCREENSHOTS")


def capture(item, name):
    if shots:
        item.screenshot(path=Path(shots) / (name + ".png"))


def login(page, name, backend=False):
    page.goto(admin if backend else site + "?option=com_users&view=login")
    form = page.locator("form:has(input[name=username])").first
    fields = form.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields["username"] = name
    fields["passwd" if backend else "password"] = password
    if not backend:
        fields.update(task="user.login", option="com_users")
    page.request.post(admin if backend else site+"?option=com_users&task=user.login", form=fields, max_redirects=0)


def submit(page, form, **overrides):
    fields = form.evaluate("el=>Object.fromEntries(new FormData(el))")
    fields.update(overrides)
    response = page.request.post(form.evaluate("el=>el.action"), form=fields, max_redirects=0)
    assert response.status in (302, 303), (response.status, form.inner_text()[:100])
    page.reload()


def rank(board):
    expect(board).to_be_visible(timeout=12500)
    expect(board.locator("svg")).to_have_count(32)
    return board.locator('[data-square$="1"]').evaluate_all("cells=>cells.map(c=>c.dataset.piece).join('')")


with sync_playwright() as pw:
    browser = pw.chromium.launch()
    errors = []
    backend, manager, control, guest = (browser.new_context().new_page() for i in range(4))
    wall = control.context.new_page()
    for page in [backend, manager, control, guest, wall]:
        page.set_default_timeout(9000)
        page.on("pageerror", lambda e: errors.append(str(e)))
    login(backend, os.environ["MM_QA_USER"], True)
    login(manager, "role7qa")
    login(control, "projectorqa")
    backend.goto(admin + view + "players")
    player = backend.locator("form:has([value=save_player])").first
    values = player.evaluate("el=>Object.fromEntries(new FormData(el))")
    assert not int(values.get("id") or 0)
    for i in range(20):
        values.update(first_name=f"Demo{i:02}", last_name=marker, nickname=marker+str(i))
        response = backend.request.post(backend.url, form=values, max_redirects=0)
        assert response.status in (302,303)
    backend.goto(admin + view + "tournaments&kind=single")
    form = backend.locator("form[data-event-new]")
    field = lambda key: form.locator('[name="'+key+'"]')
    field("discipline").select_option("960")
    field("mode960").select_option("round")
    expect(field("publish960")).to_have_value("pairs")
    field("published").check()
    form.locator("input[name=rating_mode][value=unrated]").check()
    field("format").select_option("single_swiss")
    field("title").fill("Jugend Chess960 " + marker)
    field("event_date").fill("2092-06-05")
    field("event_time").fill("17:00")
    field("time_control").fill("10+3")
    field("rounds").fill("5")
    capture(form.locator('[data-variant960]'), "chess960-create")
    form.locator('button.btn-primary').last.click()
    backend.wait_for_url(re.compile(r"view=tournaments&id=\d+"))
    tid = re.search(r"[?&]id=(\d+)",backend.url).group(1)
    print("Created", tid)
    picker = backend.locator('[data-picker=participants]')
    picker.locator('[data-filter=search]').fill(marker)
    expect(picker.locator('[data-count=found]'),backend.locator('#system-message-container').inner_text()).to_have_text('20')
    picker.locator('[data-action=all]').click()
    previous = picker.element_handle()
    picker.locator('[data-action=add]').click()
    previous.wait_for_element_state('hidden')
    picker.locator('[data-filter=search]').fill(marker)
    expect(picker.locator('[data-count=found]')).to_have_text('0')
    manage = site + view + "manage&id=" + tid
    public = site + view + "tournament&id=" + tid
    manager.goto(manage)
    control.goto(manage)
    toolbar = control.locator('.mm-controls')
    capture(toolbar, 'chess960-toolbar')
    display = toolbar.locator("a").first.evaluate('a=>a.href')
    wall.goto(display)
    wall.evaluate("window.originalWindow=true")
    live = wall.locator('.mm-screen').evaluate("el=>new URL(el.dataset.url,location.href).href")
    assert guest.request.get(live).status in (401,403)
    toolbar.locator('summary').first.click()
    mode = toolbar.locator('[name=mode]')
    seen = []
    for r in range(1,6):
        backend.reload()
        draw = backend.locator("form:has([name=draft]):has(select[name=pairing_mode])").first
        submit(backend, draw, draft=1, pairing_mode="swiss", confirm_schedule=1)
        manager.reload()
        current = manager.locator(".mm-current960")
        if r == 1:
            set_position = current.locator('form:has([name=op960][value=set])').first
            submit(manager, set_position, op960='set', position960=869, confirm960=1)
        position = current.locator('figure').first
        number = int(re.search(r'#(\d+)',position.locator('figcaption').inner_text()).group(1))
        assert number not in seen
        seen.append(number)
        expected = rank(position)
        if r == 1:
            assert number == 869 and expected == 'QRBBKRNN'
        guest.goto(public)
        assert expected not in guest.content() and expected.lower() not in guest.content()
        snapshot = wall.request.get(live).json()
        assert expected not in str(snapshot)
        backend.reload()
        submit(backend, backend.locator('form:has(button[name=op][value=publish])').first, op="publish")
        guest.reload()
        manager.reload()
        expect(wall.locator('figure figcaption')).to_have_text("Chess960 #"+str(number),timeout=12500)
        assert wall.evaluate("window.originalWindow===true")
        for area in [current, guest.locator('.matemate-round'), wall.locator('.mm-screen')]:
            board = area.locator('figure').filter(has=area.page.locator('figcaption',has_text=re.compile(r'#'+str(number)+r'\b'))).first
            assert rank(board)==expected
        assert wall.locator('table').count()
        if r == 1:
            capture(current,"chess960-director")
            capture(guest.locator('.matemate-round figure').first,"chess960-public")
            for w,h in [(1280,720),(1920,1080),(3840,2160)]:
                wall.set_viewport_size(dict(width=w,height=h))
                wall.wait_for_function("""() => {
                    const b=document.querySelector('[data-diagram]').getBoundingClientRect();
                    return b.width>=innerHeight*.65 && b.right<=innerWidth &&
                        b.bottom<=document.querySelector('.mm-screen footer').getBoundingClientRect().top;
                }""")
                capture(wall,'pairs960-'+str(w))
            wall.set_viewport_size(dict(width=1920,height=1080))
            mode.select_option('position')
            expect(wall.locator('table')).to_have_count(0,timeout=9000)
            capture(wall,'position960')
            mode.select_option('auto')
            expect(wall.locator('table').first).to_be_visible(timeout=9000)
        print('Round',r,number,expected)
        submit(backend,backend.locator('form:has(button[name=op][value=start])').first,op='start')
        result = backend.locator('form:has([value=single_result])')
        games = result.evaluate_all('els=>els.map(el=>Object.fromEntries(new FormData(el)))')
        assert len(games)==(10 if r<=2 else 9),len(games)
        for i, game in enumerate(games):
            game['result'] = 'white' if i%2 else 'black'
            response = backend.request.post(backend.url, form=game, max_redirects=0)
            assert response.status in (302,303)
        backend.reload()
        if r==2:
            submit(backend,backend.locator('form:has([value=withdraw_player])').first,confirmed=1,reason='QA')
    submit(backend,backend.locator('form:has([value=finalize_tournament])').first)
    expect(backend.locator('form:has([value=finalize_tournament])')).to_have_count(0)
    assert not errors,errors
    print("PASS five rounds",tid,seen)
    browser.close()
