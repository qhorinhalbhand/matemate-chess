"""Exercise the actual shared manual pairing script in Chromium."""
from pathlib import Path
from shutil import which
import re
from playwright.sync_api import sync_playwright
src=(Path(__file__).resolve().parents[1]/'com_matemate/admin/src/Shared/SingleRenderer.php').read_text()
script=re.search(r"return '(<script>\(function\(\).*?</script>)';",src).group(1)
opts='<option value="">Bitte wählen</option>'+''.join(f'<option value="{i}">Person {i}</option>' for i in range(1,4))
with sync_playwright() as p:
  browser=p.chromium.launch(executable_path=which('chromium') or which('chromium-browser'),headless=True,args=['--no-sandbox'])
  page=browser.new_page()
  page.set_content('<details open><form>'+''.join(f'<select id="{n}">{opts}</select>' for n in ('white','black','bye'))+'</form></details>'+script)
  page.select_option('#white','1')
  assert page.locator('#black option[value="1"]').evaluate('e=>e.hidden && e.disabled')
  assert page.locator('#bye option[value="1"]').evaluate('e=>e.hidden && e.disabled')
  page.select_option('#bye','3')
  assert page.locator('#black option[value="3"]').evaluate('e=>e.hidden && e.disabled')
  page.select_option('#white','')
  assert page.locator('#black option[value="1"]').evaluate('e=>!e.hidden && !e.disabled')
  assert page.locator('#bye option[value="3"]').evaluate('e=>!e.hidden && !e.disabled')
  browser.close()
  print('PASS: shared manual selection hides assigned players and byes, restores cleared choices')
