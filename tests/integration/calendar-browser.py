"""Disposable Joomla only. Run after filters-browser.py with the same base URL."""
import os
import re
import sys
import uuid
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright, expect

base = sys.argv[1].rstrip("/")
if urlparse(base).hostname != "127.0.0.1":
    raise ValueError("Only the disposable loopback installation")
admin = base + "/administrator/index.php"
view = "?option=com_matemate&view=calendar"
calendar = admin + view
site = base + "/index.php" + view
marker = "Calendar-" + uuid.uuid4().hex[:8]

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    guest = browser.new_page()
    errors = []
    for p in (page, guest):
        p.set_default_timeout(12000)
        p.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(admin)
    fields = page.locator("form:has(#mod-login-username) input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ["MM_QA_USER"], passwd=os.environ["MM_QA_PASSWORD"])
    page.request.post(admin, form=fields, max_redirects=0)

    def form(key):
        return page.locator('.mm-cc [name="cc['+key+']"]')

    def save():
        with page.expect_navigation():
            page.locator(".mm-cc-form button.btn-primary").first.click()

    def create(visibility):
        page.goto(calendar)
        page.locator('.mm-cc a[href*="ccmode=new"]').click()
        form("title").fill(marker + visibility)
        picker = page.locator('[data-cc-panel="categories"] fieldset').first
        picker.locator("[data-cc-find]").fill(picker.locator(".mm-cc-choices label").first.text_content().strip())
        picker.locator("input[type=checkbox]").first.check()
        picker.locator("[data-cc-find]").fill("absent")
        expect(picker.locator("input[type=checkbox]").first).to_be_visible()
        expect(form("visibility")).to_have_value("draft")
        expect(form("groups][").first).to_be_hidden()
        form("visibility").select_option(visibility)
        if visibility == "groups":
            form("groups][").first.check()
        page.locator('[data-cc-panel="travel"] > summary').click()
        form("contact").fill(marker + "contact")
        form("parts][0][start").fill("2091-06-05")
        expect(form("parts][0][end")).to_have_value("2091-06-05")
        form("parts][0][end").fill("2091-06-06")
        form("parts][0][start").fill("2091-06-04")
        expect(form("parts][0][end")).to_have_value("2091-06-06")
        form("parts][0][start").fill("2091-06-05")
        form("parts][0][all_day").check()
        expect(form("parts][0][time")).to_be_hidden()
        form("repeat").select_option("fortnight")
        form("count").fill("2")
        expect(page.locator("[data-cc-preview]")).to_contain_text("19-06-91")
        save()
        row = page.locator(".mm-cc article").filter(has_text=marker + visibility)
        expect(row).to_have_count(1)
        return re.search(r"event=(\d+)", row.locator("a").first.get_attribute("href"))[1]

    visible, draft, private = [create(v) for v in ("public", "draft", "groups")]
    guest.goto(site)
    # Automatic tournament dates may push the two occurrences onto later pages.
    guest.locator(".matemate-public [data-cc-search]").fill(marker)
    cards = guest.locator(".matemate-public [data-cc-item]").filter(has_text=marker)
    expect(cards).to_have_count(2)
    expect(cards.first).to_contain_text("05-06-91")
    expect(cards.last).to_contain_text("19-06-91")
    for secret in ("contact", "draft", "groups"):
        assert marker + secret not in guest.content()
    search = guest.locator(".matemate-public [data-cc-search]")
    search.fill(marker + "absent")
    expect(cards.first).to_be_hidden()
    search.fill(marker)
    expect(cards.first).to_be_visible()
    guest.locator(".matemate-public .mm-cc details summary").first.click()
    guest.locator(".matemate-public [data-cc-group]").first.check()
    expect(guest.locator('[data-cc-results][aria-busy]')).to_have_count(0)
    feed = guest.locator("[data-cc-feed]").input_value()
    assert "category" in feed
    response = guest.request.get(feed)
    assert response.ok and "text/calendar" in response.headers["content-type"]
    raw = response.text()
    assert raw.count("BEGIN:VEVENT") == 2 and "DTEND;VALUE=DATE:20910607" in raw
    uids = set(re.findall(r"UID:([^\r\n]+)", raw))
    assert len(uids) == 2 and marker + "contact" not in raw
    for secret in (draft, private):
        for suffix in ("", "&format=raw&ics=1"):
            assert marker not in guest.request.get(site + "&event=" + secret + suffix).text()
    cards.last.locator("summary").click()
    cards.last.locator("h3 a").click()
    expect(cards).to_have_count(1)
    guest.goto(site + "&ccmode=month&month=2091-06")
    expect(guest.locator('.mm-cc-month div:has(time[datetime="2091-06-10"]) article')).to_have_count(0)
    expect(guest.locator('.mm-cc-month div:has(time[datetime="2091-06-19"]) article')).to_have_count(1)
    page.goto(calendar + "&ccmode=edit&event=" + visible)
    def values():
        return page.locator("[data-cc-editor]").evaluate(
            """f=>[...new FormData(f)].filter(([k])=>k.startsWith('cc['))""")

    before = values()
    save()
    page.goto(calendar + "&ccmode=edit&event=" + visible)
    assert before == values()
    page.locator('[data-cc-panel="more_parts"] > summary').click()
    page.locator("[data-cc-occurrence] > summary").first.click()
    page.locator('[data-cc-panel="more_parts"] [data-cc-panel="exceptions"] > summary').first.click()
    form("parts][1][venue").select_option("custom")
    form("parts][1][place").fill("Hall B")
    form("parts][1][status").select_option("cancelled")
    save()
    changed = guest.request.get(feed).text()
    assert changed.count("STATUS:CANCELLED") == 1 and "LOCATION:Hall B" in changed
    assert uids == set(re.findall(r"UID:([^\r\n]+)", changed))
    print("PASS calendar recurrence, exclusions, direct requests, monthly gap, filters and stable cancellation")

    # Publish two synthetic module instances using Joomla's own module form.
    for i in (1, 2):
        page.goto(admin + "?option=com_modules&view=select&client_id=0")
        page.locator("a.new-module").filter(has_text=re.compile(
            "Upcoming events|Kommende Veranstaltungen|mod_matemate_calendar", re.I)).first.click()
        module = page.locator("#module-form")
        expect(module.locator('[name="jform[params][cc_count]"]')).to_be_attached()
        values = module.evaluate("el=>Object.fromEntries(new FormData(el))")
        values.update({"task": "module.save", "jform[title]": marker + "Module" + str(i),
                       "jform[position]": "sidebar-right", "jform[published]": "1",
                       "jform[assignment]": "0", "jform[params][cc_sources][]": "manual",
                       "jform[params][cc_count]": str(i)})
        page.request.post(module.evaluate("el=>el.action"), form=values)
    guest.goto(base + "/")
    for i in (1, 2):
        expect(guest.get_by_text(marker + "Module" + str(i), exact=True)).to_be_visible()
    modules = guest.locator(".mm-cc").filter(has_text=marker + "public")
    expect(modules).to_have_count(2)
    assert sorted(m.locator("article").count() for m in modules.all()) == [1, 2]
    page.goto(calendar + "&ccmode=edit&event=" + visible)
    form("visibility").select_option("draft")
    save()
    assert marker not in guest.request.get(feed).text()
    guest.reload()
    expect(modules).to_have_count(0)
    page.set_viewport_size({"width": 390, "height": 844})
    for kind in ("evening", "youth", "external"):
        page.goto(calendar + "&ccmode=new")
        form("title").fill(marker + kind)
        form("parts][0][start").fill("2091-07-04")
        form("parts][0][time").fill("18:00")
        category = {"evening": "Vereinsabend|Club night", "youth": "Training", "external": "Mannschaftsspiel|Team match"}[kind]
        page.locator('.mm-cc-choices label').filter(has_text=re.compile(category, re.I)).first.locator('input').check()
        if kind == "evening":
            editor = page.locator(".mm-cc-form").first
            for width in (375,768,1366,1920):
                page.set_viewport_size({"width":width,"height":768})
                for theme in ("light","dark"):
                    page.emulate_media(color_scheme=theme)
                    page.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
                    assert editor.evaluate("el=>el.scrollWidth<=el.clientWidth+2"), width
                    if os.environ.get("MM_QA_SCREENSHOTS"):
                        editor.screenshot(path=os.environ["MM_QA_SCREENSHOTS"]+f"/calendar-{width}-{theme}.png")
        if kind == "youth":
            form("youth").select_option("1")
            form("repeat").select_option("monthly")
            form("limit_mode").select_option("through")
            form("through").fill("2091-09-04")
            expect(page.locator("[data-cc-preview]")).to_have_text("04-07-91 · 04-08-91 · 04-09-91")
        if kind == "external":
            form("external").check()
            form("venue").select_option("custom")
            form("location").fill("Hall C")
        save()
        expect(page.locator(".mm-cc article").filter(has_text=marker + kind)).to_have_count(1)
    assert not errors, errors
    print("PASS module instances, independent counts and withdrawal in module and feed")
    browser.close()
