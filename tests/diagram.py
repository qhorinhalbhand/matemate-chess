"""Real browser + PHP chess engine. The intercepted transport does not test Joomla ACL."""
import json
from pathlib import Path
import subprocess
from playwright.sync_api import sync_playwright, expect

root = Path(__file__).resolve().parents[1]
php = r"""define('_JEXEC',1);
require 'com_matemate/admin/src/Shared/OpeningPosition.php';
echo json_encode(\MateMate\Component\MateMate\Administrator\Shared\OpeningPosition::parse($argv[1]));"""
fen = 'r1bqkbnr/pppp1ppp/2n5/4p3/2B1P3/5N2/PPPP1PPP/RNBQK2R b KQkq - 3 3'
with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page(viewport={"width": 360, "height": 780})
    page.set_content("""<base href="http://localhost/">
        <form data-opening-editor data-pieces="K,Q,R,B,N,P" data-black="Black" data-last="Last">
        <textarea name="opening_moves"></textarea><select name="notation"><option>auto</option></select>
        <p role="status"></p><div data-diagram></div><p data-fen></p>
        <button type="button" data-flip>Flip</button><button data-book-save>Save</button></form>""")
    def preview(route):
        moves = page.locator('textarea').input_value()
        result = subprocess.check_output(['php','-r',php,'--',moves],cwd=root)
        route.fulfill(json=json.loads(result))
    page.route('**/index.php?**', preview)
    page.add_style_tag(path=root/'com_matemate/media/css/diagram.css')
    page.add_script_tag(path=root/'com_matemate/media/js/diagram.js')
    for moves in ['1.e4 e5 2.Sf3 Sc6 3.Lc4','1. e4 e5 2. Nf3 Nc6 3. Bc4']:
        page.locator('textarea').fill(moves+' e9')
        expect(page.get_by_role('status')).to_contain_text('6 (e9). Last')
        expect(page.locator('[data-fen]')).to_have_text(fen)
        expect(page.locator('[data-book-save]')).to_be_disabled()
        page.locator('textarea').fill(moves)
        expect(page.locator('[data-book-save]')).to_be_enabled()
        expect(page.locator('[data-fen]')).to_have_text(fen)
        for square, piece in [('c4','B'), ('f3','N'), ('c6','n')]:
            expect(page.locator(f'[data-square="{square}"]')).to_have_attribute('data-piece',piece)
    page.locator('[data-flip]').click()
    expect(page.locator('[data-square]').first).to_have_attribute('data-square','h1')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    browser.close()
    print("PASS Italian position, invalid ply, correction, orientation at 360px")
