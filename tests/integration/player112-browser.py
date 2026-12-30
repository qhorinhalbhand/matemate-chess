"""Disposable loopback Joomla. Replaces the synthetic DSB feed."""
import os
import re
import sys
import uuid
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

base, flag = sys.argv[1:]
if flag != "--synthetic-local-test" or not re.fullmatch(r"http://127\.0\.0\.1:\d+", base):
    raise ValueError("Disposable local test required")
admin = base + "/administrator/index.php"
players = admin + "?option=com_matemate&view=players"
marker = "Probe" + uuid.uuid4().hex[:6]
names = ["Solo", "Club", "Partner"]
seed = int(uuid.uuid4().hex[:7], 16) + 100000
csv = 'ID,ZPS,Mitgliedsnummer,Status,"Name,Vorname",DWZ,Vorname,Nachname\r\n'
for i, first in enumerate(names):
    csv += f'{seed+i},{"A1000" if i else "B1000"},00{i+1},A,"{marker}, {first}",1500,{first},{marker}\r\n'


def visit(suffix=""):
    response = page.goto(players + suffix)
    assert response.ok, (response.status, page.locator("body").inner_text()[:500])
    expect(editor).to_have_count(1)


def submit(button):
    with page.expect_navigation():
        button.click()
    expect(editor).to_have_count(1)


def catalog(action):
    button = page.locator(f'button[value="catalog_{action}"]')
    form = button.locator("xpath=ancestor::form")
    form.locator('[name="catalog_confirm"]').check()
    submit(button)


def player_id(first):
    row = page.locator(".matemate-player-list tr[data-player]").filter(has_text=first + " " + marker)
    expect(row).to_have_count(1)
    return int(row.get_attribute("data-player"))


def geometry(language):
    group = editor.locator(".matemate-player-visibility")
    expect(group).to_be_visible()
    ini = Path(__file__).resolve().parents[2] / "com_matemate/admin/language" / language / "com_matemate.ini"
    labels = re.findall(r'^COM_MATEMATE_PICK_SHOW_(?:DIRECTORY|RANKING)="(.+)"$', ini.read_text("utf-8"), re.M)
    assert len(labels) == 2
    # CI Joomla ships with English only. Exercise the other translation in the same live template.
    if language == "en-GB":
        assert group.locator("label").evaluate_all("els=>els.map(e=>e.firstChild.data)") == labels
    else:
        group.locator("label").evaluate_all("(els,text)=>els.forEach((e,i)=>e.firstChild.data=text[i])", labels)
    for theme in ("light", "dark"):
        page.emulate_media(color_scheme=theme)
        for width in (1920, 1366, 768, 375):
            page.set_viewport_size({"width": width, "height": 900})
            page.evaluate("document.fonts.ready")
            bounds = group.evaluate("""g => {
                const form = g.closest('form');
                const rect = e => e.getBoundingClientRect().toJSON();
                return [rect(g), rect(form.elements.public_visibility),
                    ...[...g.querySelectorAll('label,select')].map(rect), rect(form.elements.active)];
            }""")
            box, public, label1, a, label2, b, active = bounds
            assert box["top"] - public["bottom"] >= 10 and active["top"] - box["bottom"] >= 10, bounds
            assert box["right"] <= width and abs(a["width"] - b["width"]) < 1, bounds
            assert group.evaluate("g => [g,...g.children].every(e=>e.scrollWidth<=e.clientWidth+1)")
            if width > 800:
                assert 16 <= b["left"] - a["right"] <= 24 and abs(a["top"] - b["top"]) < 1, bounds
                assert label2["left"] - label1["right"] >= 16, bounds
            else:
                assert label2["top"] - a["bottom"] >= 10 and abs(a["width"] - box["width"]) < 1, bounds
    page.set_viewport_size({"width": 1600, "height": 900})


with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page()
    guest = browser.new_page()
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(admin)
    fields = page.locator("form:has(#mod-login-username) input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ["MM_QA_USER"], passwd=os.environ["MM_QA_PASSWORD"])
    page.request.post(admin, form=fields, max_redirects=0)
    editor = page.locator(".matemate-player-editor form")
    visit()
    for first in ("Manual", "Duplicate"):
        page.locator(".matemate-player-editor > summary").click()
        editor.locator('[name="first_name"]').fill(first)
        editor.locator('[name="last_name"]').fill(marker)
        submit(editor.locator("button.btn-primary"))
        visit()
    keep, remove = player_id("Manual"), player_id("Duplicate")
    for suffix in ("", "&duplicate=0", "&duplicate=2147483647", f"&duplicate={remove}"):
        visit(f"&id={keep}" + suffix)
        expect(editor.locator('[name="first_name"]')).to_have_value("Manual")
        expect(page.locator('input[type=number][name=duplicate]')).to_have_count(1)
        expect(page.locator('button[value=catalog_merge]')).to_have_count(int(suffix == f"&duplicate={remove}"))
    catalog("merge")
    visit()
    expect(page.locator(f'tr[data-player="{remove}"]')).to_have_count(0)
    page.locator("details:has(input[name=catalog_file]) > summary").last.click()
    page.locator("input[name=catalog_file]").set_input_files(
        {"name": "spieler.csv", "mimeType": "text/csv", "buffer": csv.encode()})
    catalog("upload")
    visit("&catalog_q=" + marker)
    solo = page.locator('form:has(button[value=catalog_create])').filter(
        has=page.locator(f'input[value="NU{seed}"]'))
    solo.locator("input[name=catalog_confirm]").check()
    submit(solo.locator("button"))
    visit("&club_search=A1000")
    submit(page.locator("button[name=club_key]"))
    page.locator('[data-club-import] [data-select=all]').click()
    catalog("club")
    visit()
    for i, first in enumerate(["Manual", *names]):
        suffix = f"&id={player_id(first)}"
        visit(suffix)
        if not i:
            geometry("en-GB")
            geometry("de-DE")
        link = page.locator('form:has(button[value=catalog_unlink]) input[name=external_id]')
        nick = editor.locator('[name="nickname"]')
        directory = editor.locator('[name="show_directory"]')
        ranking = editor.locator('[name="show_ranking"]')
        for d, r in ([("0", "1"), ("1", "0"), ("1", "1")] if not i else [("1", "0")]):
            expect(link).to_have_count(int(i > 0))
            nick.fill(first + d + r)
            directory.select_option(d)
            ranking.select_option(r)
            submit(editor.locator("button.btn-primary"))
            visit(suffix)
            expect(nick).to_have_value(first + d + r)
            expect(directory).to_have_value(d)
            expect(ranking).to_have_value(r)
            expect(link).to_have_count(int(i > 0))
            if i:
                expect(link).to_have_value(f"NU{seed+i-1}")
            else:
                for view, visible in (("players", d), ("ranking", r)):
                    response = guest.goto(f"{base}/index.php?option=com_matemate&view={view}")
                    assert response.ok
                    rows = guest.locator("[data-mm-results]").inner_text()
                    assert (first + " " + marker in rows) == (visible == "1"), (view, d, r)
    assert not errors, errors
    browser.close()
print("PASS player editor, duplicate comparison/merge, DSB upload, individual and club import, visibility and layout")
