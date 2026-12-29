"""Offline tests only. Never access a real release or Pages endpoint."""
import hashlib
import json
from pathlib import Path
import runpy
import subprocess
import sys
import tempfile
import unittest
import xml.etree.ElementTree as ET
import zipfile

ROOT = Path(__file__).resolve().parents[1]
TOOLS = ROOT / 'tools'


class Release(unittest.TestCase):
    def test_pages_metadata(self):
        feeds = runpy.run_path(str(TOOLS / 'feeds.py'))
        pages = [[dict(tag_name='v1.0.0-rc.4', draft=False)],
                 [dict(tag_name='v1.0.0', draft=False), dict(tag_name='v1.1.0', draft=True)]]
        seen = []
        def verify(release):
            seen.append(release['tag_name'])
            return release['tag_name']
        self.assertEqual(list(feeds['releases'](pages, verify)), ['v1.0.0-rc.4', 'v1.0.0'])
        self.assertEqual(len(seen), 2)

    def test_numeric_previews(self):
        feeds = runpy.run_path(str(TOOLS / 'feeds.py'))
        current = json.loads((ROOT / 'com_matemate/release.json').read_bytes())
        versions = [f'1.1.{i}' for i in range(8)] + ['1.2.0']
        with tempfile.TemporaryDirectory() as output:
            feeds['write'](Path(output), [dict(current, version=v, sha256='a'*64) for v in versions])
            self.assertEqual([x.text for x in ET.parse(Path(output)/'stable.xml').findall('update/version')],
                             ['1.1.0', '1.2.0'])
            self.assertEqual([x.text for x in ET.parse(Path(output)/'rc.xml').findall('update/tags/tag')],
                             ['stable'] + ['rc'] * 7 + ['stable'])

    def test_build(self):
        with tempfile.TemporaryDirectory() as output:
            subprocess.run([sys.executable, TOOLS / 'build.py', output], check=True)
            package, = Path(output).glob('*.zip')
            sha = hashlib.sha256(package.read_bytes()).hexdigest()
            with zipfile.ZipFile(package) as archive:
                files = set(archive.namelist())
                self.assertIn('SHA256SUMS.json', files)
                checks = json.loads(archive.read('SHA256SUMS.json'))
                self.assertEqual(set(checks), files - {'SHA256SUMS.json'})
                for path, digest in checks.items():
                    self.assertEqual(hashlib.sha256(archive.read(path)).hexdigest(), digest)
            self.assertEqual(Path(str(package)+'.sha256').read_text(), f'{sha}  {package.name}\n')
            feeds = runpy.run_path(str(TOOLS / 'feeds.py'))
            verify = feeds['verify']
            version = ET.parse(ROOT / 'com_matemate/matemate.xml').findtext('version')
            record = verify(version, package.read_bytes(), Path(str(package)+'.sha256').read_bytes())
            self.assertEqual(record['sha256'], sha)
            self.assertEqual(ET.parse(ROOT / 'com_matemate/matemate.xml').findtext('updateservers/server'),
                             feeds['SITE'] + 'updates/stable.xml')
            base = feeds['RELEASES'] + '/download/v' + version + '/'
            files = {base + f.name: f.read_bytes() for f in Path(output).iterdir()}
            assets = [dict(name=url.split('/')[-1], browser_download_url=url, state='uploaded',
                           digest='sha256:' + hashlib.sha256(data).hexdigest()) for url, data in files.items()]
            release = dict(tag_name='v'+version, published_at='test', body='Test', draft=False,
                           prerelease=feeds['preview'](version), immutable=True, assets=assets)
            self.assertEqual(feeds['published'](release, files.__getitem__), record)
            for override in [dict(draft=True), dict(immutable=False), dict(prerelease=not feeds['preview'](version))]:
                with self.assertRaises(ValueError):
                    feeds['published'](dict(release, **override), files.__getitem__)
            with self.assertRaises(TimeoutError):
                def unavailable(url):
                    raise TimeoutError
                feeds['published'](release, unavailable)
            with self.assertRaises(ValueError):
                feeds['published'](release, lambda url: files[url][:-1])
            assets[0]['browser_download_url'] = 'https://example.invalid/main.zip'
            with self.assertRaises(ValueError):
                feeds['published'](release, files.__getitem__)
            for data in (b'', package.read_bytes()[:-20], package.read_bytes()+b'x'):
                with self.assertRaises(ValueError):
                    verify(version, data, Path(str(package)+'.sha256').read_bytes())
            with self.assertRaises(ValueError):
                verify('9.9.9', package.read_bytes(), f'{sha}  MateMate_Chess_9.9.9.zip\n'.encode())

    def test_policy(self):
        feeds = runpy.run_path(str(TOOLS / 'feeds.py'))
        current = json.loads((ROOT / 'com_matemate/release.json').read_bytes())
        for field in ('php', 'mysql', 'engine', 'joomla'):
            with self.assertRaises(ValueError):
                feeds['validate_platform'](dict(current, **{field: '0'}))
        with tempfile.TemporaryDirectory() as tmp:
            records = [dict(current, version=v, php=php, sha256='a'*64)
                       for v, php in [('1.0.2','8.3.0'),('1.0.6','8.5.0'),('1.0.7-rc.1','8.5.0')]]
            feeds['write'](Path(tmp), records)
            for channel in ['stable','rc']:
                for node in ET.parse(Path(tmp)/(channel+'.xml')).findall('update'):
                    expected = '8.3.0' if node.findtext('version') == '1.0.2' else '8.5.0'
                    self.assertEqual(node.findtext('php_minimum'), expected)
                    self.assertEqual(node.find('supported_databases').attrib, dict(mysql='8.0.13'))

    def test_channels(self):
        self.assertTrue((TOOLS / 'feeds.py').exists())
        feeds = runpy.run_path(str(TOOLS / 'feeds.py'))
        for invalid in ['1.0.0-beta.1', 'main', '1.0.0-rc.0', '01.0.0', '1.2.3/../../']:
            with self.assertRaises(ValueError):
                feeds['order'](invalid)
        versions = ['1.0.0-rc.2', '1.0.0-rc.10', '1.0.0', '1.0.1', '1.1.0-rc.1']
        metadata = json.loads((ROOT / 'com_matemate/release.json').read_bytes())
        records = [dict(metadata, version=v, php='8.5.0', sha256='a'*64, summary='A & B', security=3) for v in reversed(versions)]
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp)
            feeds['write'](out, [records[-1]])
            self.assertFalse(ET.parse(out/'stable.xml').findall('update'))
            feeds['write'](out, records)
            for filename, expected in [('stable', versions[2:4]), ('rc', versions)]:
                xml = ET.parse(out / (filename+'.xml'))
                self.assertEqual([u.text for u in xml.findall('update/version')], expected)
                for update in xml.findall('update'):
                    v = update.findtext('version')
                    self.assertEqual(update.findtext('security'), '3')
                    self.assertEqual(update.findtext('element'), 'com_matemate')
                    self.assertEqual(update.findtext('tags/tag'), 'rc' if '-' in v else 'stable')
                    self.assertTrue(update.findtext('downloads/downloadurl').endswith(
                        f'/releases/download/v{v}/MateMate_Chess_{v}.zip'))

    def test_workflow_boundaries(self):
        paths = ROOT / '.github/workflows'
        for name, rights in [('ci', []), ('draft', ['contents']), ('pages', ['pages', 'id-token'])]:
            source = (paths / (name+'.yml')).read_text()
            self.assertEqual([s.strip().split(':')[0] for s in source.splitlines() if s.endswith(': write')], rights)
            self.assertNotIn('pull_request_target', source)
            self.assertNotIn('gh release publish', source)
            if name != 'ci':
                self.assertIn("github.ref == 'refs/heads/main'", source)

if __name__ == '__main__':
    unittest.main()
