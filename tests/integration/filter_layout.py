"""Geometry checks in the actual Joomla templates. No screenshots or personal data."""
import json
from pathlib import Path

VERSION = json.loads((Path(__file__).resolve().parents[2] / "com_matemate/release.json").read_text())["version"]


def check_layout(page, area, public=False):
    selector = "form[data-mm-directory]" if public else ".mm-picker-fields"
    page.wait_for_load_state("load")
    page.evaluate("document.fonts.ready")
    if not public:
        links = page.locator('link[rel=stylesheet][href*="/com_matemate/css/picker.css"]')
        assert links.count() == 1 and links.first.get_attribute("href").endswith("?" + VERSION), area
        assert links.first.evaluate("l=>!!l.sheet"), area
    original = page.viewport_size
    previous_theme = page.locator("html").get_attribute("data-bs-theme")
    previous_dark = page.evaluate("matchMedia('(prefers-color-scheme: dark)').matches")
    for theme in ("light", "dark"):
        page.emulate_media(color_scheme=theme)
        page.evaluate("mode => document.documentElement.dataset.bsTheme = mode", theme)
        for width, height in [(1920,1080), (1366,768), (1024,768), (768,1024), (390,844), (375,812), (320,640)]:
            page.set_viewport_size({"width":width, "height":height})
            assert page.evaluate("devicePixelRatio") == 1
            m = page.locator(selector).first.evaluate("""grid => {
                const rect = el => el.getBoundingClientRect();
                const box = rect(grid);
                const legend = grid.closest('fieldset[data-picker]')?.querySelector('legend');
                const fields = [...grid.querySelectorAll('label input:not([type=checkbox]), label select')];
                const bounds = fields.map(rect);
                const labels = fields.map(f => f.closest('label'));
                return {
                    left:box.left, right:box.right, scroll:grid.scrollWidth, width: box.width, height: box.height, parent: rect(grid.parentElement).width,
                    gap: legend ? box.top - rect(legend).bottom : 0,
                    count: fields.length, min: Math.min(...bounds.map(b=>b.width)),
                    columns: bounds.filter(b=>Math.abs(b.bottom-bounds[0].bottom)<2).length,
                    rows: new Set(bounds.map(b=>Math.round(b.bottom))).size,
                    fits: grid.scrollWidth<=grid.clientWidth+1 && bounds.every(b=>
                        b.left>=Math.max(0,box.left)-1 && b.right<=Math.min(innerWidth,box.right)+1),
                    labels: labels.every(l=>l.scrollWidth<=l.clientWidth+1 && l.scrollHeight<=l.clientHeight+1)
                };
            }""")
            case = (area, theme, width, m)
            assert m["count"] == (1 if area == "directory" else 4 if public else 15 if area == "roster" else 8), case
            assert m["width"] >= 140 and m["min"] >= min(110 if public else 150, m["width"]-2), case
            assert m["fits"] and m["labels"], case
            if not public:
                assert m["width"] >= m["parent"]-2 and -1 <= m["gap"] < 48, case
                assert m["height"] <= 100*m["rows"], case
                assert m["columns"] >= min(8, int(m["width"]//180)), case
            elif m["count"] > 1 and m["width"] >= 650:
                assert m["columns"] >= 2, case
            if m["count"] > 1 and width <= 390:
                assert m["rows"] >= 2, case
            if theme == "light":
                print("Layout", area, width, round(m["width"]), m["columns"], m["rows"], round(m["min"]))
    page.set_viewport_size(original)
    page.evaluate("old => old === null ? document.documentElement.removeAttribute('data-bs-theme') : document.documentElement.dataset.bsTheme = old", previous_theme)
    page.emulate_media(color_scheme="dark" if previous_dark else "light")
