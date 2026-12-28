# Separate Joomla sessions and confirmed permissions migration on ephemeral CI.
import json
import os
from pathlib import Path
import subprocess
import sys
from playwright.sync_api import expect, sync_playwright

if os.environ.get("GITHUB_ACTIONS") != "true" or len(sys.argv) != 2:
    raise SystemExit("Only run on the synthetic GitHub Actions installation")
root = Path(sys.argv[1]).resolve(strict=True)
base = "http://127.0.0.1:18080"
admin = base + "/administrator/index.php"
site = base + "/index.php"
view = "?option=com_matemate&view="
settings = admin + view + "rights&section="
roles = settings + "rights&pane="
manage = site + view + "manage&id="
password = os.environ["MM_QA_PASSWORD"]
fixture = ["php", str(Path(__file__).with_suffix(".php")), str(root), "--synthetic-local-test"]


def fields(form):
    return form.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")


def login(browser, username, backend):
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    url = admin if backend else site + "?option=com_users&view=login"
    page.goto(url)
    selector = "form:has(#mod-login-username)" if backend else 'form:has(input[name="username"])'
    data = fields(page.locator(selector).first)
    data["username"] = username
    data["passwd" if backend else "password"] = password
    if not backend:
        data.update(task="user.login", option="com_users")
        url = site + "?option=com_users&task=user.login"
    page.request.post(url, form=data, max_redirects=0)
    return page


for role in (2, 3, 4, 5, 7, 9, 10, 13, 14, 16):
    username = "r117user" + str(role)
    subprocess.run(["php", str(root / "cli/joomla.php"), "user:add", "--no-interaction",
                    "--username=" + username, "--name=" + username, "--password=" + password,
                    "--email=" + username + "@example.org", "--usergroup=Jugendwart"], check=True)

pid, previous = json.loads(subprocess.check_output(fixture + ["assign"], text=True))
try:
    subprocess.run(fixture + ["check"], check=True)
    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        directory = admin + view + "players&members=1"
        for role in (16, 5, 9, 10, 14, 7):
            page = login(browser, "r117user" + str(role), True)
            response = page.goto(directory)
            if role in (7, 14):
                assert response.status == 403, (role, response.status)
            else:
                expect(page.locator(".mm-members").first).to_be_visible()
            if role == 16:
                assert page.goto(admin + view + "players").status == 200
                assert page.goto(admin + view + "tournaments").status == 403
            if role==16:
                from register117 import exercise
                page.goto(directory)
                exercise(page,directory)
            page.close()
        browser.close()
        print("PASS RC7 browser treasurer, restricted readers and direct route checks")
finally:
    subprocess.run(fixture + ["restore"], check=True, input=previous, text=True)
