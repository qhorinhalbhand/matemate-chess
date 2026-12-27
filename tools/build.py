"""Build the Joomla package. Run from a clean checkout with Python 3.10+."""
import hashlib
import json
from pathlib import Path
import runpy
import sys
import xml.etree.ElementTree as ET
import zipfile

root = Path(__file__).resolve().parents[1] / 'com_matemate'
manifest = ET.parse(root / 'matemate.xml')
version = manifest.findtext('version')
feeds = runpy.run_path(str(Path(__file__).with_name('feeds.py')))
filename = feeds['package'](version)
policy = json.loads((root / 'release.json').read_bytes())
if policy['version'] != version or feeds['order'](version) <= feeds['order']('1.0.2'):
    raise ValueError('Use the historical tag to build a historical release')
feeds['validate_platform'](policy)
for path in [root / 'admin/src/Service/UpdatePanel.php', *(root / 'admin/language').glob('*/*.ini')]:
    content = path.read_text(encoding='utf-8')
    if any(required not in content for required in ['6.2.2', policy['php'], policy['mysql'], policy['engine']]):
        raise ValueError(f'Platform message mismatch in {path}')
if f"const VERSION = '{version}'" not in (root/'admin/src/Shared/ReleaseInfo.php').read_text(encoding='utf-8'):
    raise ValueError('ReleaseInfo version mismatch')
for xml in root.rglob('*.xml'):
    ET.parse(xml)
migrations = root / 'admin/sql/updates/mysql'
if not (migrations / '1.0.0-rc.1.sql').is_file():
    raise ValueError('Missing RC1 schema baseline')
for migration in migrations.glob('*.sql'):
    if feeds['order'](migration.stem) > feeds['order'](version) or not migration.read_bytes().strip():
        raise ValueError(migration)
for section in ['files', 'media', 'languages', 'administration/files', 'administration/languages']:
    parent = manifest.find(section)
    for node in parent:
        path = root / parent.attrib['folder'] / node.text
        if not (path.is_dir() if node.tag == 'folder' else path.is_file()):
            raise ValueError(path)
for key in ['scriptfile', 'install/sql/file', 'update/schemas/schemapath']:
    if not ((root if key == 'scriptfile' else root/'admin') / manifest.findtext(key)).exists():
        raise ValueError(key)
out = Path(sys.argv[1] if len(sys.argv) > 1 else 'dist').resolve()
if out.is_relative_to(root):
    raise ValueError('Choose an output directory outside com_matemate')
out.mkdir(parents=True, exist_ok=True)
target = out / filename
if 'images' not in [f.text for f in manifest.findall('media/folder')]:
    raise ValueError('Missing media manifest entry')
for name in ['icon', 'icon-64', 'icon-128', 'wordmark']:
    image = root / 'media/images/branding' / f'matemate-chess-{name}.png'
    if not image.read_bytes().startswith(b'\x89PNG\r\n\x1a\n'):
        raise ValueError(image)
inventory = {}
def store(archive, name, data):
    info = zipfile.ZipInfo(name)
    info.external_attr = 0o100644 << 16
    info.create_system = 3
    archive.writestr(info, data, compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)

with zipfile.ZipFile(target, 'w') as archive:
    for path in sorted(root.rglob('*'), key=lambda p: p.relative_to(root).as_posix()):
        if path.is_symlink() or path.name.startswith('.'):
            raise ValueError(path)
        if path.is_file():
            if path.suffix not in {'.php','.xml','.ini','.sql','.png','.css','.js','.txt'} and not (path.parent==root/'admin/src/Shared/Eco' and path.suffix=='.tsv') and path not in {root/'release.json',root/'admin/src/Shared/rights-1.1.tsv'}:
                raise ValueError(path)
            name, data = path.relative_to(root).as_posix(), path.read_bytes()
            inventory[name] = hashlib.sha256(data).hexdigest()
            store(archive, name, data)
    store(archive, 'SHA256SUMS.json', json.dumps(inventory, sort_keys=True).encode())
with zipfile.ZipFile(target) as archive:
    if archive.testzip() or 'matemate.xml' not in archive.namelist():
        raise ValueError(target)
    print(len(archive.namelist()), 'files')
data = target.read_bytes()
checksum = f'{hashlib.sha256(data).hexdigest()}  {target.name}\n'.encode()
feeds['verify'](version, data, checksum)
Path(str(target)+'.sha256').write_bytes(checksum)
print(checksum.decode(), end='')
