"""Two synthetic fixture submissions must carry consecutive revisions."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
from shutil import which

js = Path(__file__).resolve().parents[1] / "com_matemate/media/js"
script = "".join((js / name).read_text(encoding="utf-8") for name in ("actions.js","squads.js"))
writes = []
def respond(route):
    req = route.request
    if req.method == "GET":
        forms = "".join(f'<form id="avail{i}" data-op="availability" method="post"><input type="hidden" name="stamp" value="s0"><input type="hidden" name="fixture" value="{i}"><button>Save</button></form>' for i in [1,2])
        route.fulfill(content_type="text/html", body=f'<section data-squads>{forms}</section><script>{script}</script>')
    else:
        writes.append(req.post_data_buffer)
        route.fulfill(json={"stamp":"s"+str(len(writes))})

with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=which("chromium") or which("chromium-browser"))
    page = browser.new_page()
    page.route("http://squads.test/**", respond)
    page.goto("http://squads.test/")
    page.locator("button").evaluate_all("bs=>bs.forEach(b=>b.click())")
    expect(page.locator("form [role=status]")).to_have_count(2,timeout=1000)
    expect(page.locator("#avail2 [name=stamp]")).to_have_value("s2",timeout=1000)
    assert len(writes)==2 and b"s0" in writes[0] and b"s1" in writes[1]
    browser.close()
    print("PASS: ordered availability writes")
