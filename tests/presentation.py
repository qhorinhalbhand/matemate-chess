"""Playwright display regression. No external server or tournament data."""
from pathlib import Path
from playwright.sync_api import sync_playwright
media = Path(__file__).resolve().parents[1] / 'com_matemate/media'
style = (media/'css/presentation.css').read_text()
script = (media/'js/presentation.js').read_text()
rows = [[i, 'Name One (1) + Name Two (2)', 'Name Three (3) + Name Four (4)', '…'] for i in range(1,151)]
pairs = dict(title='Paarungen', head=['Nr.', 'Team 1', 'Team 2', 'Erg.'], rows=rows)
ranking = dict(title='Rangliste', head=['#', 'Name', 'Pkt.'], rows=[[1, 'Name', 3]])
state = dict(revision='a', title='Event', meta='1/7', scene='pairs', panels=[pairs])
html = f"""<style>{style}</style><section class="mm-screen" data-screen-key="test" data-url="/poll"
data-stale="stale" data-denied="denied"><header><strong></strong><span></span></header>
<div class="mm-columns"></div><footer><button>Full</button><span role="alert"></span><output></output></footer>
</section><script>{script}</script>"""

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page(viewport=dict(width=1920,height=1080))
    page.route('https://test.invalid/', lambda route: route.fulfill(content_type='text/html', body=html))
    status = 200
    page.route('https://test.invalid/poll*', lambda route: route.fulfill(status=status,json=state))
    page.goto('https://test.invalid/')
    page.wait_for_selector('tbody tr')
    assert page.locator('table').count()==2
    assert page.locator('output').inner_text().startswith('1 / ')
    page.locator('footer button').click()
    page.wait_for_function("document.fullscreenElement === document.querySelector('.mm-screen')")
    page.locator('footer button').click()
    page.wait_for_function("!document.fullscreenElement")
    page.evaluate("() => dispatchEvent(new StorageEvent('storage', {key:'test'}))")
    page.wait_for_function("document.querySelector('output').textContent.startsWith('2 / ')", timeout=13000)
    state.update(scene='combined',revision='b',panels=[pairs,ranking])
    rows[0][3]='1:0'
    page.wait_for_selector('text=Rangliste',timeout=5000)
    assert page.locator('tbody tr').first.inner_text().endswith('1:0')
    for width,height in [(1920,1080),(1366,768),(768,600),(375,700)]:
        page.set_viewport_size(dict(width=width,height=height))
        page.wait_for_function(f"document.querySelectorAll('table').length=={2 if width>=1500 else 1}")
        page.wait_for_timeout(100)
        assert page.evaluate("""() => [...document.querySelectorAll('table')].every(t =>
            t.getBoundingClientRect().bottom<=document.querySelector('footer').getBoundingClientRect().top
            && t.getBoundingClientRect().right<=innerWidth)"""), width
    status=503
    page.wait_for_selector('text=stale',timeout=6000)
    status=200
    page.wait_for_selector('text=stale',state='hidden',timeout=6000)
    status=403
    page.wait_for_selector('text=denied',timeout=6000)
    assert not page.locator('table').count()
    browser.close()
    print('PASS: large display, paging, combined results, reconnect and access loss')
