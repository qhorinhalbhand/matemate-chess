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
tournaments = admin + "?option=com_matemate&view=tournaments"
site = base + "/index.php" + view
marker = "Event-" + uuid.uuid4().hex[:8]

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


    for discipline, mode, title, time, rounds in [
        ("rapid","single_swiss","PSV Triathlon Rapid","10+3","5"),
        ("tandem","monster_dyp","Monster-DYP","5+0","7"),
        ("blitz","single_swiss","Jugendblitz","3+2","5"),
        ("opening","single_swiss_double","Eröffnung","45+30","3"),
        ("960","single_rr","Chess960","10+5",None),
    ]:
        page.goto(tournaments+"&kind="+("tandem" if discipline=="tandem" else "single"))
        form=page.locator("form[data-event-new]")
        field=lambda key:form.locator('[name="'+key+'"]')
        expect(form.locator('[data-event-section]')).to_have_count(8)
        if discipline!="tandem":
            field("discipline").select_option(discipline)
        field("format").select_option(mode)
        field("title").fill(title+" "+marker)
        field("event_date").fill("2092-06-05")
        field("event_time").fill("23:45")
        field("time_control").fill(time)
        if rounds:
            field("rounds").fill(rounds)
        else:
            expect(field("rounds")).to_be_disabled()
        if discipline=="blitz":
            field("age_group").fill("18")
        if discipline=="rapid":
            form.locator("[data-custom-order]").check()
            form.locator('[data-key=sb] [data-order-move=up]').focus()
            page.keyboard.press("Enter")
            assert form.locator("[data-order] fieldset > div").nth(1).get_attribute("data-key")=="sb"
            for width in (375,768,1366,1920):
                page.set_viewport_size({"width":width,"height":768})
                for theme in ("light","dark"):
                    page.emulate_media(color_scheme=theme)
                    page.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
                    assert form.evaluate("el=>el.scrollWidth<=el.clientWidth+2"), width
                    if os.environ.get("MM_QA_SCREENSHOTS"):
                        form.screenshot(path=os.environ["MM_QA_SCREENSHOTS"]+f"/event-{width}-{theme}.png")
        expect(form.locator("[data-review]")).to_contain_text("2092-06-06 00:15")
        expect(form.locator("[data-review]")).to_contain_text(time)
        form.locator('button.btn-primary').last.click()
        page.wait_for_url(re.compile(r"view=tournaments&id=\d+"))
        edit=page.locator("form:has([value=change_event_details])")
        expect(edit.locator("[name=time_control]")).to_have_value(time)
        expect(edit.locator("[name=event_time]")).to_have_value("23:45")
        if discipline=="blitz":
            expect(edit.locator("[name=age_group]")).to_have_value("18")
        print("PASS",title)
    assert not errors,errors
    browser.close()
