"""Exercise actual Joomla documents with synthetic profiles only."""
import json
import os
import sys
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright, expect

# The embeddable Windows Python distribution omits the script directory.
sys.path.insert(0, str(Path(__file__).resolve().parent))
from filter_layout import check_layout

base, fixture = sys.argv[1:]
if urlparse(base).hostname != "127.0.0.1":
    raise ValueError("Only the disposable loopback installation")
data = json.loads(Path(fixture).read_text(encoding="utf-8-sig").strip().splitlines()[-1])
single, tandem = data["events"]
eva, ake, dina, robin, hidden, limited = data["ids"]
admin = base + "/administrator/index.php"
site = base + "/index.php"
view = "?option=com_matemate&view="

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    context = browser.new_context(viewport={"width": 1920, "height": 1080})
    page = context.new_page()
    page.set_default_timeout(30000)
    expect.set_options(timeout=12000)
    errors = []
    docs = []
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.on("request", lambda r: docs.append(r.url) if r.is_navigation_request() and r.frame == page.main_frame else None)

    def start(url):
        page.goto(url, wait_until="domcontentloaded")
        page.evaluate("window.filterTest = true")
        docs.clear()

    def same_page():
        assert not docs and page.evaluate("window.filterTest === true"), docs
        assert not errors, errors

    def login(is_admin):
        url = admin if is_admin else site+"?option=com_users&view=login"
        page.goto(url, wait_until="domcontentloaded")
        selector = "form:has(#mod-login-username)" if is_admin else 'form:has(input[name="username"])'
        form = page.locator(selector).first
        expect(form).to_be_visible()
        fields = form.locator("input[type=hidden]").evaluate_all(
            "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
        fields["username"] = os.environ["MM_QA_USER"]
        fields["passwd" if is_admin else "password"] = os.environ["MM_QA_PASSWORD"]
        if not is_admin:
            fields.update(task="user.login",option="com_users")
            url = site + "?option=com_users&task=user.login"
        page.request.post(url, form=fields, max_redirects=0)

    start(site+view+"ranking")
    check_layout(page, "ranking", public=True)
    form = page.locator("form[data-mm-directory]")
    results = page.locator("[data-mm-results]")
    expect(form).to_be_visible()
    for secret in ("Hidden104", "SecretClub104", "SurnamePrivate104", "FirstAlias104", "NeverPublic104", "AliasPrivate104", "data-born="):
        assert secret not in page.content(), secret
    expect(results).to_contain_text("First104")
    assert not errors, errors
    assert page.evaluate("performance.getEntriesByType('resource').some(r=>new URL(r.name).pathname==='/media/com_matemate/js/directory.js' && r.decodedBodySize>0)"), "Missing Joomla directory script"
    with page.expect_response(lambda r: "mm_age=u18" in r.url and r.request.resource_type == "fetch") as response:
        form.locator('[name=mm_age]').select_option("u18")
    assert response.value.ok, response.value.status
    expect(results).not_to_contain_text("First104")
    expect(results).not_to_contain_text("Møller")
    form.locator('[name=mm_gender]').select_option("f")
    form.locator('[name=mm_club]').select_option("Testverein104")
    form.locator('[name=mm_q]').fill("konigsstrasse")
    expect(results.locator("tbody tr")).to_have_count(2)
    expect(results).to_contain_text("Éva Žižek")
    form.locator('[name=mm_q]').fill("NoMatch104")
    expect(results).not_to_contain_text("Éva Žižek")
    form.locator("[data-mm-reset]").click()
    expect(results).to_contain_text("Møller")
    results.locator('[data-mm-sort=name]').first.click()
    expect(results.locator('th[aria-sort]').first).to_be_visible()
    same_page()
    print("PASS public ranking, age boundary, privacy, search, reset and sort without navigation")
    start(site+view+"players")
    check_layout(page, "directory", public=True)
    form.locator('[name=mm_q]').fill("dina saric")
    expect(results).not_to_contain_text("Éva Žižek")
    expect(results).to_contain_text("Đina Šarić")
    same_page()
    print("PASS directory live search")

    login(True)
    start(admin+view+"players")
    check_layout(page, "roster")
    management = page.locator('[data-picker="players"]')
    management.locator('[data-filter=search]').fill("ceska104")
    expect(management.locator('[data-player]:visible')).to_have_count(1)
    expect(management.locator('[data-player]:visible')).to_contain_text("Šarić")
    management.locator('[data-filter=sort]').select_option("born")
    same_page()
    for key, value in [("directory","1"),("ranking","1"),("membership","unknown"),("permit","unknown"),("activity","active"),("dsb","unlinked"),("fide","unlinked")]:
        management.locator("[data-filter="+key+"]").select_option(value)
        expect(management.locator('[data-player]:visible')).to_have_count(1)
    same_page()
    print("PASS administrator roster without navigation")
    for section, selector in [("master","[data-venues]"),("openings","[data-openings]"),
                              ("presets",".matemate-admin h2"),("rights","[data-mm-settings]"),
                              ("data","button[value=data_create]")]:
        start(admin+view+section)
        expect(page.locator(selector).first).to_be_attached()
    print("PASS master data, settings and archive controls")

    for frontend, event in [(False,single),(True,tandem)]:
        if frontend:
            login(False)
            page.emulate_media(color_scheme="dark")
            page.set_viewport_size({"width":390,"height":830})
        url = (site+view+"manage" if frontend else admin+view+"tournaments")+"&id="+str(event)
        start(url)
        picker = page.locator('[data-picker="participants"]')
        expect(picker).to_be_visible()
        check_layout(page, "manager" if frontend else "admin")
        def row(pid):
            return picker.locator(f'[data-player="{pid}"]')
        def control(key):
            return picker.locator(f'[data-filter="{key}"]')
        def action(key):
            return picker.locator(f'[data-action="{key}"]')
        def count(key, value):
            expect(picker.locator(f'[data-count="{key}"]')).to_have_text(str(value))
        expect(row(robin)).to_have_count(0)
        expect(row(eva)).to_contain_text("1611" if frontend else "1911")
        control("club").select_option(label="Testverein104")
        control("age").select_option("u18")
        control("gender").select_option("f")
        count("found",1)
        expect(row(eva)).to_be_visible()
        row(eva).locator('input').press("Space")
        count("selected",1)
        control("age").select_option("s65")
        count("hidden",1)
        expect(picker.locator("[data-hidden-list] li")).to_contain_text("Éva Žižek (Königsstraße)")
        expect(row(dina)).to_be_visible()
        action("all").click()
        count("selected",2)
        control("search").fill("NoMatch104")
        count("found",0)
        count("hidden",2)
        action("reset").click()
        count("hidden",0)
        count("selected",2)
        control("sort").select_option("rating")
        action("clear").click()
        count("selected",0)
        control("search").fill("ake moller")
        count("found",1)
        action("all").click()
        control("search").fill("konigsstrasse")
        count("hidden",1)
        action("all").click()
        count("selected",2)
        same_page()
        assert picker.locator('[name=picker_end]').count() == 1
        with page.expect_navigation(wait_until="domcontentloaded"):
            action("add").click()
        page.goto(url,wait_until="domcontentloaded")
        expect(picker).to_be_visible()
        expect(row(eva)).to_have_count(0)
        expect(row(ake)).to_have_count(0)
        expect(row(dina)).to_have_count(1)
        print("PASS", "frontend manager" if frontend else "backend", "selection across filters, explicit registration, exclusion")
    assert not errors, errors
    # Reuse the synthetic single event with three registrations (and one bye).
    url = site+view+"manage&id="+str(single)
    live = url+"&presentation=1&format=raw"
    display = url+"&presentation=1&tmpl=component"
    guest = browser.new_context()
    for endpoint in (live, display):
        response = guest.request.get(endpoint)
        assert response.status == 403, (endpoint, response.status)
    guest.close()
    start(url)

    def send(form, **overrides):
        fields = form.locator('input[type=hidden]').evaluate_all(
            'els=>Object.fromEntries(els.map(e=>[e.name,e.value]))')
        fields.update(overrides)
        response = page.request.post(url, form=fields, max_redirects=0)
        assert response.status in (302,303), response.status
        start(url)

    rename = page.locator('form:has(input[value="rename_event"])')
    send(rename, title='Renamed 107')
    assert rename.locator('[name=title]').input_value() == 'Renamed 107'
    change = page.locator('form:has(input[value="change_format"])')
    send(change, target_format='single_swiss:blitz', confirm_format=1)
    assert not change.locator('option[value="single_swiss:blitz"]').count()
    send(change, target_format='single_swiss:rapid', confirm_format=1)
    assert not change.locator('option[value="single_swiss:rapid"]').count()
    print("PASS rename and switch discipline in Joomla without changing URL")
    send(page.locator("form:has([name=draft]):has(select[name=pairing_mode])").first,
         draft=1, pairing_mode="swiss", confirm_schedule=1)
    publish = page.locator('button[name=op][value=publish]')
    assert publish.count() == 1, page.locator("joomla-alert").all_text_contents()
    def state():
        response = page.request.get(live)
        assert response.ok, (response.status, response.text()[:120])
        return response.json()
    assert state()["scene"] == "standings.0"
    wall = page.context.new_page()
    wall.goto(display)
    wall.wait_for_selector(".mm-screen table")
    wall.evaluate("window.originalWindow = true")
    send(publish.locator("xpath=ancestor::form"),op="publish")
    drawn = state()
    assert drawn["scene"].startswith("pairs.") and drawn["scene"]!="pairs.0", drawn["scene"]
    assert page.request.get(live+"&revision="+drawn["revision"]).json() == {}
    wall.wait_for_function("document.querySelector('.mm-screen header').innerText.includes('1/3')",timeout=12000)
    send(page.locator('button[name=op][value=start]').locator('xpath=ancestor::form'),op='start')
    send(page.locator("form:has(input[value=single_result])").first, result="white")
    assert state()["scene"].startswith("standings.")
    assert wall.evaluate("window.originalWindow === true")
    wall.close()
    print("PASS protected live view, draft isolation, publish, start, result and unchanged poll")
    browser.close()
