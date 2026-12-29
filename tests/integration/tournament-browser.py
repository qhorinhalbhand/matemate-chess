"""Disposable Joomla only. Run after filters-browser.py with the same base URL."""
import json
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
tournaments = admin + "?option=com_matemate&view=tournaments"
marker = "Event-" + uuid.uuid4().hex[:8]

def verify_labels(current):
    labels=current.locator(".matemate-admin, .matemate-public").first
    expect(labels).to_be_visible()
    exposed=labels.evaluate("""el=>[el.innerText,...Array.from(el.querySelectorAll('option,[placeholder],[aria-label],[title]'),
        e=>[e.tagName==='OPTION'?e.textContent:'',e.placeholder,e.title,e.getAttribute('aria-label')].join(' '))].join(' ')""")
    keys=re.findall(r'COM_MATEMATE_[A-Z0-9_]+',exposed)
    assert not keys, (current.url, sorted(set(keys)))
    assert not re.search(r'\b(?:JPUBLISH|JNEW|JDELETE|JUNPUBLISH|JSAVE|JCANCEL)\b|�|Ã[\x80-\xbf]',exposed), current.url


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


    page.goto(tournaments)
    expect(page.locator("form[data-event-new]")).to_have_count(0)
    page.locator('a[href*="kind=tandem"]').first.click()
    expect(page.locator("form[data-event-new]")).to_be_visible()
    expect(page.locator("select[name=status]")).to_have_count(0)
    verify_labels(page)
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
        expect(form.locator('[data-event-section]')).to_have_count(11)
        if discipline!="tandem":
            field("discipline").select_option(discipline)
        if discipline=="960":
            expect(field("publish960")).to_have_value("pairs")
            expect(form.locator('[name=unique960][type=checkbox]')).to_be_checked()
            expect(field("exclude518")).not_to_be_checked()
            field("publish960").select_option("manual")
            field("mode960").select_option("manual")
            expect(form.locator('[data-square="a1"]')).to_have_attribute("data-piece","R")
            expect(form.locator('[data-square="e8"]')).to_have_attribute("data-piece","k")
            field("confirm960").check()
            form.locator('[data-step="1"]').click()
            expect(field("position960")).to_have_value('519')
            expect(field("confirm960")).not_to_be_checked()
            form.locator('[data-step="-1"]').click()
            expect(field("position960")).to_have_value("518")
            field("position960").fill("0")
            expect(form.locator('[data-square="a1"]')).to_have_attribute("data-piece","B")
            field("confirm960").check()
            field("published").check()
            # This browser fixture leaves rounds open and must not reserve existing test players' ratings.
            form.locator('input[name=rating_mode][value=unrated]').check()
        field("format").select_option(mode)
        field("title").fill(title+" "+marker)
        field("event_date").fill("2092-06-05")
        field("event_time").fill("23:45")
        field("time_control").fill(time)
        if rounds:
            field("rounds").fill(rounds)
        else:
            expect(field("rounds")).to_be_disabled()
        if discipline=="opening":
            # Other fixtures deliberately seed many names with one identical position.
            plan=form.locator('[data-plan]')
            expect(plan.locator('[data-unique]')).to_be_checked()
            plan.locator('[data-source]').select_option('catalog')
            plan.locator('[data-ranges]').fill('B20-B24, D06')
            expect(plan.locator('[data-list] button').first).to_be_visible(timeout=30000)
            assert plan.locator('[data-filter]').evaluate('el=>el.checkValidity()'),plan.inner_text()[:250]
        if discipline=="blitz":
            field("age_group").fill("18")
        if discipline=="rapid":
            expect(field("show_calendar")).to_have_value("1")
            field("show_calendar").select_option("0")
            field("published").check()
            expect(field("show_calendar")).to_have_value("0")
            field("published").uncheck()
            calendar=form.locator('details:has([name="calendar_color"])').last
            calendar.locator("summary").focus()
            page.keyboard.press("Enter")
            calendar.locator('[data-preset="#2563eb"]').click()
            expect(field("calendar_color")).to_have_value("#2563eb")
            calendar.locator('[name="calendar_categories[]"]').first.check()
            form.locator("[data-custom-order]").check()
            form.locator('[data-key=sb] [data-order-move=up]').focus()
            page.keyboard.press("Enter")
            assert form.locator("[data-order] fieldset > div").nth(1).get_attribute("data-key")=="sb"
            for width in (375,768,1366,1920):
                page.set_viewport_size({"width":width,"height":768})
                for theme in ("light","dark"):
                    page.emulate_media(color_scheme=theme)
                    page.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
                    assert calendar.evaluate("""el=>{
                        const box=el.getBoundingClientRect();
                        return box.width>0 && box.left>=-1 && box.right<=innerWidth+1 &&
                            [...el.querySelectorAll('input, button, label')].every(node=>{
                                const r=node.getBoundingClientRect();
                                return r.width>0 && r.left>=box.left-2 && r.right<=box.right+2;
                            });
                    }"""), (width,theme)
                    assert form.evaluate("el=>el.scrollWidth<=el.clientWidth+2"), width
                    if os.environ.get("MM_QA_SCREENSHOTS"):
                        form.screenshot(path=os.environ["MM_QA_SCREENSHOTS"]+f"/event-{width}-{theme}.png")
        expect(form.locator("[data-review]")).to_contain_text("2092-06-06 00:15")
        expect(form.locator("[data-review]")).to_contain_text(time)
        verify_labels(page)
        form.locator('button.btn-primary').last.click()
        page.wait_for_url(re.compile(r"view=tournaments&id=\d+"))
        edit=page.locator("form:has([value=change_event_details])")
        expect(edit.locator("[name=time_control]")).to_have_value(time)
        expect(edit.locator("[name=event_time]")).to_have_value("23:45")
        if discipline=="rapid":
            expect(edit.locator("[name=show_calendar]")).to_have_value("0")
            expect(edit.locator("[name=calendar_color]")).to_have_value("#2563eb")
            expect(edit.locator('[name="calendar_categories[]"]').first).to_be_checked()
        if discipline=="blitz":
            expect(edit.locator("[name=age_group]")).to_have_value("18")
        verify_labels(page)
        if discipline=="960":
            tid=re.search(r"[?&]id=(\d+)",page.url).group(1)
            public=base+"/index.php?option=com_matemate&view=tournament&id="+tid
            picker=page.locator('[data-picker="participants"]')
            for i in range(4):
                picker.locator('input[name="player_ids[]"]:visible').nth(i).check()
            picker.locator('[data-action=add]').click()
            draw=page.locator('form:has([value="generate_round"])').first
            expect(draw).to_be_visible()
            for box in draw.locator('[name=confirm_schedule]').all():
                box.check()
            draw.locator("button.btn-primary").click()
            expect(page.locator(".matemate-round"),page.locator("#system-message-container").inner_text()).to_have_count(3)
            guest.goto(public)
            verify_labels(guest)
            expect(guest.locator('.matemate-round')).to_have_count(3)
            for secret in ('BBQNNRKR','bbqnnrkr','opening_plan','data-position=','Chess960 #0'):
                assert secret not in guest.content(),secret
            expect(page.locator('.mm-current960 > figure')).to_be_visible()
            expect(page.locator('[data-manual960] [name=position960]')).to_have_value('')
            assert 'JPUBLISH' not in page.content()
            release=page.locator('form:has([name=op960][value=publish])')
            release.evaluate("el=>{for(let p=el;p;p=p.parentElement) if(p.tagName==='DETAILS') p.open=true}")
            release.locator('[name=confirm960]').check()
            stale=release.evaluate('form=>Object.fromEntries(new FormData(form))')
            release.locator('[name=op960]').click()
            expect(page.locator(".matemate-round .mm960 figcaption")).to_have_count(3)
            page.request.post(page.url,form=dict(stale,op960="set",position960="518"),max_redirects=0)
            page.reload()
            expect(page.locator(".matemate-round .mm960 figcaption").first).to_contain_text("#0")
            guest.reload()
            expect(guest.locator(".matemate-round .mm960 figcaption")).to_have_count(3)
            expect(guest.locator('[data-square="a8"]').first).to_have_attribute("data-piece","b")
            verify_labels(guest)
            director=browser.new_page(viewport={"width":1366,"height":768})
            director.on("pageerror",lambda error: errors.append(str(error)))
            site=base+"/index.php"
            director.goto(site+"?option=com_users&view=login")
            fields=director.locator('form:has(input[name="username"])').first.locator('input[type=hidden]').evaluate_all(
                "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
            fields.update(username=os.environ["MM_QA_USER"],password=os.environ["MM_QA_PASSWORD"],
                          task="user.login",option="com_users")
            director.request.post(site+"?option=com_users&task=user.login",form=fields,max_redirects=0)
            manage=site+"?option=com_matemate&view=manage&id="+tid
            director.goto(manage)
            verify_labels(director)
            button=director.locator('.mm-tools .mm-controls > a').first
            expect(button).to_be_visible()
            for width in (375,768,1366,1920):
                director.set_viewport_size(dict(width=width,height=900))
                for theme in ('light','dark'):
                    director.evaluate('t=>document.documentElement.dataset.bsTheme=t',theme)
                    for action in (button.focus,button.hover):
                        action()
                        contrast=button.evaluate('''a=>{
                            function lum(c){
                                const rgb=c.match(/[0-9.]+/g).map(Number);
                                if(rgb.length>3 && rgb[3]!==1)throw Error(c);
                                const [r,g,b]=rgb.map(x=>x/255).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4);
                                return .2126*r+.7152*g+.0722*b;
                            }
                            const s=getComputedStyle(a),x=lum(s.color),y=lum(s.backgroundColor);
                            return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)
                        }''')
                        assert contrast>=4.5,(width,theme,contrast)
                    assert director.locator('.mm-tools').evaluate('el=>el.scrollWidth<=el.clientWidth+2')
            director.set_viewport_size(dict(width=1366,height=768))
            expect(director.locator(".matemate-round .mm960 figcaption")).to_have_count(3)
            director.locator(".mm-event-times > summary").click()
            times=director.locator(".mm-event-times form")
            expect(times.locator('[name="event_time"]')).to_have_value("23:45")
            times.locator('[name="time_control"]').fill("10+3")
            with director.expect_navigation():
                times.locator('button.btn-primary').last.click()
            expect(times.locator('[name="time_control"]')).to_have_value("10+3")
            expect(director.locator(".matemate-round .mm960 figcaption").first).to_contain_text("#0")
            director.goto(manage+"&presentation=1")
            expect(director.locator('.mm-screen [data-square="a8"]').first).to_have_attribute("data-piece","b",timeout=12000)
            if os.environ.get("MM_QA_SCREENSHOTS"):
                director.screenshot(path=os.environ["MM_QA_SCREENSHOTS"]+"/screen960.png")
                guest.locator('.matemate-round .mm960').first.screenshot(path=os.environ["MM_QA_SCREENSHOTS"]+"/round960.png")
            director.close()
            export=page.locator('form:has(input[value=event_document])')
            request=export.evaluate("f=>Object.fromEntries(new FormData(f))")
            for key in ("K02","K03","K04","K05","K08","K11","K12","K14"):
                response=page.request.post(page.url,form=dict(request,document=key),max_redirects=0)
                assert response.status==200 and "no-store" in response.headers["cache-control"],key
                paper=browser.new_page()
                paper.set_content(response.text())
                expect(paper.locator("h1")).to_contain_text(marker)
                if key in ("K12","K14"):
                    expect(paper.locator("table.board")).to_have_count(3)
                    expect(paper.locator("table.board svg")).to_have_count(96)
                assert paper.pdf(format="A4", print_background=True).startswith(b"%PDF-")
                paper.close()
            print("PASS private Chess960, release, stale update, management and projector")
        print("PASS",title)
    page.goto(admin+"?option=com_matemate&view=templates")
    page.locator('a[href*="edit=new"]').first.click()
    editor=page.locator("form.mm-editor")
    editor.locator("[name=title]").fill(marker)
    editor.locator("[name=event_time]").fill("09:00")
    editor.locator("[name=discipline]").select_option("rapid")
    editor.locator("button.btn-primary").click()
    expect(page.locator("tbody tr").filter(has_text=marker)).to_have_count(1)
    page.goto(tournaments+'&kind=tandem')
    template=page.locator("details").filter(has=page.locator("summary").filter(has_text=marker)).last
    template.evaluate("el=>{for(let p=el;p;p=p.parentElement) if(p.tagName==='DETAILS') p.open=true}")
    editor=template.locator("form[data-mm-pattern]")
    editor.locator("[name=pattern]").fill(marker+" {Jahr}")
    editor.locator("[name=event_date]").fill("2092-06-05")
    editor.locator("details.mm-calendar > summary").click()
    editor.locator("[data-cal=mode]").select_option("individual")
    for date, rounds in [("2092-06-05","2"),("2092-06-19","3")]:
        editor.locator("[data-cal=add]").click()
        editor.locator("[data-cal=date]").last.fill(date)
        editor.locator("[data-cal=rounds]").last.fill(rounds)
    editor.locator("button.btn-primary:not([type=button])").click()
    page.wait_for_url(re.compile(r"view=tournaments&id=\d+"))
    stored=page.locator("form:has([value=change_event_details]) [name=round_days]").input_value()
    assert [(d["date"],len(d["times"])) for d in json.loads(stored)["days"]]==[("2092-06-05",2),("2092-06-19",3)]
    print("PASS multiday tournament from template")
    assert not errors,errors
    browser.close()
