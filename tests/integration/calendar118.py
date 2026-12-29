"""Run last on a disposable loopback installation. Restore the original SEF setting."""
import json
import re
import stat
import time
import subprocess
import sys
import uuid
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright, expect

base, site = sys.argv[1:]
assert urlparse(base).hostname == "127.0.0.1"
config = Path(site, "configuration.php")
original = config.read_bytes()
permissions = stat.S_IMODE(config.stat().st_mode)
tag = "cc" + uuid.uuid4().hex[:8]


def fixture(action):
    out = subprocess.check_output(["php", str(Path(__file__).with_name("joomla-calendar118.php")),
                                   site, "--synthetic-local-test", tag, action], text=True)
    if out:
        return json.loads(out.splitlines()[-1])


seed = fixture("seed")
try:
    config.chmod(permissions | stat.S_IWUSR)
    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        page = browser.new_page()
        page.set_default_timeout(12000)
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        root = page.locator("[data-cc-public]")
        cards = root.locator("[data-cc-list] article")
        search = root.locator("[data-cc-search]")
        pages = root.locator("[data-cc-pages]")
        feed = root.locator("[data-cc-feed]")

        def menu(key):
            if sef:
                return base + "/index.php/" + tag + key
            view = "tournaments" if key == "overview" else "calendar"
            return base + "/index.php?option=com_matemate&view=" + view + "&Itemid=" + str(ids[key])

        def general():
            page.goto(menu("overview"))
            page.locator(".matemate-head nav a").first.click()
            expect(cards).to_have_count(12)
            search.fill(tag + "Adult")
            expect(cards).to_have_count(7)
            expect(cards.filter(has_text=tag+"Adult")).to_have_count(7)
            assert tag+"Private" not in page.content()

        for sef in [False, True]:
            setting = b"true" if sef else b"false"
            changed, n = re.subn(rb"public \$sef = (true|false);", b"public $sef = "+setting+b";", original)
            assert n == 1
            config.write_bytes(changed)
            ids = dict(seed)
            # PHP may cache configuration.php across requests until OPcache revalidates it.
            if sef:
                for attempt in range(6):
                    if page.request.get(menu("overview")).ok:
                        break
                    time.sleep(1)
                else:
                    raise AssertionError("Joomla SEF route unavailable after configuration change")
            general()
            if not sef:
                ids.update(fixture("menus"))
                menus = dict(ids)
            else:
                ids.update(menus)
            general()
            search.fill(tag)
            expect(pages.locator("strong")).to_contain_text("273")
            assert tag+"Private" not in page.content() and tag+"Hidden" not in page.content()
            raw = page.request.get(feed.input_value()).text()
            assert raw.count("BEGIN:VEVENT") == 291 and tag+"Private" not in raw and tag+"Hidden" not in raw
            for name in ("Future", "Today", "Old"):
                assert raw.count("SUMMARY:"+tag+name) == 1
            first = cards.locator("h3 a").evaluate_all("a=>a.map(e=>e.href)")
            pages.locator('[data-cc-page="2"]').first.click()
            expect(search).to_have_value(tag)
            assert set(first).isdisjoint(cards.locator("h3 a").evaluate_all("a=>a.map(e=>e.href)"))
            pages.locator("a").last.click()
            expect(cards).to_have_count(9)
            expect(cards.first).to_contain_text(tag+"Club")
            expect(cards.filter(has_text=tag+"Adult")).to_have_count(7)
            expect(cards.last).to_contain_text(tag+"Future")
            detail = cards.last.locator("h3 a").evaluate("a=>a.href")
            assert "event=-"+str(ids["future"]) in detail
            root.locator("[data-cc-sort]").click()
            expect(cards).to_have_count(12)
            expect(cards.first).to_contain_text(tag+"Future")
            root.locator("[data-cc-sort]").click()
            expect(cards.first).to_contain_text(tag+"Today")
            for key in ["training", "club"]:
                box = root.locator(f'[data-cc-group][value="{ids[key]}"]')
                box.locator("xpath=ancestor::details[1]/summary").click()
                box.check()
            expect(pages.locator("strong")).to_contain_text("260")
            pages.locator('[data-cc-page="2"]').first.click()
            expect(root.locator("[data-cc-group]:checked")).to_have_count(2)
            root.locator("[data-cc-reset]").click()
            expect(search).to_have_value("")
            expect(root.locator("[data-cc-group]:checked")).to_have_count(0)
            expect(pages.locator('[aria-current="page"]')).to_have_text("1")
            root.locator(".mm-tabs a").last.click()
            search.fill(tag)
            expect(pages.locator("strong")).to_contain_text("18")
            pages.locator("a").last.click()
            expect(cards).to_have_count(6)
            page.goto(detail)
            expect(cards).to_have_count(1)
            expect(cards.first).to_contain_text(tag+"Future")
            single_feed = cards.first.get_by_text("ICS", exact=True).evaluate("a=>a.href")
            uid = f'UID:-{ids["future"]}-t{ids["future"]}-event@'
            for width in (375, 768, 1366, 1920):
                page.set_viewport_size({"width":width, "height":900})
                expect(cards.first.locator("summary")).to_be_visible()
                assert root.evaluate("el=>el.scrollWidth <= el.clientWidth + 2")
            page.set_viewport_size({"width":1280, "height":900})
            for action in ("unpublish", "optout", "publish"):
                fixture(action)
                page.reload()
                visible = int(action == "publish")
                expect(cards).to_have_count(visible)
                data = page.request.get(single_feed).text()
                assert data.count("BEGIN:VEVENT") == data.count(uid) == visible
                assert (tag+"Future" in data) == bool(visible)
            for key, count in [("junior", 6), ("other", 26), ("custom", 17), ("one", 1), ("two", 1)]:
                page.goto(menu(key))
                search.fill(tag)
                expect(cards.filter(has_text=tag)).to_have_count(count)
                assert tag+"Private" not in page.content() and tag+"Adult" not in page.content()
                if key in ("one", "two"):
                    expect(cards).to_contain_text([tag+key])
                if key == "other":
                    expect(pages).to_have_count(0)
            page.goto(menu("junior"))
            search.fill(tag)
            expect(pages.locator("strong")).to_contain_text("27")
            pages.locator("a").last.click()
            expect(cards).to_have_count(3)
            expect(feed).to_have_value(re.compile(tag))
            assert page.request.get(feed.input_value()).text().count("BEGIN:VEVENT") == 27
            cards.first.locator("summary").click()
            cards.first.locator("h3 a").click()
            expect(cards.first).to_contain_text(tag+"Junior")
            root.locator(".mm-tabs a").nth(1).click()
            root.locator("[data-cc-year]").fill("2094")
            root.locator("[data-cc-month]").select_option("12")
            root.locator("[data-cc-jump]").click()
            expect(root.locator('[data-cc-day="2094-12-01"]')).to_have_count(1)
            root.locator("[data-cc-forward]").click()
            expect(root.locator("[data-cc-year]")).to_have_value("2095")
            expect(root.locator(".mm-cc-month article").filter(has_text=tag)).to_have_count(27)
            root.locator('[data-cc-day="2095-01-01"] [data-cc-select]').click()
            expect(root.locator("[data-cc-day-list] article:visible").filter(has_text=tag)).to_have_count(17)
            root.locator("[data-cc-forward]").click()
            expect(root.locator("[data-cc-month]")).to_have_value("02")
            assert tag+"Adult" not in page.content()
            print("PASS calendar context, day, month, archive, subscriptions, pagination and filters, SEF", sef)
        for action in ["change", "disable", "delete"]:
            fixture(action)
            general()
        assert not errors, errors
        browser.close()
        print("PASS changed, disabled and deleted youth menu")
finally:
    config.write_bytes(original)
    config.chmod(permissions)
