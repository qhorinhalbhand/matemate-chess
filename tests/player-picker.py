"""Run against the shared renderer and actual assets, without a Joomla installation."""
import os
from pathlib import Path
from subprocess import check_output
from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1] / 'com_matemate'
fixture = r"""
namespace Joomla\CMS\Language { class Text {static function _($key){return $key;}} }
namespace Joomla\CMS {
    class Factory {
        static function getApplication(){return new self;}
        function getDocument(){return $this;}
        function getWebAssetManager(){return $this;}
        function registerAndUseScript(...$args){}
        function registerAndUseStyle(...$args){}
    }
}
namespace MateMate\Component\MateMate\Administrator\Shared {
    define('_JEXEC',1);
    class MateMateService {static function h($x){return htmlspecialchars((string)$x);}}
    require 'RatingEngine.php';
    require 'RatingRenderer.php';
    require 'PlayerPicker.php';
    $players=[];
    foreach ([[1,'Åsa','Đurić','Čížek',2012,'f','A'],[2,'René','Muñoz','Øß',1976,'m','B'],
              [3,'X','Y','',0,'f','A'],[4,'Registered','X','',2014,'f','A']] as $fields) {
        $p=(object)array_combine(['id','first_name','last_name','nickname','birth_year','gender','club'],$fields);
        $p->active=1;
        $p->bulkVisibility=$p->canSeeVisibility=true;
        $p->show_directory=(int)($p->id<3);
        $p->show_ranking=(int)($p->id%2);
        $p->linkStatus=['dsb'=>'unlinked','fide'=>'unlinked'];
        $p->membership_status='unknown';
        $p->rapid_elo=1800-$p->id;
        $players[$p->id]=$p;
    }
    if ($argv[1]==='admin') {
        echo '<div data-picker="players">',PlayerPicker::controls($players,2026),'<table><tbody>';
        foreach ($players as $p) echo PlayerPicker::row($p,2026,0),'<td><input type="checkbox" form="mm-visibility" name="visibility[',$p->id,']">',$p->first_name,'</td></tr>';
        echo '</tbody></table><form id="mm-visibility"></form></div>';
        exit;
    }
    echo '<form>',PlayerPicker::participants((object)['age_year'=>2026,'age_group'=>(int)$argv[1],'discipline'=>'rapid'],
        $players,[(object)['player_id'=>4]]),'</form>';
}
"""
def render(page, group):
    html = check_output([os.getenv("PHP_BINARY", "php"), "-r", fixture, str(group)],
                        cwd=root / "admin/src/Shared").decode("utf8")
    page.set_content(html)
    page.add_style_tag(path=root / "media/css/picker.css")
    for script in ["fold", "picker"]:
        page.add_script_tag(path=root / f"media/js/{script}.js")

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    page = browser.new_page(viewport={"width": 375, "height": 720})
    page.set_default_timeout(3000)
    render(page, 18)
    # Template CSS loaded last, with a floated legend and fixed-width form controls.
    page.add_style_tag(content='''
        fieldset { display:flex; padding:0; margin:0; border:0 }
        form legend { float:right; width:100% }
        form label { float:left; width:90px; white-space:nowrap }
        form input, form select { min-width:260px; width:260px }
    ''')
    for width, columns in [(1440, 8), (900, 5), (600, 3), (320, 1)]:
        page.set_viewport_size({"width":width, "height":900})
        box = page.locator('.mm-picker-fields').bounding_box()
        fields = [e.bounding_box() for e in page.locator('[data-filter]').all()]
        assert box['width'] >= width-24, box
        assert len({round(f['x']) for f in fields}) == columns, fields
        assert all(f['width'] >= 150 and f['x']+f['width'] <= width for f in fields), fields
    page.set_viewport_size({"width":375,"height":720})

    def field(name):
        return page.locator(f'[data-filter="{name}"]')

    def action(name):
        page.locator(f'[data-action="{name}"]').click()

    def visible():
        return page.locator('[data-player]:visible').evaluate_all("rows => rows.map(r=>r.dataset.player)")

    assert visible() == ["1", "2", "3"]
    assert page.get_by_text("1799").count() == 1
    field("age").select_option("u14")
    field("gender").select_option("f")
    field("club").select_option("club:A")
    field("search").fill("asa duric cizek")
    assert visible() == ["1"]
    action("all")
    field("search").press("Enter")
    action("reset")
    field("age").select_option("s50")
    field("search").fill("oss munoz")
    assert visible() == ["2"]
    action("all")
    assert page.locator('[data-count="hidden"]').inner_text() == "1"
    assert "Åsa Đurić" in page.locator('[data-hidden-list]').text_content()
    assert page.locator('[data-count="selected"]').inner_text() == "2"
    assert page.eval_on_selector('form', "f => new FormData(f).get('picker_ids')") == "1,2"
    action("reset")
    field("min").fill("2013")
    assert not visible() and page.locator("[data-empty]").is_visible()
    field("min").fill("2012")
    field("max").fill("2012")
    assert visible() == ["1"]
    action("clear")
    assert page.locator('[data-action="add"]').is_disabled()
    render(page, 0)
    field("sort").select_option("rating")
    assert visible() == ["3", "2", "1"]
    field("direction").select_option("desc")
    assert visible() == ["1", "2", "3"]
    field("age").select_option("unknown")
    assert visible() == ["3"]
    render(page, "admin")
    field("directory").select_option("0")
    assert visible()==["4","3"]
    page.locator('[name="visibility[3]"]').check()
    field("ranking").select_option("0")
    assert visible()==["4"]
    assert page.locator('[data-count="hidden"]').inner_text()=="1"
    assert page.eval_on_selector('#mm-visibility', "f => new FormData(f).has('visibility[3]')")
    action("reset")
    assert len(visible())==4 and page.locator('[name="visibility[3]"]').is_checked()
    browser.close()
print("PASS: private participant filters, ratings, persistent selections and submission data")
