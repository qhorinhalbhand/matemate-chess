"""Run with Chromium installed via Playwright. Check actual component styles under constrained widths."""
from pathlib import Path
from playwright.sync_api import sync_playwright
base = Path(__file__).resolve().parents[1] / 'com_matemate/media/css'
styles = '\n'.join((base / name).read_text() for name in ['site.css','branding.css'])
with sync_playwright() as pw:
    browser = pw.chromium.launch(headless=True)
    page = browser.new_page(viewport={'width':1366,'height':768})
    page.set_content('''<style>body{font-family:Arial,sans-serif}h1{line-height:1.2}*{box-sizing:border-box}</style><style>''' + styles + '''</style>
      <main class="matemate-public"><header class="matemate-head"><h1>Schachturniere</h1>
      <nav><a>Aktuelle Turniere</a><a>Abgeschlossene Turniere</a><a>Aktuelle Turnierserien</a><a>Spielerverzeichnis</a><a>ELO-Rangliste</a></nav>
      </header></main>''')
    for root_size in [16,20]:
        for width in [940,760,550,320]:
            page.evaluate("opts => {document.documentElement.style.fontSize=opts[0]+'px'; document.querySelector('main').style.width=opts[1]+'px'}", [root_size,width])
            assert page.locator('h1').evaluate('e=>e.clientHeight<=Math.ceil(parseFloat(getComputedStyle(e).lineHeight))'), (root_size,width)
            assert page.locator('main').evaluate('e=>e.scrollWidth<=e.clientWidth+1'), (root_size,width)
    browser.close()
    print('PASS: public title at four widths and two text sizes')
