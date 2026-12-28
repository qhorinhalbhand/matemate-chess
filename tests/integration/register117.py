"""Exercise the actual administrator form with a disposable treasurer session."""
from playwright.sync_api import expect


def exercise(page, directory):
    listing = page.locator('.mm-members')
    expect(listing.locator('tbody a').first).to_be_visible(timeout=60000)
    assert not listing.locator('tbody tr').first.inner_text().strip().endswith(('\tactive','\tinactive'))
    assert 'COM_MATEMATE_REG_' not in listing.inner_text()
    for width in (375, 768, 1366, 1920):
        page.set_viewport_size({"width":width,"height":920})
        page.wait_for_function("document.documentElement.scrollWidth <= innerWidth+1",timeout=3000)
        bounds=listing.bounding_box()
        assert bounds["x"]+bounds["width"] <= width+1
    listing.locator('tbody a').first.click()
    form = listing.locator('form')
    reg = lambda field: form.locator('[name="record['+field+']"]')
    reg('number').fill('MM117')
    reg('contact][email').fill('rc7@example.org')
    reg('periods][0][from').fill('2026-01-01')
    reg('periods][0][type').select_option('honorary')
    reg('fees][extra').select_option('1')
    reg('fees][amount').fill('12,34')
    reg('fees][start').fill('2026-01-01')
    old = form.evaluate("el=>Object.fromEntries(new FormData(el))")
    with page.expect_navigation():
        form.locator('[value=save]').click()
    expect(reg('number')).to_have_value('MM117')
    expect(reg('fees][amount')).to_have_value('12,34')
    expect(reg('fees][state')).to_have_value('waived')
    old.update(reg_action='save')
    old['record[number]']='stale'
    assert 'alert-danger' in page.request.post(directory, form=old).text()
    page.goto(directory)
    listing.locator('[name=q]').fill('MM117')
    listing.locator('[value=filter]').click()
    expect(listing.locator('tbody tr')).to_have_count(1)
    listing.locator('tbody input[type=checkbox]').first.check()
    listing.locator('details:has([name=change_fee]) summary').click()
    listing.locator('[name=change_fee]').select_option('reduced')
    listing.locator('[value=preview]').click()
    listing.locator('[name=ok]').check()
    listing.locator('[value=confirm]').click()
    listing.locator('[name=q]').fill('MM117')
    listing.locator('[value=filter]').click()
    expect(listing.locator('tbody tr')).to_have_count(1)
    listing.locator('details:has([name=csv_ok]) summary').click()
    for field in ('number','amount'):
        listing.locator('input[name="fields[]"][value="'+field+'"]').check()
    listing.locator('[name=csv_ok]').check()
    with page.expect_download() as download:
        listing.locator('[value=export]').click()
    value=download.value.path().read_text(encoding="utf-8-sig")
    assert '12,34' in value and 'MM117' in value and 'example.org' not in value
    listing.locator('tbody a').first.click()
    expect(reg('fees][state')).to_have_value('reduced')
    expect(reg('contact][email')).to_have_value('rc7@example.org')
    print("PASS RC7 real member edit, stale write, batch, filtered CSV")
