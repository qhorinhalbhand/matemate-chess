"""Playwright exercises PHP-rendered controls in a narrow dark and wide light form."""
from pathlib import Path
from subprocess import check_output
from playwright.sync_api import sync_playwright
import json

root = Path(__file__).resolve().parents[1]
fields = check_output(['php', str(root/'tests/schedule.php'), 'form']).decode()
with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    for width in (360, 1100):
        page = browser.new_page(viewport={'width': width, 'height': 850}, timezone_id='America/Chicago')
        page.set_default_timeout(2500)
        page.set_content(f"""<html lang="de" style="color-scheme:{'dark' if width==360 else 'light'}">
            <main class="matemate-admin"><form>
            <input name="rounds" type="number" value="7">
            <input name="event_date" type="date" value="2027-01-15">
            <input name="event_time" type="time" value="23:45">
            <input name="registration_minutes" type="number" value="30" min="0">
            <select name="format"><option>single_swiss</option><option>single_ko</option></select>
            {fields}</form></main></html>""")
        page.add_style_tag(path=root/'com_matemate/media/css/site.css')
        page.add_script_tag(path=root/'com_matemate/media/js/schedule.js')
        page.locator('summary').first.press('Enter')
        get = lambda key: page.locator(f'[data-cal="{key}"]').first
        data = lambda: json.loads(page.locator('[name=round_days]').input_value())['days']
        assert get('mode').input_value() == 'single'
        assert get('start').input_value() == '2027-01-16' and get('timeFirst').input_value() == '00:15'
        page.locator('[name=registration_minutes]').fill('0')
        assert get('start').input_value() == '2027-01-15' and get('timeFirst').input_value() == '23:45'
        page.locator('[name=event_time]').fill('17:00')
        page.locator('[name=registration_minutes]').fill('15')
        assert get('timeFirst').input_value() == '17:15'
        get('mode').select_option('individual')
        get('add').press('Enter')
        get('rounds').fill('2')
        get('time').fill('19:30')
        get('copy').click()
        assert len(data()) == 2 and data()[1]['date']=='' and data()[1]['times']==['19:30','']
        get('remove').click()
        assert len(data()) == 1
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        get('mode').select_option('consecutive')
        get('generate').click()
        get('apply').click()
        assert data()[0]['times']==['17:15'] and data()[1]['times']==['17:00']
        saved=data()
        page.locator('[name=registration_minutes]').fill('30')
        assert get('timeFirst').input_value() == '17:30' and data()==saved
        get('max').fill('3')
        get('timeFirst').fill('10:00')
        get('duration').fill('180')
        get('pause').fill('60')
        get('generate').click()
        assert data()==saved
        get('apply').click()
        assert [x['times'] for x in data()]==[['10:00','14:00','18:00']]*2+[['10:00']]
        get('mode').select_option('recurring')
        get('repeat').select_option('weekly')
        get('max').fill('1')
        get('timeFirst').fill('19:30')
        get('start').fill('2027-03-19')
        get('generate').click()
        get('include').uncheck()
        get('apply').click()
        assert data()[0]['date']=='2027-03-26' and data()[1]['date']=='2027-04-02'
        assert data()[1]['times']==['19:30']
        get('repeat').select_option('ordinal')
        get('generate').click()
        get('apply').click()
        assert data()[1]['date']=='2027-04-16'
        get('time').fill('19:00')
        assert data()[0]['times']==['19:00']
        page.locator('.mm-day details').nth(1).locator('summary').click()
        get('delta').fill('7')
        get('proposal').click()
        get('apply').click()
        assert data()[0]['date']=='2027-03-26'
        page.set_content('<form><input name="points" data-step="0.5"><button type="button" data-adjust="-1">-</button><button type="button" data-adjust="1">+</button></form>')
        page.add_script_tag(path=root/'com_matemate/media/js/adjust.js')
        points=page.locator('[name=points]')
        points.press('ArrowDown')
        assert points.input_value()=='-0.5'
        points.press('ArrowUp')
        assert points.input_value()=='0'
        points.fill('0,25')
        page.locator('[data-adjust="1"]').click()
        assert points.input_value()=='0,75'
        page.locator('[data-adjust="-1"]').click()
        assert points.input_value()=='0,25'
        page.close()
        print('PASS: schedule controls, distribution, recurrence and DST', width)
    browser.close()
