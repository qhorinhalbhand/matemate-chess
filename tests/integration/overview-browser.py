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
    page.goto(admin)
    login = page.locator("form:has(#mod-login-username)")
    fields = login.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ["MM_QA_USER"], passwd=os.environ["MM_QA_PASSWORD"])
    page.request.post(admin, form=fields)
    page.goto(admin + "?option=com_tandem&view=tournaments&kind=single")
    assert page.locator('[name=event_time]').first.input_value() == "00:00"
    filters = page.locator("form:has(select[name=status])")
    assert filters.locator("[name=status]").input_value() == "current"
    filters.locator("[name=status]").select_option("all")
    filters.locator("[name=type]").select_option("rapid")
    filters.locator("button").click()
    assert page.locator("select[name=type]").input_value() == "rapid"
    for width in (1920, 1366):
        page.set_viewport_size({"width":width, "height":768})
        grid = page.locator(".tandem-tournament-overview")
        boxes = grid.locator(":scope > div").evaluate_all(
            "els=>els.map(e=>({x:e.offsetLeft,w:e.offsetWidth}))")
        assert boxes[0]["w"] < boxes[1]["w"] and boxes[1]["x"] > boxes[0]["x"], boxes
        table = grid.locator(".table-responsive").first
        assert table.evaluate("e=>e.scrollWidth<=e.clientWidth+1"), width
    page.goto(admin + "?option=com_tandem&view=dashboard")
    roadmap = page.locator(".tandem-release")
    if not roadmap.evaluate("element=>element.open"):
        roadmap.locator("summary").click()
    roadmap.locator("li").first.wait_for(state="visible")
    assert "1.0.0-beta19" in roadmap.inner_text() and "RC1" in roadmap.inner_text(), roadmap.inner_text()
    assert "Beta 16" not in roadmap.inner_text()
    page.goto(admin + "?option=com_tandem&view=series")
    assert page.locator("select[name=status]").input_value() == "current"
    page.goto(args.base + "/index.php?option=com_tandem&view=archive")
    tabs = page.locator(".tandem-public nav")
    assert tabs.locator('a[href*="archive"]').count() >= 2
    browser.close()
    print("PASS: Joomla dashboard, creation time, list filters, columns at two desktop widths and public navigation")
