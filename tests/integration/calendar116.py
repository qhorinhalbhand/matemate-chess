"""Exercise RC6 or measure the RC5 baseline on an isolated local Joomla with the test account."""
import argparse
import os
import re
import uuid
from urllib.parse import urlparse
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("base", help="http://127.0.0.1:PORT (MM_QA_USER, MM_QA_PASSWORD, optional MM_QA_SCREENSHOTS)")
parser.add_argument("--baseline", action="store_true", help="seed and measure RC5 only, on a separate clean site")
args = parser.parse_args()
base = args.base.rstrip("/")
assert urlparse(base).hostname == "127.0.0.1"
admin = base + "/administrator/index.php"
view = "?option=com_matemate&view=calendar"
calendar = admin + view
site = base + "/index.php" + view
marker = "RC6-" + uuid.uuid4().hex[:6]
shots = os.getenv("MM_QA_SCREENSHOTS")

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    guest = browser.new_page(viewport={"width": 1440, "height": 900})
    errors = []
    for p in (page, guest):
        p.set_default_timeout(120000)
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
            page.locator('[data-cc-editor] button.btn-primary').click()

    def screen(name, element):
        if shots:
            Path(shots).mkdir(parents=True, exist_ok=True)
            element.screenshot(path=str(Path(shots) / (("rc5-" if args.baseline else "rc6-") + name + ".png")))

    def create(title, start="2027-01-01", time="10:00", until="12:00", end="", repeat="", count=3,
               kind=0, status="confirmed", visibility="public", away=False, team=None):
        page.goto(calendar + "&ccmode=new")
        form("title").fill(marker + " · PSV – " + title)
        if not args.baseline:
            form("short_title").fill("★ " + title)
        form("description").fill("Schach am Rhein · Alle Spielstärken willkommen.")
        form("venue").select_option("custom")
        form("location").fill("Vereinsheim, Schachstraße 1, Duisburg")
        pickers = page.locator('[data-cc-panel="categories"] fieldset')
        for section, choice in [(0, 0), (1, kind)] + ([(2, team)] if team is not None else []):
            pickers.nth(section).locator("input[type=checkbox]").nth(choice).check()
        form("visibility").select_option(visibility)
        if visibility == "groups":
            form("groups][").first.check()
        if away:
            page.locator('[data-cc-panel="travel"] > summary').click()
            form("meeting").fill("Nordtor")
            form("directions").fill("Bus 42")
            form("meettime").fill(start + "T09:00")
        form("status").select_option(status)
        form("parts][0][start").fill(start)
        form("parts][0][time").fill(time)
        form("parts][0][until").fill(until)
        if time > until and not args.baseline:
            expect(form("parts][0][end")).to_have_value(end)
            form("parts][0][until").fill("23:00")
            expect(form("parts][0][end")).to_have_value(start)
            form("parts][0][until").fill(until)
            expect(page.locator("[data-cc-duration]").first).to_contain_text("7")
            if shots:
                form("parts][0][until").scroll_into_view_if_needed()
                page.screenshot(path=str(Path(shots)/'overnight.png'))
        elif end:
            form("parts][0][end").fill(end)
        if repeat:
            form("repeat").select_option(repeat)
            form("count").fill(str(count))
        save()
        if not args.baseline and not page.locator('.mm-cc article').filter(has_text=marker + " · PSV – " + title).count():
            # The RC7 default deliberately excludes past entries. Also handles wall-clock rollover.
            from urllib.parse import quote
            page.goto(calendar+'&period=all&search='+quote(marker+' · PSV – '+title))
        row = page.locator(".mm-cc article").filter(has_text=marker + " · PSV – " + title)
        expect(row).to_have_count(1)
        return re.search(r"event=(\d+)", row.locator("a").first.get_attribute("href"))[1]

    if os.getenv("MM_QA_REUSE_116"):
        page.goto(calendar)
        row = page.locator(".mm-cc article").filter(has_text="PSV – Vereinsabend").last
        marker = row.locator("strong").text_content().split(" · ")[0]
        print(marker)
        evening = re.search(r"event=(\d+)", row.locator("a").first.get_attribute("href"))[1]
    else:
        create("Jugendtraining", time="17:30", until="19:00", repeat="weekly", count=52, kind=2)
        evening = create("Vereinsabend", time="19:00", until="02:00", end="2027-01-02", repeat="weekly", count=52, kind=3)
        create("Sonntagstraining", "2027-01-03", "14:30", "16:30", repeat="weekly", kind=2)
        create("Jugendturnier", repeat="monthly")
        for title in ("Blitz", "Rapid", "Chess960"):
            create("Triathlon " + title)
        create("PSV I", kind=1, team=0, away=True)
        create("PSV II", kind=1, team=1, status="moved")
        create("Wintercamp", "2027-01-30", end="2027-02-02")
        create("Absage", status="cancelled")
        create("Vertraulich", visibility="groups")
        create("Archiv", "2020-01-02")
    main = guest.locator(".matemate-public .mm-cc").first
    guest.goto(site)
    search = main.locator("[data-cc-search]")
    search.fill(marker)
    cards = main.locator("[data-cc-item]:visible")
    expect(main.locator('[data-cc-results][aria-busy]')).to_have_count(0)
    # Once January 2027 is past, use the very same fixtures in the archive.
    listing = site
    if cards.filter(has_text="PSV I").count() < 2 or cards.count() < 8:
        listing = site + "&ccmode=archive"
        guest.goto(listing)
        search.fill(marker)
        expect(main.locator('[data-cc-results][aria-busy]')).to_have_count(0)
    expect(cards.first).to_be_visible()
    print("list height of first 8", cards.evaluate_all("a=>a[7].getBoundingClientRect().bottom-a[0].getBoundingClientRect().top"))
    main.scroll_into_view_if_needed()
    if shots:
        Path(shots).mkdir(parents=True, exist_ok=True)
        guest.screenshot(path=str(Path(shots) / ("rc5-list.png" if args.baseline else "rc6-list.png")))
    guest.goto(site + "&ccmode=month&month=2027-01")
    search.fill(marker)
    month = main.locator(".mm-cc-month")
    print("January height", month.bounding_box()["height"])
    screen("january", month)
    if args.baseline:
        assert not errors, errors
        browser.close()
        raise SystemExit(0)
    for date, col in [(1, 4), (3, 6), (4, 0)]:
        day = month.locator(f'time[datetime="2027-01-0{date}"]')
        actual = day.bounding_box()["x"] - month.bounding_box()["x"]
        assert int(actual * 7 / month.bounding_box()["width"]) == col
    assert marker + " · PSV – Vertraulich" not in guest.content()
    expect(month.locator("[data-cc-more]:visible").first).to_have_text(re.compile(r"\+\s*6"))
    month.locator("[data-cc-more]:visible").first.click()
    expect(main.locator("[data-cc-day-list] article:visible")).to_have_count(9)
    search.fill("★ Vereinsabend")
    expect(month.locator("article:visible").first).to_contain_text("★ Vereinsabend")
    main.locator("[data-cc-prev]").click()
    expect(main.locator("[data-cc-year]")).to_have_value("2026")
    expect(search).to_have_value("★ Vereinsabend")
    guest.go_back()
    expect(main.locator("[data-cc-year]")).to_have_value("2027")
    search.fill(marker)
    guest.set_viewport_size({"width": 390, "height": 844})
    month.locator('time[datetime="2027-01-01"]').click()
    expect(main.locator("[data-cc-day-list] article:visible")).to_have_count(9)
    assert month.evaluate("el=>el.scrollWidth <= el.clientWidth + 2")
    screen("mobile", month)
    guest.set_viewport_size({"width": 1440, "height": 900})
    guest.goto(listing)
    search.fill(marker)
    expect(main.locator('[data-cc-results][aria-busy]')).to_have_count(0)
    first = cards.filter(has_text="Bus 42").first
    first.locator("summary").click()
    expect(first).to_contain_text("Nordtor")
    assert len(set(cards.evaluate_all("els=>els.map(e=>getComputedStyle(e).borderInlineStartColor)"))) >= 3
    first.locator("summary").click()
    for i, index in [(0, 0), (1, 3)]:
        groups = main.locator("[data-cc-group]").evaluate_all("els=>[...new Set(els.map(e=>e.dataset.ccGroup))]")
        pick = main.locator(f'[data-cc-group="{groups[i]}"]').nth(index)
        pick.locator("xpath=ancestor::details[1]/summary").click()
        pick.check()
    expect(main.locator('[data-cc-results][aria-busy]')).to_have_count(0)
    assert all("Vereinsabend" in item for item in cards.all_text_contents())
    if not cards.count():
        # A match may have finished while the club evening is still on the same day.
        guest.goto(site)
        search.fill(marker + " · PSV – Vereinsabend")
        expect(cards.first).to_be_visible()
    feed = main.locator("[data-cc-feed]").input_value()
    raw = guest.request.get(feed).text()
    assert raw.count("BEGIN:VEVENT") == 52 and "Vertraulich" not in raw
    assert "DTEND:20270102T010000Z" in raw
    cards.first.locator("summary").click()
    screen("details", cards.first)
    url = cards.first.locator("a", has_text="ICS").first.get_attribute("href")
    assert guest.request.get(url).text().count("BEGIN:VEVENT") == 1
    guest.goto(site + "&ccmode=archive")
    search.fill(marker)
    expect(cards.filter(has_text="PSV – Archiv")).to_have_count(1)
    page.goto(calendar + "&ccmode=edit&event=" + evening)
    page.locator('[data-cc-panel="more_parts"] > summary').click()
    rows = page.locator("[data-cc-occurrence]")
    expect(rows).to_have_count(51)
    rows.first.scroll_into_view_if_needed()
    if shots: page.screenshot(path=str(Path(shots)/'repeats.png'))
    assert rows.first.bounding_box()["height"] < 72
    rows.first.locator(":scope > summary").click()
    form("parts][1][until").fill("00:00")
    if form("parts][1][scope").count():
        form("parts][1][scope").select_option("following")
        expect(rows.first.locator("[data-cc-apply] span")).to_contain_text("29-01-27")
        expect(rows.first.locator("[data-cc-apply] span")).not_to_contain_text("01-01-27")
        form("parts][1][scope").select_option("")
    save()
    after = guest.request.get(feed).text()
    assert "DTEND:20270108T230000Z" in after
    assert set(re.findall(r"UID:([^\r\n]+)", raw)) == set(re.findall(r"UID:([^\r\n]+)", after))
    # RC7. A single override must win over the series colour. Internal filing must not withdraw a public event.
    page.goto(calendar + "&ccmode=edit&event=" + evening)
    form("color").fill("#01468F")
    page.locator('[data-cc-part] [data-cc-panel="exceptions"] > summary').click()
    form("parts][0][color").fill("#BA3210")
    save()
    guest.goto(site + "&ccmode=month&month=2027-01")
    search.fill(marker + " · PSV – Vereinsabend")
    before_archive = guest.request.get(feed).text()
    for date, expected in (("2027-01-01", "#ba3210"), ("2027-01-08", "#01468f")):
        row = month.locator('[data-cc-day="'+date+'"] article').filter(has_text="Vereinsabend").first
        assert expected in row.get_attribute('style')
    page.goto(calendar + "&period=all&search=" + marker)
    row = page.locator(".mm-cc-index article").filter(has_text=marker + " · PSV – Vereinsabend")
    row.locator("input[type=checkbox]").check()
    with page.expect_navigation():
        page.locator('#mm-cc-bulk button[value=archive]').click()
    expect(row).to_have_count(0)
    page.goto(calendar+"&period=archive&search="+marker)
    row.locator("input[type=checkbox]").check()
    archived = guest.request.get(feed).text()
    assert re.findall(r"(?:UID|SEQUENCE):[^\r\n]+",before_archive)==re.findall(r"(?:UID|SEQUENCE):[^\r\n]+",archived)
    with page.expect_navigation():
        page.locator('#mm-cc-bulk button[value=restore]').click()
    page.goto(calendar + "&period=all&search=" + marker)
    expect(row).to_have_count(1)
    page.goto(calendar+"&period=past&search="+marker)
    expect(page.locator(".mm-cc-index article").filter(has_text=marker + " · PSV – Archiv")).to_have_count(1)
    page.goto(calendar + "&ccmode=edit&event=" + evening)
    page.locator('[data-cc-part] [data-cc-panel="exceptions"] > summary').click()
    page.locator('[data-cc-part] [data-cc-auto-color]').click()
    expect(form("parts][0][color")).to_have_value("")
    page.locator('[data-cc-panel=basic] [data-cc-auto-color]').click()
    expect(form("color")).to_have_value("")
    save()
    page.goto(calendar+"&ccmode=new")
    page.locator('[data-cc-panel=connections] > summary').click()
    option=form("source").locator('option[value^="tournament:"]').first
    if option.count():
        form("source").select_option(option.get_attribute("value"))
        expect(page.locator('[data-cc-preview-source] p').first).to_be_visible(timeout=30000)
        assert form("title").get_attribute("placeholder")
    assert not errors, errors
    print("PASS RC7 individual colours, internal archive, restore, past and source controls")
    print("PASS RC6 calendar, list, month, day, mobile, filters, archive and stable feed")
    browser.close()
