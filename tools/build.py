"""Build the Joomla package. Run from a clean checkout with Python 3.10+."""
import hashlib
from pathlib import Path
import sys
import xml.etree.ElementTree as ET
import zipfile

root = Path(__file__).resolve().parents[1] / 'com_tandem'
manifest = ET.parse(root / 'tandem.xml')
version = manifest.findtext('version')
out = Path(sys.argv[1] if len(sys.argv) > 1 else 'dist').resolve()
if out.is_relative_to(root):
    raise ValueError('Choose an output directory outside com_tandem')
out.mkdir(parents=True, exist_ok=True)
target = out / f'MateMate_Chess_{version}.zip'
if 'images' not in [f.text for f in manifest.findall('media/folder')]:
    raise ValueError('Missing media manifest entry')
for name in ['icon', 'icon-64', 'icon-128', 'wordmark']:
    image = root / 'media/images/branding' / f'matemate-chess-{name}.png'
    if not image.read_bytes().startswith(b'\x89PNG\r\n\x1a\n'):
        raise ValueError(image)
with zipfile.ZipFile(target, 'w') as archive:
    for path in sorted(root.rglob('*')):
        if path.is_symlink() or path.name.startswith('.'):
            raise ValueError(path)
        if path.is_file():
            info = zipfile.ZipInfo(path.relative_to(root).as_posix())
            info.external_attr = 0o100644 << 16
            info.create_system = 3
            archive.writestr(info, path.read_bytes(), compress_type=zipfile.ZIP_DEFLATED)
with zipfile.ZipFile(target) as archive:
    if archive.testzip() or 'tandem.xml' not in archive.namelist():
        raise ValueError(target)
    print(len(archive.namelist()), 'files')
print(hashlib.sha256(target.read_bytes()).hexdigest(), target.name)
