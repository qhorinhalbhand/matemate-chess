"""Two loopback PHP servers sharing a disposable Joomla installation and one unused event."""
import asyncio, os, sys, uuid
from urllib.parse import urlparse
from playwright.async_api import async_playwright

a,b,tid,consent=sys.argv[1:]
if consent!='--synthetic-local-test' or not tid.isdigit() or any(urlparse(x).hostname!='127.0.0.1' for x in (a,b)):
    raise ValueError('Synthetic loopback only')

async def main():
    async with async_playwright() as pw:
        browser=await pw.chromium.launch()
        async def open_session(origin):
            page=await browser.new_page(viewport={'width':768,'height':920})
            await page.route('**/*',lambda r:r.continue_() if r.request.url.startswith(origin+'/') else r.abort())
            url=origin+'/administrator/index.php'
            await page.goto(url)
            data=await page.locator('form:has(#mod-login-username) input[type=hidden]').evaluate_all('els=>Object.fromEntries(els.map(e=>[e.name,e.value]))')
            data.update(username=os.environ['MM_QA_USER'],passwd=os.environ['MM_QA_PASSWORD'])
            await page.request.post(url,form=data,max_redirects=0)
            await page.goto(url+'?option=com_matemate&view=tournaments&id='+tid)
            return page
        pages=await asyncio.gather(open_session(a),open_session(b))
        p=pages[0]
        print('overflow',await p.evaluate("""()=>[...document.querySelectorAll('body *')].filter(e=>e.getBoundingClientRect().right>innerWidth+2&&e.getBoundingClientRect().width>0).slice(0,7).map(e=>[e.tagName,e.className,e.clientWidth])"""),flush=True)
        async def submit(page,op,i=0):
            return await page.evaluate("""async ([op,i,name])=>{
                const desk=document.querySelector('[data-signup]:has([name=capacity])');
                const btn=desk.querySelectorAll('button[value="'+op+'"]')[i];
                const form=btn.form, data=new FormData(form,btn);
                if (op==='configure') {
                    for (const k of [...data.keys()]) if(k.startsWith('cfg[')) data.delete(k);
                    data.set('cfg[enabled]','1');
                    data.set('capacity','1');
                    if(i===0 && !desk.querySelector('[name=entry]')) data.set('cfg[auto]','1');
                }
                if (op==='add') {data.set('person',name);data.set('email',name+'@example.invalid');}
                const result=await window.MateMateActions.post(form,data);
                return result.error||result.message;
            }""",[op,i,uuid.uuid4().hex])
        async def both(op):
            await asyncio.gather(*(page.reload() for page in pages))
            results=await asyncio.gather(*(submit(page,op,i if op=='approve' else 0) for i,page in enumerate(pages)))
            print(op,results,flush=True)
            assert results.count('Saved')==1 and results.count('State changed. Reload.')==1
            await p.reload()
            assert '1 / 1' in await p.locator('[data-signup]:has([name=capacity]) summary').inner_text()
        assert await p.locator('[name=entry]').count()==0
        assert await submit(p,'configure')=='Saved'
        await both('add')
        for action in ['withdraw','configure','add','add']:
            assert await submit(p,action)=='Saved'
            await p.reload()
        await both('approve')
        print('PASS two processes, one slot',flush=True)
        await browser.close()

asyncio.run(main())
