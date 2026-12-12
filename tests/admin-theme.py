"""Optional browser regression: python3 tests/admin-theme.py (Playwright + Chromium).
Tests component CSS against a simulated light/dark admin palette, not a live Joomla installation.
"""
from pathlib import Path
from shutil import which
from playwright.sync_api import sync_playwright
css=(Path(__file__).resolve().parents[1] / 'com_matemate/media/css/site.css').read_text()
with sync_playwright() as p:
  browser=p.chromium.launch(executable_path=which('chromium') or which('chromium-browser'),headless=True,args=['--no-sandbox'])
  page=browser.new_page(viewport={'width':1366,'height':768})
  for dark in (True,False):
    bg='#11161e' if dark else '#ffffff'; fg='#e1e6eb' if dark else '#20252b'
    page.set_content(f'<style>body{{background:{bg};color:{fg};--bs-body-bg:{bg};--bs-body-color:{fg};--bs-border-color:#777}}{css}</style><main class="matemate-admin"><article class="matemate-card matemate-single-game"><div>Brett 1 · Weiß: A – Schwarz: B</div><p>1:0</p></article><div class="matemate-bye">Freilos</div><table class="matemate-table"><thead><tr><th>Platz</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table><details open class="matemate-player-editor"><summary>Spieler bearbeiten</summary><div class="matemate-player-fields">'+''.join('<div>Feld</div>' for _ in range(8))+'</div></details></main>')
    for sel in ('.matemate-single-game','.matemate-bye','.matemate-table','.matemate-table th'):
      result=page.locator(sel).evaluate('e=>({bg:getComputedStyle(e).backgroundColor,fg:getComputedStyle(e).color})')
      expected=page.locator('body').evaluate('e=>getComputedStyle(e).color')
      # explicit foreground matches inherited theme; backgrounds can be transparent or theme's own colors
      assert result['fg']==expected, (dark,sel,result,expected)
      assert result['bg'] in ('rgba(0, 0, 0, 0)', page.locator('body').evaluate('e=>getComputedStyle(e).backgroundColor')), (dark,sel,result)
    assert len(page.locator('.matemate-player-fields').evaluate('e=>getComputedStyle(e).gridTemplateColumns').split())>=3
    print('PASS: component contrast and compact grid,', 'dark' if dark else 'light')
  browser.close()
