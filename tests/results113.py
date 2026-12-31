"""Exercise independent result submissions with a synthetic HTTP server."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
from shutil import which
import re

script = (Path(__file__).resolve().parents[1] / "com_matemate/media/js/actions.js").read_text(encoding="utf-8")
writes, loads = [], []

def serve(route):
    req = route.request
    if req.is_navigation_request():
        loads.append(req.url)
    if req.method == "POST":
        game = re.search(rb'name="game_id"\r\n\r\n(\d+)', req.post_data_buffer)
        assert game and b"white" in req.post_data_buffer and b"token" in req.post_data_buffer
        writes.append(int(game[1]))
        route.fulfill(json={"id": 42})
        return
    if not req.is_navigation_request():
        assert "mm_results=1" in req.url
    cards = ""
    for i in range(9):
        cards += f"""<article class="matemate-single-game" data-game="{i}" data-open="{int(i not in writes)}"><div>Board {i}</div>
            <p>{"1:0" if i in writes else "Pending"}</p><form method="post">
            <input name="matemate_task" type="hidden" value="single_result">
            <input name="token" type="hidden" value="1"><input name="return_id" type="hidden" value="42">
            <input name="game_id" type="hidden" value="{i}"><button name="result" value="white">Win</button>
            </form></article>"""
    route.fulfill(content_type="text/html", body=f'<div id="mm-event-detail"><div id="mm-results"><details class="matemate-round" open><summary>Round</summary>{cards}</details></div></div><script>{script}</script>')

with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=which("chromium") or which("chromium-browser"))
    page = browser.new_page()
    page.route("http://results.test/**", serve)
    page.goto("http://results.test/")
    search = page.get_by_role("searchbox")
    expect(search).to_have_count(1,timeout=500)
    search.fill("Board 2")
    expect(page.locator("article:visible")).to_have_count(1)
    search.fill("Board")
    page.locator("button").evaluate_all("bs => bs.forEach(b => {b.click(); b.click()})")
    expect(page.locator("article p", has_text="1:0")).to_have_count(9,timeout=2000)
    expect(search).to_have_value("Board")
    assert sorted(writes)==list(range(9)) and len(loads)==1
    expect(page.locator("form span")).to_have_count(0)
    page.evaluate("document.activeElement.blur()")
    writes.remove(3)
    page.evaluate("window.dispatchEvent(new Event('focus'))")
    expect(page.locator("article[data-open='1']")).to_have_count(1,timeout=1400)
    expect(search).to_have_value("Board")
    browser.close()
    print("PASS: nine concurrent saves without navigation")
