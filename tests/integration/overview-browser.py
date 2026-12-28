"""Run against the loopback Joomla installation with a synthetic administrator."""
import argparse
import os
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright

parser = argparse.ArgumentParser()
parser.add_argument("base")
args = parser.parse_args()
assert urlparse(args.base).hostname == "127.0.0.1"
admin = args.base + "/administrator/index.php"
with sync_playwright() as pw:
    browser = pw.chromium.launch(headless=True)
    page = browser.new_page(viewport={"width": 1920, "height": 1080})
    page.on("pageerror", lambda e: print("Browser error", e, flush=True))
    page.set_default_timeout(90000)
    page.goto(admin, wait_until="domcontentloaded")
    if os.environ.get("MM_QA_OPENING_ID"):
        event = int(os.environ["MM_QA_OPENING_ID"])
        front = args.base + "/index.php?option=com_matemate&view="
        page.goto(front + "runningseries")
        assert "Thematic League" in page.locator(".matemate-public").inner_text()
        page.goto(front + f"tournament&id={event}")
        content = page.locator(".matemate-public").text_content()
        for expected_text in ("Public & safe", "Gambit", "Defence 1. d4 d5", "Fixture1"):
            assert expected_text in content, expected_text
        assert "Fixture0" not in content
        page.goto(admin,wait_until="domcontentloaded")
    login = page.locator("form:has(#mod-login-username)")
    fields = login.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ["MM_QA_USER"], passwd=os.environ["MM_QA_PASSWORD"])
    page.request.post(admin, form=fields, max_redirects=0, timeout=90000)
    page.goto(admin + "?option=com_matemate&view=tournaments&kind=single")
    clock = page.locator('[name=event_time]').first
    assert clock.evaluate('e=>e.required && !e.value')
    period = page.locator('[name=registration_minutes]').first
    assert period.input_value() == "30"
    clock.fill("23:45")
    assert page.locator('[data-cal=timeFirst]').first.input_value() == "00:15"
    period.fill("0")
    assert page.locator('[data-cal=timeFirst]').first.input_value() == "23:45"
    clock.fill("10:00")
    form = page.locator('form:has(select[name=format])').first
    expected = form.locator('input[name=expected_entries]')
    form.locator('select[name=discipline]').select_option('classic')
    form.locator('[name=rule_mode]').select_option('strict')
    assert form.locator('[name=format]').input_value() == 'single_rr'
    assert form.locator('[name=format] option[value=single_swiss]').is_disabled()
    assert form.locator('[name=rules_confirm]').is_visible()
    form.locator('[name=rule_mode]').select_option('club')
    form.locator('select[name=format]').select_option('single_ko')
    form.locator('details:has(input[name=expected_entries])').evaluate('el => {el.open = true}')
    expected.fill('153')
    assert form.locator('[data-cal="mode"]').count(), page.evaluate("[document.querySelectorAll('[data-schedule]').length,Array.from(document.scripts,s=>s.src).filter(s=>s.includes('matemate'))]")
    form.locator('[data-cal="mode"]').select_option('individual')
    form.locator('[data-cal="add"]').click()
    form.locator('[data-cal="rounds"]').first.fill('2')
    form.locator('[data-cal="time"]').first.fill('09:00')
    dates = form.locator('[name=round_days]').input_value()
    assert '8 · ' in form.locator('[data-schedule] output').inner_text()
    form.locator('select[name=format]').select_option('single_rr_double')
    expected.fill('6')
    assert '10 · ' in form.locator('[data-schedule] output').inner_text()
    form.locator('select[name=format]').select_option('single_swiss')
    assert expected.is_disabled() and form.locator('[name=round_days]').input_value() == dates
    # RC8 operator case in the installed component with the actual Atum assets.
    import json
    form.locator('[name=event_date]').fill('2027-01-08')
    plan = lambda key: form.locator(f'[data-cal="{key}"]').first
    plan('mode').select_option('recurring')
    plan('repeat').select_option('ordinal')
    for key, value in {'start':'2027-01-08','until':'2027-07-30','roundsTotal':'6','max':'1',
                       'timeFirst':'19:15','duration':'300','pause':'0'}.items():
        plan(key).fill(value)
    assert '00:15' in form.locator('.mm-round-end').inner_text()
    plan('generate').click()
    plan('apply').click()
    proposed = json.loads(form.locator('[name=round_days]').input_value())['days']
    assert [day['date'] for day in proposed] == ['2027-' + d for d in ('01-08','02-12','03-12','04-09','05-14','06-11')]
    assert all(day['times']==['19:15'] and day['durations']==[300] for day in proposed)
    form.locator('details:has(input[name=expected_entries])').evaluate('el => {el.open = false}')
    for kind, count in (("rapid",9),("classic",7),("blitz",5),("960",1),("opening",7)):
        page.locator('select[name=discipline]').first.select_option(kind)
        assert page.locator('#event-new option').count()==count, kind
    page.locator('[data-overview]').click()
    filters = page.locator("form:has(select[name=status])")
    assert filters.locator("[name=status]").input_value() == "current"
    filters.locator("[name=status]").select_option("all")
    filters.locator("[name=type]").select_option("rapid")
    filters.locator("button").click()
    assert page.locator("select[name=type]").input_value() == "rapid"
    for width in (1920, 1366):
        page.set_viewport_size({"width":width, "height":768})
        grid = page.locator(".matemate-tournament-overview")
        boxes = grid.locator(":scope > div").evaluate_all(
            "els=>els.map(e=>({x:e.offsetLeft,w:e.offsetWidth}))")
        assert len(boxes)==1 and boxes[0]["w"] >= grid.bounding_box()["width"]-2, boxes
        table = grid.locator(".table-responsive").first
        assert table.evaluate("e=>e.scrollWidth<=e.clientWidth+1"), width
    page.goto(admin + "?option=com_matemate&view=dashboard")
    assert page.locator('select[name=channel]').input_value() == os.environ.get("MM_QA_CHANNEL", "stable")
    roadmap = page.locator(".matemate-release")
    if not roadmap.evaluate("element=>element.open"):
        roadmap.locator("summary").click()
    roadmap.locator("li").first.wait_for(state="visible")
    from pathlib import Path
    version = json.loads((Path(__file__).resolve().parents[2]/'com_matemate/release.json').read_text())['version']
    assert version+(' Release Candidate' if '-rc.' in version else ' Stable') in roadmap.inner_text(), roadmap.inner_text()
    assert "Beta 16" not in roadmap.inner_text()
    assert roadmap.locator('li').count()==8
    for theme, width in (('dark',390),('light',768),('dark',1366)):
        page.set_viewport_size(dict(width=width,height=800))
        page.emulate_media(color_scheme=theme)
        page.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
        page.context.set_offline(True)
        summary=roadmap.locator('summary')
        summary.focus()
        summary.press('Enter')
        assert not roadmap.evaluate("element=>element.open")
        summary.press('Space')
        assert roadmap.evaluate("e=>e.open && e.scrollWidth<=e.clientWidth+1")
        page.context.set_offline(False)
    page.set_viewport_size(dict(width=1920,height=1080))
    page.goto(admin + "?option=com_matemate&view=series")
    assert page.locator("select[name=status]").input_value() == "current"
    page.goto(args.base + "/index.php?option=com_matemate&view=archive")
    tabs = page.locator(".matemate-public nav")
    assert tabs.locator('a[href*="archive"]').count() >= 2
    if os.environ.get("MM_QA_OPENING_ID"):
        # Administrator and site have separate Joomla sessions.
        page.goto(args.base + "/index.php?option=com_users&view=login")
        login = page.locator('form:has(input[name="username"])').first
        data = login.locator("input[type=hidden]").evaluate_all(
            "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
        data.update(username=os.environ["MM_QA_USER"], password=os.environ["MM_QA_PASSWORD"],
                    task="user.login",option="com_users")
        page.request.post(args.base + "/index.php?option=com_users&task=user.login",form=data,max_redirects=0)
        page.goto(args.base + f"/index.php?option=com_matemate&view=manage&id={event}")
        assert page.locator("details.matemate-round[open]").count()==1, page.locator("body").inner_text()[:250]
        assert "2" in page.locator("details.matemate-round[open] > summary").inner_text()
        assert "Fixture0" in page.locator(".matemate-admin").text_content()
        correction = page.locator('details.matemate-round[open] form:has(select[name^="correct_pairs"])').first
        choices = correction.locator("select")
        assert choices.count()==4
        assigned = choices.nth(0).input_value()
        peer = choices.nth(1).locator(f'option[value="{assigned}"]')
        assert peer.evaluate('o=>o.hidden && o.disabled')
        choices.nth(0).evaluate("s=>{s.value='';s.dispatchEvent(new Event('change'))}")
        assert peer.evaluate('o=>!o.hidden && !o.disabled')
        print("PASS: active series, public and manager identities, frozen openings, collapsed rounds and correction selections")
    browser.close()
    print("PASS: Joomla dashboard, creation time, list filters, columns at two desktop widths and public navigation")
