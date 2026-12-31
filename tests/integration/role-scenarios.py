# Separate Joomla sessions and confirmed permissions migration on ephemeral CI.
import json
import os
from pathlib import Path
import subprocess
import sys
from playwright.sync_api import expect, sync_playwright

if os.environ.get("GITHUB_ACTIONS") != "true" or len(sys.argv) != 2:
    raise SystemExit("Only run on the synthetic GitHub Actions installation")
root = Path(sys.argv[1]).resolve(strict=True)
base = "http://127.0.0.1:18080"
admin = base + "/administrator/index.php"
site = base + "/index.php"
view = "?option=com_matemate&view="
settings = admin + view + "rights&section="
roles = settings + "rights&pane="
manage = site + view + "manage&id="
password = os.environ["MM_QA_PASSWORD"]
fixture = ["php", str(Path(__file__).with_suffix(".php")), str(root), "--synthetic-local-test"]


def stage(name, *ids):
    output = subprocess.check_output(fixture + [name] + list(map(str, ids)), text=True)
    assert not any(word in output for word in ("Deprecated:", "Warning:", "Fatal error:")), output
    if name in ("prepare", "desk"):
        return json.loads(output.strip().splitlines()[-1])
    print(output.strip())


def fields(form):
    return form.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")


def login(browser, username, backend):
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    url = admin if backend else site + "?option=com_users&view=login"
    page.goto(url)
    selector = "form:has(#mod-login-username)" if backend else 'form:has(input[name="username"])'
    data = fields(page.locator(selector).first)
    data["username"] = username
    data["passwd" if backend else "password"] = password
    if not backend:
        data.update(task="user.login", option="com_users")
        url = site + "?option=com_users&task=user.login"
    page.request.post(url, form=data, max_redirects=0)
    return page


def submit(page, form):
    with page.expect_navigation(wait_until="domcontentloaded"):
        form.locator('button[name=matemate_task][value=rights_save]').click()


def assign(page, username, role, tournament=None, omit=False, youth=False):
    page.goto(roles + "users")
    form = page.locator("form:has(input[name=operation][value=assign])")
    expect(form).to_be_visible()
    expect(form.locator("select:visible")).to_have_count(2)
    form.locator("[data-lookup]:has(select[name=subject]) input").fill(username)
    option = form.locator('select[name=subject] option').filter(has_text="(" + username + ")")
    expect(option).to_have_count(1)
    form.locator('select[name=subject]').select_option(option.get_attribute("value"))
    form.locator("select[name=role]").select_option(str(role))
    if role == 3:
        expect(form.locator("select:visible")).to_have_count(2)
    if role == 7:
        expect(form.locator('select[name="tournament[]"]')).to_be_visible()
        expect(form.locator('select[name="team[]"]')).to_be_hidden()
    if tournament:
        form.locator('select[name="tournament[]"]').select_option(str(tournament))
    if omit:
        form.locator('[data-scope=omit] summary').click()
        form.locator('select[name="omit[]"]').select_option("E16")
    if youth:
        form.locator('select[name="area[]"]').select_option("1")
    submit(page, form)
    page.goto(roles + "users")
    expect(page.locator("[data-mm-settings] tbody")).to_contain_text("(" + username + ")")


