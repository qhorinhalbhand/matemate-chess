"""Playwright exercises PHP-rendered controls in a narrow dark and wide light form."""
from pathlib import Path
from subprocess import check_output
from playwright.sync_api import sync_playwright
import json

root = Path(__file__).resolve().parents[1]
fields = check_output(['php', str(root/'tests/schedule.php'), 'form']).decode()
with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    for width in (360, 768, 1100):
        page = browser.new_page(viewport={'width': width, 'height': 850}, timezone_id='America/Chicago')
        page.set_default_timeout(2500)
        page.set_content(f"""<html lang="de" style="color-scheme:{'dark' if width==360 else 'light'}">
            <main class="matemate-admin"><form>
            <input name="time_control"><input name="rounds" type="number" value="7">
            <input name="event_date" type="date" value="2027-01-15">
            <input name="event_time" type="time" value="23:45">
            <input name="registration_minutes" type="number" value="30" min="0">
            <select name="format"><option>single_swiss</option><option>single_ko</option><option>single_rr_double</option><option>monster_whist</option></select>
            {fields}</form></main></html>""")
        page.add_style_tag(path=root/'com_matemate/media/css/site.css')
        page.add_script_tag(path=root/'com_matemate/media/js/schedule.js')
        page.locator('summary').first.press('Enter')
        get = lambda key: page.locator(f'[data-cal="{key}"]').first
        data = lambda: json.loads(page.locator('[name=round_days]').input_value())['days']
        assert get('mode').input_value() == 'single'
        assert get('start').input_value() == '2027-01-16' and get('timeFirst').input_value() == '00:15'
        page.locator('[name=event_date]').fill('2027-03-28')
        page.locator('[name=event_time]').fill('01:30')
        page.locator('[name=registration_minutes]').fill('90')
        assert get('timeFirst').input_value() == '04:00'
        page.locator('[name=event_date]').fill('2027-01-15')
        page.locator('[name=event_time]').fill('23:45')
        page.locator('[name=registration_minutes]').fill('0')
        assert get('start').input_value() == '2027-01-15' and get('timeFirst').input_value() == '23:45'
        page.locator('[name=event_time]').fill('17:00')
        page.locator('[name=registration_minutes]').fill('15')
        assert get('timeFirst').input_value() == '17:15'
        assert get('until').input_value() == '2027-01-15'
        assert get('max').input_value() == '7'
        page.locator('[name=event_date]').fill('2027-01-18')
        assert get('start').input_value() == get('until').input_value() == '2027-01-18'
        page.locator('[name=event_date]').fill('2027-01-15')
        assert get('duration').input_value() == '60'
        control = page.locator('[name=time_control]')
        for raw, duration in {'1+0':5,'3+0':10,'3+2':10,'5+0':10,'5+3':15,
                '10+0':20,'10+3':25,'10+5':30,'15+10':45,'25+10':65,'30+0':60,
                '60+30':180,'90+30':240,'90/40 + 30/Rest + 30 s':300,
                '100/40 + 50/Rest + 30 s':360,' 7 min + 4 s ':20,'???':60}.items():
            control.fill(raw)
            assert int(get('duration').input_value()) == duration, raw
        page.locator('[name=format]').select_option('single_rr_double')
        page.locator('[name=expected_entries]').fill('8')
        assert get('max').input_value() == '14'
        page.locator('[name=format]').select_option('monster_whist')
        assert get('max').input_value() == '7'
        page.locator('[name=format]').select_option('single_swiss')
        for n in ('5','9','15','7'):
            page.locator('[name=rounds]').fill(n)
            assert get('max').input_value() == n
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
        control.fill('3+2')
        page.locator('[name=event_time]').fill('18:30')
        assert get('timeFirst').input_value() == '10:00'
        assert get('duration').input_value() == '180'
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
        get('until').fill('2028-08-01')
        get('roundsTotal').fill('6')
        page.locator('[name=rounds]').fill('9')
        page.locator('[name=event_date]').fill('2027-02-01')
        assert get('start').input_value()=='2027-03-19' and get('until').input_value()=='2028-08-01'
        assert get('roundsTotal').input_value()=='6' and get('max').input_value()=='1'
        saved=data()
        get('calculate').click()
        assert get('duration').input_value()=='10'
        control.fill('90+30')
        assert get('duration').input_value()=='240' and data()==saved
        # RC8 operator regression in the club zone, with a browser in Chicago.
        page.locator('[name=event_date]').fill('2027-01-08')
        get('start').fill('2027-01-08')
        get('until').fill('2027-07-30')
        get('pause').fill('0')
        get('timeFirst').fill('19:15')
        get('duration').fill('300')
        get('generate').click()
        assert get('apply').is_visible(), '08.01.2027, 19:15 + 300 minutes must produce a proposal'
        get('apply').click()
        assert [x['date'] for x in data()]==['2027-'+s for s in ('01-08','02-12','03-12','04-09','05-14','06-11')]
        assert all(x['times']==['19:15'] and x['durations']==[300] for x in data())
        assert not get('weekday').is_visible() and get('interval').is_visible()
        saved=data()
        for start,length,finish in [('19:15',270,'23:45'),('19:15',285,'00:00'),('19:15',300,'00:15'),
                                     ('19:00',420,'02:00'),('23:30',90,'01:00')]:
            get('timeFirst').fill(start)
            get('duration').fill(str(length))
            text=page.locator('.mm-round-end').first.inner_text()
            assert finish in text and ('+1' in text)==(finish!='23:45'), text
        get('end').fill('00:59')
        get('nextday').check()
        get('generate').press('Enter')
        error=page.locator('.mm-plan-error')
        assert error.is_visible() and error.evaluate('e=>e===document.activeElement') and data()==saved
        assert not get('apply').is_visible()
        get('end').fill('01:00')
        get('generate').click()
        assert get('apply').is_visible()
        get('end').fill('')
        get('until').fill('2027-01-07')
        get('generate').click()
        assert error.is_visible() and data()==saved
        get('until').fill('2027-03-31')
        get('generate').click()
        assert '3' in error.inner_text() and '6' in error.inner_text() and data()==saved
        get('until').fill('')
        get('repeat').select_option('monthly')
        get('interval').fill('2')
        get('generate').click()
        get('apply').click()
        assert data()[1]['date']=='2027-03-08' and data()[5]['date']=='2027-11-08'
        get('start').fill('2027-01-31')
        get('interval').fill('1')
        get('generate').click()
        get('apply').click()
        assert data()[1]['date']=='2027-03-31'
        get('repeat').select_option('ordinal')
        get('generate').click()
        get('apply').click()
        assert data()[1]['date']=='2027-05-30'
        get('repeat').select_option('daily')
        assert not get('weekday').is_visible() and not get('interval').is_visible()
        get('start').fill('2027-12-31')
        get('roundsTotal').fill('3')
        get('max').fill('3')
        get('timeFirst').fill('20:00')
        get('duration').fill('120')
        get('pause').fill('15')
        get('lunch').fill('22:30')
        get('resume').fill('21:00')
        get('generate').click()
        assert error.is_visible()
        get('resume').fill('23:00')
        get('generate').click()
        get('apply').click()
        assert [(d['date'],d['times']) for d in data()]==[('2027-12-31',['20:00','23:00']),('2028-01-01',['01:15'])]
        payload=page.locator('[name=round_days]').input_value().encode()
        get('lunch').fill('')
        get('resume').fill('')
        get('start').fill('2027-03-28')
        get('timeFirst').fill('01:30')
        get('duration').fill('90')
        assert '04:00' in page.locator('.mm-round-end').first.inner_text()
        get('timeFirst').fill('02:30')
        get('generate').click()
        assert error.is_visible()
        get('start').fill('2027-10-31')
        get('timeFirst').fill('01:30')
        get('duration').fill('150')
        assert '03:00' in page.locator('.mm-round-end').first.inner_text()
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        reloaded=check_output(['php', str(root/'tests/schedule.php'), 'roundtrip'],input=payload).decode()
        page.set_content(f'<form><input name="event_date" type="date" value="2027-01-08">{reloaded}</form>')
        page.add_script_tag(path=root/'com_matemate/media/js/schedule.js')
        assert data()[1]['date']=='2028-01-01' and data()[1]['times']==['01:15']
        get('time').fill('19:00')
        assert data()[0]['times']==['19:00','23:00'] and data()[0]['durations']==[120,120]
        page.locator('.mm-day details').nth(3).locator('summary').click()
        page.locator('[data-cal=minutes]').nth(1).fill('1380')
        page.locator('[data-cal=proposal]').nth(1).click()
        get('apply').click()
        assert data()[1]['date']=='2028-01-02' and data()[1]['times']==['00:15']
        table=check_output(['php', str(root/'tests/schedule.php'), 'overview']).decode()
        page.set_content(f'<main class="matemate-admin"><div class="matemate-tournament-overview">{table}</div></main>')
        page.add_style_tag(path=root/'com_matemate/media/css/branding.css')
        assert page.locator('tbody tr').first.locator('td').all_inner_texts()[3:]==['Abgeschlossen','Öffentlich','Öffnen']
        assert page.locator('tbody tr').last.locator('td').all_inner_texts()[3:]==['Geplant','Entwurf','Öffnen']
        for selector in ('td:nth-child(4)','td:nth-child(5)','td a'):
            assert page.locator(selector).first.evaluate("e=>getComputedStyle(e).whiteSpace==='nowrap'")
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        stored=check_output(['php', str(root/'tests/schedule.php'), 'saved']).decode()
        page.set_content(f'<form><input name="event_date" type="date" value="2027-01-15"><input name="time_control">{stored}</form>')
        page.add_script_tag(path=root/'com_matemate/media/js/schedule.js')
        assert get('mode').input_value()=='individual'
        assert get('until').input_value()=='' and get('max').input_value()=='1'
        saved=data()
        assert len(saved)==3 and saved[0]['times']==['09:00','']
        page.locator('[name=time_control]').fill('15+10')
        page.locator('[name=event_date]').fill('2027-01-14')
        assert data()==saved
        prizes=check_output(['php', str(root/'tests/schedule.php'), 'prizes']).decode()
        page.set_content(f'<form>{prizes}<button>Save</button></form>')
        page.add_script_tag(path=root/'com_matemate/media/js/time-control.js')
        panel=page.locator('details[data-prizes]')
        assert panel.get_attribute('open') is None
        summary=panel.locator('summary')
        assert '3 eingerichtet' in summary.inner_text()
        summary.click()
        page.locator('[name="prizes[u1]"]').fill('11')
        assert '4 eingerichtet' in summary.inner_text()
        summary.click()
        page.locator('button').click()
        assert panel.get_attribute('open') is not None
        page.locator('[name="prizes[u1_year]"]').fill('2011')
        page.locator('[name="prizes[u1]"]').fill('14')
        summary.click()
        page.locator('button').click()
        assert panel.get_attribute('open') is not None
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
