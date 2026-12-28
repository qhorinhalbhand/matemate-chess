"""Disposable Joomla only. Browser acceptance for a scoped director, projector and guest."""
import os
import re
import sys
import uuid
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright, expect

base = sys.argv[1].rstrip('/')
if urlparse(base).hostname != "127.0.0.1":
    raise ValueError("Only the disposable loopback installation")
site = base + "/index.php"
admin = base + "/administrator/index.php"
view = "?option=com_matemate&view="
marker = 'Test' + uuid.uuid4().hex[:6]
password = os.environ["MM_QA_PASSWORD"]
shots = os.getenv("MM_QA_SCREENSHOTS")


def capture(item, name):
    if shots:
        item.screenshot(path=Path(shots) / (name + ".png"))


def login(page, name, backend=False):
    page.goto(admin if backend else site + "?option=com_users&view=login")
    form = page.locator("form:has(input[name=username])").first
    fields = form.locator("input[type=hidden]").evaluate_all(
        "els=>Object.fromEntries(els.map(e=>[e.name,e.value]))")
    fields["username"] = name
    fields["passwd" if backend else "password"] = password
    if not backend:
        fields.update(task="user.login", option="com_users")
    page.request.post(admin if backend else site+"?option=com_users&task=user.login", form=fields, max_redirects=0)


def submit(page, form, **overrides):
    fields = form.evaluate("el=>Object.fromEntries(new FormData(el))")
    fields.update(overrides)
    response = page.request.post(form.evaluate("el=>el.action"), form=fields, max_redirects=0)
    assert response.status in (302, 303), (response.status, form.inner_text()[:100])
    page.reload()



# Compare every square, not merely the diagram label.
rank8 = 'rnbqkbnr'
expected = rank8+'ppp pppp'+' '*8+'   p    '+'  PP    '+' '*8+'PP  PPPP'+rank8.upper()


def compare(figure):
    board = figure.locator('[data-diagram]').first
    expect(board.locator('[data-square]')).to_have_count(64,timeout=20000)
    actual = board.locator('[data-square]').evaluate_all("els=>els.map(e=>e.dataset.piece || ' ').join('')")
    assert expected == actual,actual
    assert 'D06' in figure.inner_text() and re.search('Black to move|Schwarz am Zug',figure.inner_text(),re.I)


