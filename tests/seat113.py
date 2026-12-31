from pathlib import Path
from playwright.sync_api import sync_playwright,expect
source=(Path(__file__).resolve().parents[1]/'com_matemate/media/js/time-control.js').read_text(encoding="utf-8")
with sync_playwright() as pw:
    browser=pw.chromium.launch()
    page=browser.new_page()
    page.set_content('''<form data-seat-preview><input name="boards" value="3"><input name="custom">
        <input name="pattern" value="blocks"><input type="checkbox" name="reverse">
        <input name="seats" value="mirror"><output></output></form>''')
    page.add_script_tag(content=source)
    expect(page.locator("output span")).to_have_count(3,timeout=500)
    expect(page.locator("output span").first).to_contain_text("3")
    page.check("[name=reverse]")
    expect(page.locator("output span").first).to_contain_text("A ♔")
    page.fill("[name=seats]","white")
    expect(page.locator("output span").first).to_contain_text("B ♔")
    browser.close()
    print("PASS seat order independent of board colour")