event_ids = stage("prepare")
desk = stage("desk")
direct, review, other, team, season, entry, fixture_id, player = event_ids
squads = site + view + f'squads&entry={entry}&pane=availability'
for username, group in (("desk115", "Registered"), ("director112", "Registered"), ("review112", "Registered"),
                        ("captain113", "Author"), ("sport113", "Registered"),
                        ("youth112", "Jugendwart"), ("editor112", "Jugendwart")):
    # Only the two backend users need Joomla core.manage and backend login.
    cmd = ["php", str(root / "cli/joomla.php"), "user:add", "--no-interaction",
           "--username=" + username, "--name=" + username, "--password=" + password,
           "--email=" + username + "@example.org", "--usergroup=" + group]
    if subprocess.run(cmd, check=False).returncode:
        raise RuntimeError("Could not provision synthetic " + username)

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    guest = browser.new_page()
    guest.goto(manage + str(other))
    assert "Foreign112" not in guest.content()
    guest.goto(squads)
    expect(guest.locator('section[data-squads]')).to_have_count(0)
    guest.close()
    page = login(browser, os.environ["MM_QA_USER"], True)
    page.goto(roles + "roles")
    panel = page.locator("[data-mm-settings]")
    expect(panel).to_be_visible()
    expect(panel).not_to_contain_text("JSON")
    expect(panel.locator("textarea[name=bindings], input[type=number]")).to_have_count(0)
    page.goto(roles + "matrix&role=7")
    search = panel.locator("[data-task-search]")
    search.fill("E16")
    expect(panel.locator("tr[data-section]:visible")).to_have_count(1)
    expect(panel.locator('select[name="grant[E16]"]')).to_have_value("A")
    expect(panel.locator('select[name="grant[O01]"]')).to_have_value("-")
    page.goto(roles + "roles")
    clone = panel.locator("form:has(input[name=operation][value=clone])")
    clone.locator("select[name=role]").select_option("9")
    clone.locator("input[name=name]").fill("CaptainTemplate113")
    submit(page, clone)
    page.goto(roles + "matrix&role=17")
    matrix = panel.locator("form:has(input[name=operation][value=matrix])")
    expect(matrix.locator('select[name="grant[O09]"]')).to_have_value("T")
    matrix.locator('select[name="grant[O09]"]').select_option("-")
    submit(page, matrix)
    page.goto(roles + "groups")
    assignment = panel.locator("form:has(input[name=operation][value=assign])")
    assignment.locator("select[name=subject]").select_option("3")
    assignment.locator("select[name=role]").select_option(label="CaptainTemplate113")
    assignment.locator('select[name="team[]"]').select_option(str(team))
    assignment.locator('select[name="season[]"]').select_option(str(season))
    assignment.locator('[data-scope=omit] summary').click()
    assignment.locator('select[name="omit[]"]').select_option("O31")
    submit(page, assignment)
    assign(page, "desk115", 7, desk)
    assign(page, "sport113", 3)
    assign(page, "director112", 7, direct)
    assign(page, "review112", 7, review, omit=True)
    assign(page, "youth112", 5, youth=True)
    assign(page, "editor112", 12)
    page.goto(roles + "effective")
    account = panel.locator("select[name=account]")
    direct_option = account.locator("option").filter(has_text="(director112)")
    account.select_option(direct_option.get_attribute("value"))
    panel.locator("select[name=check_tournament]").select_option(str(direct))
    with page.expect_navigation(wait_until="domcontentloaded"):
        panel.locator("form:has(select[name=account]) button").click()
    e16 = panel.locator("tr").filter(has=page.locator("th", has_text="E16")).locator("td").last
    expect(e16).to_contain_text("(A)")
    if os.environ.get("MM_QA_SCREENSHOTS"):
        folder = Path(os.environ["MM_QA_SCREENSHOTS"])
        folder.mkdir(parents=True, exist_ok=True)
        for width in (375, 768, 1280):
            page.set_viewport_size({"width": width, "height": 900})
            e16.scroll_into_view_if_needed()
            page.screenshot(path=folder / f"permissions-{width}.png")
    stage("draft", *event_ids)
    page.goto(roles + "roles")
    panel.locator('a[href*="review=1"]').click()
    activation = panel.locator("form:has(input[name=operation][value=activate])")
    expect(activation).to_be_visible()
    expect(panel).to_contain_text("director112")
    activation.locator("input[name=confirm]").check()
    submit(page, activation)
    stage("active", *event_ids)
    print("PASS: Joomla rights management, matrix filter, draft and global activation")

    lead = login(browser, "desk115", False)
    lead.goto(manage + str(desk))
    region = lead.locator("#mm-registration")
    query = region.locator("input[name=query]")
    expect(query).to_be_visible()
    data = fields(region.locator("form").first)
    denied = lead.request.post(manage + str(other), form=dict(data, return_id=other,
        tournament_id=other, query="López", source="all"))
    assert "error" in denied.json()
    query.fill("Sam115")
    expect(region.locator("tbody tr")).to_have_count(2)
    query.fill("Former115")
    expect(region.locator("tbody tr")).to_have_count(0)
    for term in ("López", "91599322", "Mueller", "Intern115"):
        with lead.expect_response(lambda r: r.request.method == "POST" and "application/json" in
                                  r.headers.get("content-type", "")) as search:
            query.fill(term)
        assert "2002-02-04" not in search.value.text()
        button = region.locator("tbody button")
        expect(button).to_have_count(1)
        if term == "López":
            expect(region.locator("tbody")).to_contain_text("NU115672")
            expect(region.locator("tbody")).to_contain_text("91599321")
            if os.environ.get("MM_QA_SCREENSHOTS"):
                for width in (375, 768, 1366, 1920):
                    lead.set_viewport_size({"width": width, "height": 900})
                    region.screenshot(path=folder / f"registration-{width}.png")
        button.press("Enter")
        expect(query).to_have_value("")
        expect(query).to_be_focused()
        query.fill(term)
        expect(region.locator("tbody tr")).to_have_count(1)
        expect(region.locator("tbody button")).to_have_count(0)
    region.locator("summary").click()
    region.locator("[name=first_name]").fill("Manual115")
    region.locator("[name=last_name]").fill("Example")
    region.locator("details button").click()
    expect(region.locator("details [role=status]")).to_contain_text("✓")
    stage("deskcheck", desk)
    lead.close()

    captain = login(browser, "captain113", False)
    captain.set_viewport_size({"width": 375, "height": 800})
    captain.goto(squads)
    availability = captain.locator("section[data-squads] form[data-op=availability]").first
    expect(availability).to_be_visible()
    key = f"available[{player}]"
    expect(captain.locator(f'select[form="avail{fixture_id}"][name="{key}"]')).to_have_count(1)
    captain.evaluate("window.mmNoReload = true")
    captain.locator(f'select[form="avail{fixture_id}"][name="{key}"]').select_option("1")
    availability.locator("button").click()
    expect(availability.locator('[role=status]')).to_contain_text("✓")
    assert captain.evaluate("window.mmNoReload")
    captain.goto(squads)
    expect(captain.locator(f'select[form="avail{fixture_id}"][name="{key}"]')).to_have_value("1")
    retry = {**fields(availability), key: "2"}
    # Separate HTTP servers, database connections, Joomla accounts and sessions.
    import concurrent.futures
    import urllib.parse
    import urllib.request
    import time
    sport = login(browser, "sport113", False)
    fixtures_url = squads
    def claim(client, index):
        client.goto(fixtures_url)
        f = client.locator("form[data-op=availability]").nth(index)
        headers = {"Cookie": "; ".join(c["name"]+"="+c["value"] for c in client.context.cookies())}
        return {**fields(f), key: "3"}, headers
    a, b = claim(captain, 0), claim(sport, 1)
    def submit_claim(port, req):
        data, headers = req
        url = fixtures_url.replace(":18080", ":"+str(port))
        request = urllib.request.Request(url, urllib.parse.urlencode(data).encode(), headers)
        with urllib.request.urlopen(request, timeout=30) as response:
            assert response.status == 200
    worker = subprocess.Popen(["php","-S","127.0.0.1:18084","-t",str(root)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        time.sleep(1)
        assert worker.poll() is None
        with concurrent.futures.ThreadPoolExecutor(2) as executor:
            list(executor.map(submit_claim,[18080,18084],[a,b]))
        stage("race", *event_ids)
        submit_claim(18080,b)  # Replaying stale data must still fail.
        stage("race", *event_ids)
        submit_claim(18080,claim(sport,0))
        submit_claim(18080,claim(sport,1))
        stage("retry", *event_ids)
    finally:
        worker.terminate()
        worker.wait()
    captain.goto(squads)
    retry = {**fields(availability), key: "2"}
    stage("revoke", *event_ids)
    captain.request.post(squads, form=retry, max_redirects=0)
    captain.goto(squads)
    expect(captain.locator("section[data-squads]")).to_have_count(0)
    stage("revoked", *event_ids)
    captain.close()
    youth = login(browser, "youth112", True)
    youth.goto(admin + view + "tournaments&kind=single")
    box = youth.locator('.mm-youth input[name=youth_event]')
    expect(box).to_be_checked()
    assert box.evaluate("el=>el.required")
    for width in (375, 768, 1366, 1920):
        youth.set_viewport_size({"width":width, "height":900})
        expect(box).to_be_visible()
        rect = box.bounding_box()
        assert 12 <= rect["width"] <= 40 and rect["x"] + rect["width"] <= width
        youth.locator('#mm-youth-help').click()
        expect(box).to_be_checked()
    youth.goto(settings + "events")
    youth_form = youth.locator("form:has(input[name=operation][value=youth])")
    expect(youth_form).to_be_visible()
    expect(youth.locator('input[name="settings[age_group]"]')).to_have_count(0)
    youth_form.locator('input[name="group_name"]').fill("U18 proposal")
    youth_form.locator('input[name="age_group"]').fill("18")
    youth_private = youth_form.locator('input[name="private"]')
    original_private = youth_private.is_checked()
    youth_private.check()
    submit(youth, youth_form)
    youth.goto(roles + "users")
    expect(youth.locator('select[name=subject]')).to_have_count(0)
    assert "director112" not in youth.content()
    editor = login(browser, "editor112", True)
    editor.goto(admin + view + "calendar&ccmode=categories")
    expect(editor.locator('.mm-cc a[aria-current=page][href*="ccmode=categories"]')).to_be_visible()
    editor.goto(roles + "matrix")
    expect(editor.locator("[data-matrix]")).to_have_count(0)
    print("PASS: separate backend sessions, youth defaults and calendar categories")

    for username, event in (("director112", direct), ("review112", review)):
        lead = login(browser, username, False)
        lead.goto(manage + str(other))
        assert "Foreign112" not in lead.content()
        lead.goto(manage + str(event))
        form = lead.locator('form:has(input[name=matemate_task][value=finalize_tournament])').first
        expect(form).to_have_count(1)
        data = fields(form)
        assert data["return_view"] == "tournaments" and int(data["return_id"]) == event
        lead.request.post(manage + str(other), form=dict(data, return_id=other, tournament_id=other),
                          max_redirects=0)
        lead.request.post(manage + str(event), form=dict(matemate_task="finalize_tournament",
                          return_view="tournaments", return_id=event, tournament_id=event), max_redirects=0)
        if event == direct:
            stage("active", *event_ids)
        for _ in range(2):
            lead.request.post(manage + str(event), form=data, max_redirects=0)
    stage("played", *event_ids)
    # Restore the synthetic site's youth visibility before the public menu tests.
    youth.goto(settings + "events")
    expect(youth_private).to_be_checked()
    youth_private.set_checked(original_private)
    submit(youth, youth_form)
    youth.goto(settings + "events")
    assert youth_private.is_checked() == original_private
    page.goto(roles + "roles")
    restore = panel.locator("form:has(input[name=operation][value=restore])")
    restore.locator("input[name=confirm]").check()
    submit(page, restore)
    stage("restored", *event_ids)
    browser.close()
    print("PASS: direct requests, foreign scope, CSRF, E15 with and without E16, repeated submission")