with sync_playwright() as pw:
    browser = pw.chromium.launch()
    backend, manager, control, guest = (browser.new_context().new_page() for i in range(4))
    wall = control.context.new_page()
    errors = []
    for page in [backend,manager,control,guest,wall]:
        page.set_default_timeout(60000)
        page.on("pageerror", lambda exc: errors.append(str(exc)))
    login(backend,os.environ['MM_QA_USER'],True)
    login(manager,'role7qa')
    login(control,'projectorqa')
    backend.goto(admin+view+'openings&mode=new')
    backend.locator('[data-eco-search]').fill('D06')
    results=backend.locator('[data-eco-results] button')
    expect(results.first).to_be_visible()
    capture(backend,'catalog')
    choice=results.filter(has_text=re.compile(r'd4 d5 2\.\s*c4\s*$')).first
    choice.click()
    expect(backend.locator('[data-opening-editor] [data-diagram] svg')).to_have_count(32)
    capture(backend.locator('[data-opening-editor]'),'catalog-preview')
    with backend.expect_navigation():
        backend.locator('[data-book-save]').click()
    backend.goto(admin+view+'tournaments&kind=single')
    form=backend.locator('form[data-event-new]')
    form.locator('[name=discipline]').select_option('opening')
    plan=form.locator('[data-plan]')
    plan.locator('[data-source]').select_option('selected')
    plan.locator('[data-filter]').fill('D06')
    expect(plan.locator('[data-list] input').first).to_be_visible()
    plan.locator('[data-list] input').first.check()
    assert 'COM_MATEMATE_' not in plan.inner_text()
    for width in (375,768,1366,1920):
        backend.set_viewport_size(dict(width=width,height=900))
        for theme in ('light','dark'):
            backend.emulate_media(color_scheme=theme)
            backend.evaluate("theme=>document.documentElement.dataset.bsTheme=theme",theme)
            backend.evaluate("async()=>{await document.fonts.ready; await Promise.all(document.getAnimations().filter(a=>a instanceof CSSTransition).map(a=>a.finished.catch(()=>{})))}")
            rounds=form.locator('[name=rounds]')
            assert rounds.is_visible() and rounds.bounding_box()['y'] < plan.bounding_box()['y']
            clipped=plan.evaluate('''root=>{
                const ctx=document.createElement('canvas').getContext('2d');
                return [...root.querySelectorAll('.mm-plan-settings select')].flatMap(el=>{
                    const style=getComputedStyle(el);
                    ctx.font=style.fontSize+' '+style.fontFamily;
                    const available=el.clientWidth-parseFloat(style.paddingLeft)-parseFloat(style.paddingRight);
                    return [...el.options].map(o=>o.text).filter(t=>ctx.measureText(t).width>available+1);
                })
            }''')
            assert not clipped,(width,theme,clipped)
            dims=plan.evaluate('''root=>{
                const grid=root.querySelector('.mm-plan-settings'), first=grid.querySelector('select');
                return [grid.clientWidth,first.clientWidth,root.clientWidth,root.scrollWidth]
            }''')
            assert dims[0] >= dims[2]*.74 and dims[1]>=min(150,dims[0]-24) and dims[3]<=dims[2]+2,(width,dims)
            plan.evaluate("el=>window.scrollBy(0,el.getBoundingClientRect().top-135)")
            capture(plan,f'pool-{width}-{theme}')
    backend.set_viewport_size(dict(width=1366,height=900))
    capture(plan,'pool')
    tid=sys.argv[2]
    manage=site+view+'manage&id='+tid
    backend.goto(admin+view+'tournaments&id='+tid)
    manager.goto(manage)
    control.goto(manage)
    wall.goto(control.locator('.mm-controls a').first.evaluate('a=>a.href'))
    public=site+view+'tournament&id='+tid
    guest.goto(public)
    live=wall.locator('.mm-screen').evaluate("el=>new URL(el.dataset.url,location.href).href")
    draft = guest.content() + str(wall.request.get(live).json())
    assert all(value not in draft for value in ('2PP4','2. c4','Damengambit'))
    submit(backend,backend.locator('form:has(button[name=op][value=publish])').first,op='publish')
    manager.reload()
    guest.reload()
    for page,name in [(manager,'director'),(guest,'public')]:
        figure=page.locator('figure.mm-opening').first
        compare(figure)
        capture(figure,'d06-'+name)
    for w,h in [(1280,720),(1920,1080),(3840,2160)]:
        wall.set_viewport_size(dict(width=w,height=h))
        expect(wall.locator('figure figcaption')).to_contain_text('D06',timeout=20000)
        compare(wall.locator('figure').first)
        expect(wall.locator('table').first).to_be_visible()
        capture(wall,'d06-pairs-'+str(w))
    wall.goto(re.sub(r'&mode=[^&]+','',wall.url)+'&mode=position')
    compare(wall.locator('figure').first)
    capture(wall,'d06-position')
    submit(backend,backend.locator('form:has(button[name=op][value=start])').first,op='start')
    for game in backend.locator('form:has([value=single_result])').evaluate_all('els=>els.map(el=>Object.fromEntries(new FormData(el)))'):
        assert backend.request.post(backend.url,form=dict(game,result='white'),max_redirects=0).status in (302,303)
    backend.reload()
    submit(backend,backend.locator('form:has([value=finalize_tournament])').first)
    expect(backend.locator('form:has([value=finalize_tournament])')).to_have_count(0)
    request=backend.locator('form:has(input[value=event_document])').first.evaluate('f=>Object.fromEntries(new FormData(f))')
    response=backend.request.post(backend.url,form=dict(request,document='K04'),max_redirects=0)
    assert response.status==200
    paper=browser.new_page()
    paper.set_content(response.text())
    cells=paper.locator('table.board td')
    expect(cells).to_have_count(64)
    assert cells.evaluate_all("els=>els.map(e=>e.dataset.printPiece||' ').join('')")==expected
    assert len(paper.pdf(format='A4'))>5000
    capture(paper,'d06-paper')
    assert not errors,errors
    print('PASS 64 squares D06 in four views')
    browser.close()
