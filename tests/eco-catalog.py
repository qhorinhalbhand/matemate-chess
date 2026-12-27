"""Exercise the actual library form and local catalog with no web server."""
import os
from pathlib import Path
from shutil import which
import subprocess
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
command = [os.getenv("PHP", "php"), "tests/fixtures/eco-form.php"]
html = subprocess.check_output(command, cwd=root).decode()
assert "data-eco-search" in html
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=which("chromium") or which("chromium-browser"))
    page = browser.new_page(viewport={"width": 375, "height": 720})
    def respond(route):
        if route.request.method == 'GET':
            return route.fulfill(content_type="text/html; charset=utf-8", body=html)
        data = route.request.post_data_buffer
        fields = {}
        for field in ("moves", "notation"):
            marker = f'name="{field}"\r\n\r\n'.encode()
            fields[field] = data.split(marker, 1)[1].split(b"\r\n", 1)[0].decode()
        body = subprocess.check_output(command + [fields["moves"], fields["notation"]], cwd=root)
        route.fulfill(content_type="application/json", body=body)
    page.route("**/*", respond)
    page.goto("https://matemate.invalid/")
    page.add_script_tag(path=root / "com_matemate/media/js/diagram.js")
    page.add_script_tag(path=root / "com_matemate/media/js/catalog.js")
    search = page.locator("[data-eco-search]")
    results = page.locator("[data-eco-results] button")
    search.fill("d06")
    assert results.count() > 1 and "Queen's Gambit" in results.first.inner_text()
    assert "1. d4 d5 2. c4" in results.first.inner_text()
    assert page.locator("[name=eco]").input_value() == ""
    search.fill("d0")
    assert results.count() and all(label.startswith("D0") for label in results.all_inner_texts())
    search.fill("salvio counter")
    assert "Salvio Countergambit" in results.first.inner_text()
    for query, code in [("Spanische Partie","C60"), ("Italienische Partie","C50"), ("Sizilianische","B20"),
                        ("caro-kann","B10"), ("Französisch","C00"), ("DAMENGAMBIT","D06")]:
        search.fill(query)
        assert results.first.inner_text().startswith(code), query
    results.first.click()
    assert page.locator("[name=eco]").input_value() == "D06"
    assert page.locator("[name=opening_name]").input_value() == "Queen's Gambit"
    assert page.locator("[name=opening_moves]").input_value() == "1. d4 d5 2. c4"
    assert page.locator("[name=notation]").input_value() == "en"
    assert page.locator("[name=opening_name]").is_editable()
    page.locator('[data-square="c4"][data-piece="P"]').wait_for()
    assert page.locator('[data-fen]').inner_text().endswith(" b KQkq c3 0 2")
    assert page.locator('[data-book-save]').is_enabled()
    page.locator("[name=opening_moves]").fill("1. d4 d5 2. c5")
    page.locator('[role=status]').filter(has_text="c5").wait_for()
    assert page.locator('[data-book-save]').is_disabled()
    browser.close()
print("PASS catalog search, explicit selection and editable preview")
