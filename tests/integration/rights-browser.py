"""Separate Joomla sessions on an ephemeral CI installation."""
import os
import sys
from playwright.sync_api import sync_playwright

assert os.environ.get("GITHUB_ACTIONS") == "true"
assigned, other = map(int,sys.argv[1:])
site = "http://127.0.0.1:18080/index.php"
manage = site + "?option=com_matemate&view=manage&id="

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    pages = []
    for user in ["helper110a", "helper110b"]:
        page = browser.new_page()
        page.goto(site+"?option=com_users&view=login")
        fields = page.locator('form:has(input[name="username"])').first.locator("input[type=hidden]").evaluate_all(
            "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
        fields.update(username=user,password=os.environ["MM_QA_PASSWORD"],task="user.login",option="com_users")
        page.request.post(site+"?option=com_users&task=user.login",form=fields,max_redirects=0)
        page.goto(manage+str(other))
        assert not page.locator('[name=game_id]').count() and "Secret110" not in page.content()
        page.goto(manage+str(assigned))
        assert "Secret110" not in page.content() and not page.locator("[data-picker]").count()
        form = page.locator('form:has([name=game_id])')
        assert form.count()==1, (page.title(),page.locator("main").inner_text()[:250])
        pages.append((page,form.locator("input[type=hidden]").evaluate_all(
            "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")))
    for (page, fields), result in zip(pages, ["white","black"]):
        page.request.post(manage+str(assigned),form=dict(fields,result=result),max_redirects=0)
    browser.close()
    print("PASS separate helper sessions, private fields, foreign objects and stale submissions")
