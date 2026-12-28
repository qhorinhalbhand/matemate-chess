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

    page.goto(admin + "?option=com_matemate&view=data")
    tabs = page.locator("[data-mm-tab]")
    expect(tabs).to_have_count(5)
    for tab in tabs.all():
        tab.click()
        expect(tab).to_have_attribute("aria-selected","true")
        expect(page.locator('[data-mm-pane="'+tab.get_attribute("data-mm-tab")+'"]')).to_be_visible()
    for width in (375,768,1440):
        # Atum may still be animating the previous navigation in Chromium.
        page.evaluate("async () => {await document.fonts.ready; await new Promise(requestAnimationFrame); await document.activeViewTransition?.finished}")
        page.set_viewport_size({"width":width,"height":920})
        for theme in ("light","dark"):
            page.emulate_media(color_scheme=theme)
            page.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
            ratios=tabs.evaluate_all("""els=>els.map(el=>{
              const lum=c=>c.match(/[0-9]+/g).slice(0,3).reduce((s,n,i)=>{
                let x=n/255; return s+[.2126,.7152,.0722][i]*(x<=.04045?x/12.92:((x+.055)/1.055)**2.4)
              },.05)
              const css=getComputedStyle(el), a=lum(css.color), b=lum(css.backgroundColor)
              return Math.max(a/b,b/a)
            })""")
            print(width,theme,min(ratios))
            assert min(ratios)>=4.5
            if os.environ.get("MM_QA_SCREENSHOTS"):
                page.screenshot(path=os.environ["MM_QA_SCREENSHOTS"]+f"/data-{width}-{theme}.png")
    for section in ("presets","templates"):
        page.goto(admin + "?option=com_matemate&view="+section)
        page.locator('a[href*="edit=new"]').first.click()
        form=page.locator("form.mm-editor")
        form.locator("[name=title]").fill(marker+section)
        if section=="presets":
            form.locator("[name=standard]").check()
            first=form.locator("li select").first.get_attribute("name")
            form.locator("[data-mm-move=down]").first.click()
            assert form.locator("li select").first.get_attribute("name")!=first
        form.locator("button.btn-primary").click()
        row=page.locator("tbody tr").filter(has_text=marker+section)
        expect(row).to_have_count(1)
        if section=="presets":
            expect(row).to_contain_text("★")
        row.locator('a[href*="edit=copy"]').click()
        form.locator("[name=title]").fill(marker+"copy")
        form.locator("button.btn-primary").click()
        duplicate=page.locator("tbody tr").filter(has_text=marker+"copy")
        duplicate.locator('a[href*="edit=delete"]').click()
        form.locator("[name=confirm_name]").fill(marker+"copy")
        form.locator("button.btn-danger").click()
        expect(duplicate).to_have_count(0)
    page.goto(admin + "?option=com_matemate&view=tournaments&kind=tandem")
    target=page.locator("details").filter(has=page.locator("summary").filter(has_text=marker+"templates")).last
    target.evaluate("el=>{for(let p=el;p;p=p.parentElement) if(p.tagName==='DETAILS') p.open=true}")
    editor=target.locator("form[data-mm-pattern]")
    editor.locator("[name=pattern]").fill(marker+" {Jahr}")
    editor.locator("[name=event_date]").fill("2092-01-02")
    editor.locator("button.btn-primary:not([type=button])").click()
    expect(page.locator("main")).to_contain_text(marker+" 2092")
    assert not errors, errors
    print("PASS data tabs, contrast, keyboard-accessible ranking order and template copies")
    browser.close()
