"""Playwright display regression. No external server or tournament data."""
from pathlib import Path
from playwright.sync_api import sync_playwright
media = Path(__file__).resolve().parents[1] / 'com_matemate/media'
style = (media/'css/diagram.css').read_text(encoding="utf-8") + (media/'css/presentation.css').read_text(encoding="utf-8")
script = (media/'js/diagram.js').read_text(encoding="utf-8") + (media/'js/presentation.js').read_text(encoding="utf-8")
rows = [[i, 'Name One (1) + Name Two (2)', 'Name Three (3) + Name Four (4)', '…'] for i in range(1,151)]
pairs = dict(title='Paarungen', head=['Nr.', 'Team 1', 'Team 2', 'Erg.'], rows=rows)
ranking = dict(title='Rangliste', head=['#', 'Name', 'Pkt.'], rows=[[1, 'Name', 3]])
state = dict(revision='a', title='Event', meta='1/7', scene='pairs', panels=[pairs])
layout = '''<select name="layout"><option>auto</option><option>manual</option><option>fit</option></select>
<select name="density"><option>normal</option><option>compact</option><option>spacious</option></select>
<input name="scale" type="range" min="70" max="150" step="5" value="100"><span data-scale></span>
<button data-default="scale">Reset scale</button><button data-default="all">Reset layout</button>'''
html = f"""<style>{style}</style><section class="mm-screen" data-screen-key="test" data-url="/poll"
data-stale="stale" data-denied="denied"><header><img hidden data-brand src="/brand.png"><img hidden data-logo><strong></strong><span></span></header>
<div class="mm-columns"></div><footer><button>Full</button><span role="alert"></span><output></output><details><summary>Layout</summary><div class="mm-layout">{layout}</div></details></footer>
</section><script>{script}</script>"""

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_context(viewport=dict(width=1920,height=1080)).new_page()
    page.route('https://test.invalid/', lambda route: route.fulfill(content_type='text/html', body=html))
    status = 200
    page.route('https://test.invalid/poll*', lambda route: route.fulfill(status=status,json=state))
    icon=(media/'images/branding/matemate-chess-icon-64.png').read_bytes()
    page.route('https://test.invalid/*.png',lambda r: r.fulfill(body=icon,content_type='image/png'))
    state.update(logo='/club.png')
    page.goto('https://test.invalid/')
    page.wait_for_selector('tbody tr')
    page.wait_for_selector('[data-brand]:visible',timeout=2000)
    page.wait_for_selector('[data-logo]:visible',timeout=2000)
    tree=page.context.new_page()
    tree.route('https://test.invalid/',lambda r:r.fulfill(content_type='text/html',body=html))
    panel=dict(title='First',nextTitle='Next',branches=[dict(current=[['A','B','1:0'],['C','D','0:1']],next=['A','D','']) for _ in range(8)])
    tree.route('https://test.invalid/poll*',lambda r:r.fulfill(json=dict(state,panels=[panel])))
    tree.route('https://test.invalid/*.png',lambda r:r.fulfill(body=icon,content_type='image/png'))
    tree.goto('https://test.invalid/')
    tree.wait_for_selector('.mm-compact-tree',timeout=2000)
    assert tree.locator('.mm-compact-tree article').count()%3==0 and tree.locator('output').inner_text()!='1 / 1'
    tree.close()
    controls=page.context.new_page()
    options=''.join(f'<option value="{i}">{i}</option>' for i in range(5))
    fields=''.join(f'<select name="{k}" data-color>{options}</select>' for k in ['ink','back','stripe','accent','heading'])
    controls.route('https://test.invalid/settings',lambda r: r.fulfill(content_type='text/html',body=f"""
        <style>{style}</style><div class="mm-controls" data-screen-key="test">
        <select name="seconds"><option>10</option><option>0</option></select><select name="mode"><option>auto</option></select><select name="round"></select>
        <select name="theme"><option>dark</option><option>light</option></select>
        <input type="checkbox" name="brand" checked><input type="checkbox" name="logo" checked>
        {layout}{fields}<button data-reset>Reset</button><div class="mm-preview"></div></div><script>{script}</script>"""))
    controls.goto('https://test.invalid/settings')
    for logo in ['brand','logo']:
        controls.locator(f'[name={logo}]').uncheck()
        page.wait_for_selector(f'[data-{logo}]',state='hidden',timeout=2000)
        controls.locator(f'[name={logo}]').check()
        page.wait_for_selector(f'[data-{logo}]:visible',timeout=2000)
    def luminance(color):
        components=[int(color[i:i+2],16)/255 for i in [1,3,5]]
        return sum(weight*(c/12.92 if c<=0.04045 else ((c+0.055)/1.055)**2.4)
                   for c,weight in zip(components,[0.2126,0.7152,0.0722]))
    for theme in ['dark','light']:
        palette={}
        controls.select_option('[name=theme]',theme)
        for key in ['ink','back','stripe','accent','heading']:
            values=set()
            for i in range(5):
                controls.select_option(f'[name={key}]',str(i))
                color=controls.locator('.mm-preview').evaluate("(el,k)=>getComputedStyle(el).getPropertyValue('--'+k)",key)
                page.wait_for_function("([k,v])=>getComputedStyle(document.querySelector('.mm-screen')).getPropertyValue('--'+k)===v",arg=[key,color],timeout=2000)
                values.add(color)
            assert len(values)==5
            palette[key]=list(map(luminance,values))
        for fg in palette['ink']+palette['accent']+palette['heading']:
            for bg in palette['back']+palette['stripe']:
                assert (max(fg,bg)+0.05)/(min(fg,bg)+0.05)>=4.5
    controls.reload()
    assert controls.input_value('[name=accent]')=='4'
    controls.click('[data-reset]')
    assert controls.input_value('[name=accent]')=='0' and controls.input_value('[name=theme]')=='dark'
    assert page.locator('table').count()==2
    assert page.locator('output').inner_text().startswith('1 / ')
    page.locator('footer > button').click()
    page.wait_for_function("document.fullscreenElement === document.querySelector('.mm-screen')")
    page.locator('footer > button').click()
    page.wait_for_function("!document.fullscreenElement")
    page.evaluate("() => dispatchEvent(new StorageEvent('storage', {key:'test'}))")
    page.wait_for_function("document.querySelector('output').textContent.startsWith('2 / ')", timeout=13000)
    controls.select_option('[name=seconds]','0')
    state.update(scene='combined',revision='b',panels=[pairs,ranking])
    rows[0][3]='1:0'
    page.wait_for_selector('text=Rangliste',timeout=5000)
    assert page.locator('tbody tr').first.inner_text().endswith('1:0')
    for width,height in [(3840,2160),(1920,1080),(1366,768),(768,600),(375,700)]:
        page.set_viewport_size(dict(width=width,height=height))
        page.wait_for_function(f"document.querySelectorAll('table').length=={2 if width>=1500 else 1}")
        page.wait_for_timeout(100)
        assert page.evaluate("""() => [...document.querySelectorAll('table')].every(t =>
            t.getBoundingClientRect().bottom<=document.querySelector('footer').getBoundingClientRect().top
            && t.getBoundingClientRect().right<=innerWidth)"""), width
    awards=dict(title='Ceremony',awards=True,head=['Prize','Winner','#','Pts'],rows=[['Youth','Sam',2,5]]*40)
    page.set_viewport_size(dict(width=1920,height=1080))
    state.update(scene='final',revision='c',panels=[awards,ranking])
    page.wait_for_selector('text=Ceremony',timeout=6000)
    assert page.locator('table').count()==1
    page.keyboard.press('ArrowLeft')
    assert page.locator('caption').first.inner_text()=='Rangliste'
    controls.evaluate("localStorage.setItem('test',JSON.stringify({mode:'final',seconds:'0'}))")
    page.wait_for_selector('text=Ceremony',timeout=3000)
    assert page.evaluate("""() => {
        const [a,b]=document.querySelectorAll('table');
        return a.getBoundingClientRect().bottom<=b.getBoundingClientRect().top &&
            b.getBoundingClientRect().bottom<=document.querySelector('footer').getBoundingClientRect().top;
    }""")
    roster=[[i,'Player Name',1800] for i in range(1,39)]
    state.update(scene='participants',revision='d',panels=[dict(title='Roster',head=['#','Name','DWZ'],rows=roster)])
    page.set_viewport_size(dict(width=1080,height=768))
    page.wait_for_selector('text=Roster',timeout=6000)
    assert page.locator('tbody tr').count()>=20
    with_dwz=page.locator('tbody tr').count()
    assert with_dwz < len(roster)
    first = page.locator('tbody tr td:first-child').all_text_contents()
    page.keyboard.press('ArrowRight')
    second = page.locator('tbody tr td:first-child').all_text_contents()
    assert [int(n) for n in first + second] == list(range(1,39))
    page.keyboard.press('ArrowLeft')
    state.update(revision='d2',panels=[dict(title='No rating',head=['#','Name'],rows=[r[:2] for r in roster])])
    page.wait_for_selector('text=No rating',timeout=6000)
    assert page.locator('tbody tr').count()==with_dwz, (with_dwz,page.locator('tbody tr').count(),page.locator('output').inner_text())
    controls.select_option('[name=layout]','manual')
    controls.select_option('[name=density]','spacious')
    controls.fill('[name=scale]','150')
    page.wait_for_function("document.querySelector('[name=scale]').value==='150'",timeout=2000)
    assert page.locator('tbody tr').count()<19
    page.reload()
    page.wait_for_selector('tbody tr')
    assert page.input_value('[name=density]')=='spacious'
    page.click('summary')
    page.click('[data-default=scale]')
    controls.wait_for_function("document.querySelector('[name=scale]').value==='100'",timeout=2000)
    page.select_option('[name=layout]','fit')
    assert page.locator('tbody tr').count()==38
    page.click('[data-default=all]')
    assert page.input_value('[name=density]')=='normal'
    page.keyboard.press('ArrowRight')
    before=page.locator('output').inner_text()
    state.update(revision='e',title='Updated')
    page.wait_for_selector('text=Updated',timeout=6000)
    assert page.locator('output').inner_text()==before and before.startswith('2 / ')
    state.update(scene='pairs960',revision='960',panels=[pairs],board=dict(number=869,
        position='qrbbkrnn/pppppppp/8/8/8/8/PPPPPPPP/QRBBKRNN'))
    page.wait_for_selector('figure svg',timeout=6500)
    for w,h in [(1280,720),(1920,1080),(3840,2160),(375,812)]:
        page.set_viewport_size(dict(width=w,height=h))
        page.wait_for_function("""() => {
            const rect=document.querySelector('[data-diagram]').getBoundingClientRect();
            return rect.width >= Math.min(innerHeight * .66,innerWidth * .85) &&
                rect.bottom <= document.querySelector('footer').getBoundingClientRect().top &&
                rect.right<=innerWidth && rect.left>=0 && Math.abs(rect.width-rect.height)<1;
        }""")
        assert page.locator('figure svg').count()==32
        if w>=1280:
            page.keyboard.press('ArrowRight')
            assert page.locator('figure').is_visible() and page.locator('table').is_visible()
            page.keyboard.press('ArrowLeft')
    state.update(scene='position',revision='960b',panels=[])
    page.wait_for_function("document.querySelector('output').textContent==='1 / 1'",timeout=6500)
    assert page.locator('figure').is_visible() and not page.locator('table').count()
    pools=[dict(title=f'Pool {n}',ranking=True,head=['#','Name','Points'],
                rows=[[1,'✓ Sam',3],[2,'Alex',2]]) for n in range(4)]
    state.update(scene='groups',revision='groups',panels=pools,board=None)
    for w,h in [(1920,1080),(1366,768),(768,1024),(375,812)]:
        page.set_viewport_size(dict(width=w,height=h))
        page.reload()
        page.wait_for_selector('caption')
        count=page.locator('caption').count()
        if w==1920:
            assert count==2
        seen=[]
        for i in range(4//count):
            seen+=page.locator('caption').all_text_contents()
            assert page.locator('table').evaluate_all('(tables)=>tables.every(t=>t.getBoundingClientRect().right<=innerWidth+1)')
            page.keyboard.press('ArrowRight')
        assert seen==[p['title'] for p in pools]
    status=503
    page.wait_for_selector('text=stale',timeout=6000)
    status=200
    page.wait_for_selector('text=stale',state='hidden',timeout=6000)
    status=403
    page.wait_for_selector('text=denied',timeout=6000)
    assert not page.locator('table').count()
    assert not page.locator('figure').count()
    assert not page.locator('header img:visible').count()
    browser.close()
    print('PASS: large display, paging, combined results, reconnect and access loss')
