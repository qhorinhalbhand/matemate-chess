"""Keyboard, focus, safe text and double-click regression with mocked JSON."""
from pathlib import Path
from shutil import which
from playwright.sync_api import sync_playwright, expect

script = (Path(__file__).resolve().parents[1] / 'com_matemate/media/js/registration.js').read_text(encoding="utf-8")
script = (Path(__file__).resolve().parents[1] / "com_matemate/media/js/actions.js").read_text() + script
html = """<!doctype html><meta charset="utf-8"><section id="mm-registration"
 data-labels='{"take":"Übernehmen","registered":"Angemeldet","done":"Gespeichert"}'>
 <form method="post"><input type="hidden" name="tournament_id" value="15">
 <input type="hidden" name="matemate_task" value="registration_search">
 <input type="search" name="query"><select name="source"><option value="all">Alle</option></select></form>
 <p role="status"></p><div hidden><table><thead><tr><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th><th>Heading</th></tr></thead><tbody></tbody></table></div><form method="post"><input type="hidden" name="matemate_task" value="onsite_player"><input type="hidden" name="return_id" value="15"><input name="first_name"><button id="guest">Guest</button></form></section><div id="mm-event-detail">COUNT</div><script>""" + script + "</script>"
writes = []
loads = []


def server(route):
    req = route.request
    if req.method == 'GET':
        if req.is_navigation_request(): loads.append(req.url)
        route.fulfill(content_type='text/html', body=html.replace('COUNT',str(len(writes))))
    elif b'onsite_player' in req.post_data_buffer:
        writes.append(req.post_data_buffer)
        route.fulfill(json={'id':15})
    elif b'registration_submit' in req.post_data_buffer:
        writes.append(req.post_data_buffer)
        route.fulfill(json={'ok': True})
    else:
        route.fulfill(json={'rows': [dict(name='López <i>', source='dsb', links='DSB NU17 · FIDE 778',
                        key='NU17', revision='rev', status='registered' if writes and b'778' in req.post_data_buffer else 'take')]})


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=which('chromium') or which('chromium-browser'))
    page = browser.new_page()
    page.route("http://registration.test/**", server)
    page.goto("http://registration.test/")
    query = page.locator("input[name=query]")
    query.fill("López")
    button = page.locator("tbody button")
    expect(button).to_have_count(1)
    expect(page.locator("tbody")).to_contain_text("López <i>")
    assert not page.locator("i").count()
    button.evaluate("b=>{b.click(); b.click();}")
    expect(page.get_by_role("status")).to_have_text("Gespeichert")
    assert len(loads)==1
    assert len(writes) == 1 and b'NU17' in writes[0]
    expect(query).to_be_focused()
    query.fill("778")
    query.press("Enter")
    expect(page.locator("tbody")).to_contain_text("Angemeldet")
    expect(button).to_have_count(0)
    for i in range(19):
        query.fill(f"Member{i}")
        query.press("Enter")
        expect(button).to_have_count(1)
        query.press("ArrowDown")
        expect(button).to_be_focused()
        button.press("Enter")
        expect(query).to_have_value("")
        expect(query).to_be_focused()
    assert len(loads)==1 and len(writes)==20
    expect(page.locator("#mm-event-detail")).to_have_text("20")
    page.locator('[name=first_name]').fill('Guest')
    page.locator('#guest').evaluate('''button=>{
        button.click();
        const field=button.form.elements.first_name;
        field.value='Next guest';
        field.dispatchEvent(new Event('input',{bubbles:true}));
    }''')
    expect(page.locator("#mm-event-detail")).to_have_text("21",timeout=2000)
    assert len(loads)==1
    expect(page.locator('[name=first_name]')).to_have_value('Next guest')
    browser.close()
    print("PASS: registration search, safe text, double click, focus and registered state")
