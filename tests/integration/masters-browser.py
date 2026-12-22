"""Only against a clean loopback Joomla installation with synthetic credentials."""
import os
from pathlib import Path
import subprocess
import sys
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright, expect

base, site = sys.argv[1:]
if urlparse(base).hostname != "127.0.0.1":
    raise ValueError("Only the disposable loopback installation")
admin = base + "/administrator/index.php"
root = admin + "?option=com_matemate&view="
shots = Path(site + ".masters")
shots.mkdir(exist_ok=True)
italian = 'r1bqkbnr/pppp1ppp/2n5/4p3/2B1P3/5N2/PPPP1PPP/RNBQK2R b KQkq - 3 3'
de = '1.e4 e5 2.Sf3 Sc6 3.Lc4'
en = '1. e4 e5 2. Nf3 Nc6 3. Bc4'

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page(viewport={"width": 1500, "height": 960})
    expect.set_options(timeout=12000)
    errors = []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.goto(admin)
    login = page.locator("form:has(#mod-login-username)").first
    fields = login.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields.update(username=os.environ['MM_QA_USER'], passwd=os.environ['MM_QA_PASSWORD'])
    page.request.post(admin, form=fields, max_redirects=0)
    page.goto(root+"openings")
    book = page.locator('[data-openings]')
    search = book.locator('[data-mm-search]')
    visible = book.locator('tbody tr:visible')
    editor = book.locator('[data-opening-editor]')
    moves = editor.locator('[name=opening_moves]')
    save = editor.locator('[data-book-save]')
    fen = editor.locator('[data-fen]')
    expect(book.locator('tbody tr')).to_have_count(0)
    book.locator('a[href*="mode=new"]').press('Enter')
    editor.locator('[name=opening_name]').fill('Italienische Partie')
    editor.locator('[name=eco]').fill('C50')
    page.evaluate('window.mmPreview = true')
    for sequence, fragment in [
        ('e4 a6 e5 d5 exd6 e.p.', 'p2P4'),
        ('f3 e5 g4 Dh4#', '6Pq'),
        ('a4 h5 a5 h4 a6 h3 axb7 hxg2 bxa8=D', 'Qnbqkbnr'),
        ('e4 e5 Nf3 Nc6 Bc4 Bc5 O-O', 'RNBQ1RK1 b kq'),
        (en, italian),
    ]:
        moves.fill(sequence)
        expect(fen).to_contain_text(fragment)
        expect(save).to_be_enabled()
    moves.fill(de+' e9')
    expect(editor.get_by_role('status')).to_contain_text('6 (e9)')
    expect(save).to_be_disabled()
    expect(fen).to_have_text(italian)
    moves.fill(de)
    expect(save).to_be_enabled()
    expect(fen).to_have_text(italian)
    assert page.evaluate('window.mmPreview')
    for square, piece in [('c4','B'), ('f3','N'), ('c6','n')]:
        expect(editor.locator('[data-square="'+square+'"]')).to_have_attribute('data-piece',piece)
    editor.locator('[data-flip]').click()
    expect(editor.locator('[data-square]').first).to_have_attribute('data-square','h1')
    page.screenshot(path=shots/'italian.png')
    save.click()
    expect(visible).to_have_count(1)
    page.reload()
    visible.locator('a[href*="mode=preview"]').click()
    expect(fen).to_have_text(italian)
    expect(moves).to_have_value(de)
    editor.locator('a').click()
    visible.locator('a[href*="mode=copy"]').click()
    expect(moves).to_have_value(de)
    editor.locator('[name=opening_name]').fill('Copy112')
    save.click()
    expect(visible).to_have_count(2)
    duplicate = visible.filter(has_text='Copy112')
    duplicate.locator('.btn-danger').click()
    expect(book.locator('h3')).to_contain_text('Copy112')
    book.locator('form a').click()
    expect(visible).to_have_count(2)
    duplicate.locator('.btn-danger').click()
    book.locator('button.btn-danger').click()
    expect(visible).to_have_count(1)
    for count in (35, 100):
        subprocess.run(["php", str(Path(__file__).with_name("joomla-masters.php")), site,
                        "--synthetic-local-test", str(count)], check=True)
        page.goto(root+"openings")
        expect(book.locator('tbody tr')).to_have_count(count)
        expect(visible).to_have_count(10)
        page.evaluate('window.mmList = true')
        first = visible.first.inner_text()
        book.locator('[data-mm-pages] button').last.click()
        assert first != visible.first.inner_text()
        for size in (25,50,100):
            book.locator('[data-mm-size]').select_option(str(size))
            expect(visible).to_have_count(min(count,size))
        book.locator('[data-mm-sort="1"]').click()
        first = visible.first.inner_text()
        book.locator('[data-mm-sort="1"]').click()
        assert first != visible.first.inner_text()
        for term, matches in [('Ubung', count-2), ('C50',1), ('Sf3',1), ('ZZZZ',0), ('Legacy112',1)]:
            search.fill(term)
            expect(visible).to_have_count(matches)
        assert page.evaluate('window.mmList')
        visible.locator('a[href*="mode=edit"]').click()
        expect(moves).to_have_value('Alte freie Vorgabe 1993')
        expect(editor.get_by_role('status')).to_contain_text('1 (Alte)')
        expect(save).to_be_enabled()
        save.click()
        expect(book.locator('tbody tr')).to_have_count(count)
    for width in (360,768,1500):
        # Atum may still be animating the previous navigation in Chromium.
        page.evaluate("async () => {await document.fonts.ready; await new Promise(requestAnimationFrame); await document.activeViewTransition?.finished}")
        page.set_viewport_size({"width":width,"height":920})
        for theme in ('light','dark'):
            page.emulate_media(color_scheme=theme)
            page.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
            assert all(key not in book.inner_text() for key in ('COM_MATEMATE_','JDELETE','JNEW'))
            book.evaluate("e=>e.scrollIntoView({block:'start',behavior:'instant'})")
            page.screenshot(path=shots/f'openings-{width}-{theme}.png')
    page.goto(root+'venues')
    venues = page.locator('[data-venues]')
    venues.locator('a[href*="mode=new"]').click()
    venues.locator('[name="venue[name]"]').fill('Venue112')
    venues.locator('[name="venue[city]"]').fill('Köln')
    venues.locator('form button.btn-primary').click()
    hall = venues.locator('tbody tr').filter(has_text='Venue112')
    expect(hall.locator('button.btn-danger')).to_be_disabled()
    for active in (0,1,0):
        hall.locator(f'button[name=active][value="{active}"]').click()
    hall.locator('a.btn-danger').click()
    expect(venues.locator('h3')).to_contain_text('Venue112')
    venues.locator('button.btn-danger').click()
    expect(venues.locator('[data-mm-search]')).to_be_visible()
    expect(hall).to_have_count(0)
    assert not errors, errors
    print("PASS Joomla opening editor, 35/100 list, legacy, diagram and venue status",shots)
    browser.close()
