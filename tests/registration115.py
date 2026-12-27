"""Keyboard, focus, safe text and double-click regression with mocked JSON."""
from pathlib import Path
from shutil import which
from playwright.sync_api import sync_playwright, expect

script = (Path(__file__).resolve().parents[1] / 'com_matemate/media/js/registration.js').read_text(encoding="utf-8")
html = """<!doctype html><meta charset="utf-8"><section id="mm-registration"
 data-labels='{"take":"Übernehmen","registered":"Angemeldet","done":"Gespeichert"}'>
 <form method="post"><input type="hidden" name="tournament_id" value="15">
 <input type="hidden" name="matemate_task" value="registration_search">
 <input type="search" name="query"><select name="source"><option value="all">Alle</option></select></form>
 <p role="status"></p><div hidden><table><thead><tr><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th></tr></thead><tbody></tbody></table></div></section><script>""" + script + "</script>"
writes = []


def server(route):
    req = route.request
    if req.method == 'GET':
        route.fulfill(content_type='text/html', body=html)
    elif b'registration_submit' in req.post_data_buffer:
        writes.append(req.post_data_buffer)
        route.fulfill(json={'ok': True})
    else:
        route.fulfill(json={'rows': [dict(name='López <i>', source='dsb', links='DSB NU17 · FIDE 778',
                        key='NU17', revision='rev', status='registered' if writes else 'take')]})


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=which('chromium') or which('chromium-browser'))
    page = browser.new_page()
    page.route("http://registration.test/**", server)
    page.goto("http://registration.test/")
    query = page.locator("input[name=query]")
    query.fill("López")
    button = page.locator("button")
    expect(button).to_have_count(1)
    expect(page.locator("tbody")).to_contain_text("López <i>")
    assert not page.locator("i").count()
    with page.expect_navigation():
        button.evaluate("b=>{b.click(); b.click();}")
    assert len(writes) == 1 and b'NU17' in writes[0]
    expect(query).to_be_focused()
    expect(page.get_by_role("status")).to_have_text("Gespeichert")
    query.fill("778")
    query.press("Enter")
    expect(page.locator("tbody")).to_contain_text("Angemeldet")
    expect(button).to_have_count(0)
    browser.close()
    print("PASS: registration search, safe text, double click, focus and registered state")
