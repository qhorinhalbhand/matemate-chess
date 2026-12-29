"""Build Joomla feeds from verified, immutable GitHub release assets only."""
import hashlib
import io
import json
from pathlib import Path
import re
import sys
import urllib.request
import xml.etree.ElementTree as ET
import zipfile

REPO = 'qhorinhalbhand/matemate-chess'
SITE = 'https://qhorinhalbhand.github.io/matemate-chess/'
RELEASES = 'https://github.com/' + REPO + '/releases'
NUMBER = r'(0|[1-9][0-9]*)'
FORMAT = re.compile(r'\.'.join([NUMBER]*3) + r'(?:-rc\.([1-9][0-9]*))?')


def preview(version):
    # The 1.2 development series deliberately uses numeric Joomla versions.
    return '-' in version or bool(re.fullmatch(r'1[.]1[.][1-7]', version))


def order(version):
    match = FORMAT.fullmatch(version)
    if not match:
        raise ValueError(f'Unsupported version {version}')
    major, minor, patch, rc = match.groups()
    return int(major), int(minor), int(patch), rc is None, int(rc or 0)


def package(version):
    order(version)
    return f'MateMate_Chess_{version}.zip'


def validate_platform(record):
    # Never reinterpret immutable assets through the requirements of a later release.
    if order(record['version']) <= order('1.0.2'):
        return
    required = dict(php='8.5.0', mysql='8.0.13', engine='InnoDB',
                    joomla=r'6\.(?:2\.(?:[2-9]|[1-9][0-9]+)|(?:[3-9]|[1-9][0-9]+)\.[0-9]+)$')
    if order(record['version']) >= order('1.1.0-rc.7'):
        required['php'] = '8.4.0'
    if order(record['version']) < order('1.0.6'):
        required['mariadb'] = '10.6'
    elif 'mariadb' in record:
        raise ValueError('Unexpected database in release metadata')
    if any(record.get(key) != value for key, value in required.items()):
        raise ValueError('Platform policy mismatch')


def verify(version, data, checksum):
    sha = hashlib.sha256(data).hexdigest()
    if checksum != f'{sha}  {package(version)}\n'.encode():
        raise ValueError('Checksum mismatch')
    with zipfile.ZipFile(io.BytesIO(data)) as archive:
        manifest = ET.fromstring(archive.read('matemate.xml'))
        if (manifest.findtext('version') != version or manifest.findtext('element') != 'com_matemate'
                or manifest.get('type') != 'component'):
            raise ValueError('Wrong component/version')
        inventory = json.loads(archive.read('SHA256SUMS.json'))
        names = archive.namelist()
        if len(set(names)) != len(names) or set(inventory) != set(names) - {'SHA256SUMS.json'}:
            raise ValueError('Package contents differ from inventory')
        for path, digest in inventory.items():
            if hashlib.sha256(archive.read(path)).hexdigest() != digest:
                raise ValueError(path)
        record = json.loads(archive.read('release.json'))
        if (record['version'] != version or type(record['security']) is not int
                or record['security'] not in range(5) or not record['summary'].strip()):
            raise ValueError('Wrong release metadata')
        validate_platform(record)
        re.compile(record['joomla'])
        return dict(record, sha256=sha)


def write(out, records):
    out.mkdir(parents=True, exist_ok=True)
    channels = {name: ET.Element('updates') for name in ['stable', 'rc']}
    log = ET.Element('changelogs')
    for record in sorted(records, key=lambda x: order(x['version'])):
        validate_platform(record)
        v = record['version']
        stage = 'rc' if preview(v) else 'stable'
        change = ET.SubElement(log, 'changelog')
        update = ET.Element('update')
        for node in [change, update]:
            ET.SubElement(node, 'element').text = 'com_matemate'
            ET.SubElement(node, 'type').text = 'component'
            ET.SubElement(node, 'version').text = v
        ET.SubElement(ET.SubElement(change, 'security' if record['security'] else 'change'), 'item').text = record['summary']
        ET.SubElement(update, 'name').text = 'MateMate Chess'
        ET.SubElement(update, 'description').text = record['summary']
        ET.SubElement(update, 'client').text = 'administrator'
        ET.SubElement(update, 'infourl', title='Release notes').text = f'{RELEASES}/tag/v{v}'
        ET.SubElement(update, 'changelogurl').text = SITE + 'updates/changelog.xml'
        downloads = ET.SubElement(update, 'downloads')
        ET.SubElement(downloads, 'downloadurl', type='full', format='zip').text = f'{RELEASES}/download/v{v}/{package(v)}'
        ET.SubElement(update, 'sha256').text = record['sha256']
        ET.SubElement(ET.SubElement(update, 'tags'), 'tag').text = stage
        ET.SubElement(update, 'targetplatform', name='joomla', version=record['joomla'])
        ET.SubElement(update, 'php_minimum').text = record['php']
        databases = ET.SubElement(update, 'supported_databases', mysql=record['mysql'])
        if order(v) < order('1.0.6') and 'mariadb' in record:
            databases.set('mariadb', record['mariadb'])
        if record['security']:
            ET.SubElement(update, 'security').text = str(record['security'])
        if stage == 'stable':
            channels['stable'].append(update)
        channels['rc'].append(update)
    for name, tree in dict(channels, changelog=log).items():
        ET.indent(tree)
        ET.ElementTree(tree).write(out / (name+'.xml'), encoding='utf-8', xml_declaration=True)


def get(url):
    # Public requests only. No tokens forwarded to redirect destinations.
    with urllib.request.urlopen(url, timeout=40) as response:
        if not response.url.startswith('https://') or response.status != 200:
            raise ValueError(url)
        return response.read()


def published(release, fetch=get):
    version = release['tag_name'][1:]
    name = package(version)
    if (release['draft'] or not release['published_at'] or not release['immutable']
            or release['prerelease'] != preview(version) or not release['body'].strip()):
        raise ValueError(f'Invalid release v{version}')
    assets = {asset['name']: asset for asset in release['assets']}
    files = []
    for filename in [name, name+'.sha256']:
        url = f'{RELEASES}/download/v{version}/{filename}'
        asset = assets[filename]
        if asset['browser_download_url'] != url or asset['state'] != 'uploaded':
            raise ValueError(url)
        data = fetch(url)
        if 'sha256:' + hashlib.sha256(data).hexdigest() != asset['digest']:
            raise ValueError(f'GitHub digest mismatch for {filename}')
        files.append(data)
    return verify(version, *files)


def public_pages():
    page = 1
    while True:
        batch = json.loads(get(f'https://api.github.com/repos/{REPO}/releases?per_page=100&page={page}'))
        yield batch
        if len(batch) < 100:
            return
        page += 1


def releases(pages=None, verify_release=published):
    for batch in public_pages() if pages is None else pages:
        for release in batch:
            tag = release['tag_name']
            if not release['draft'] and tag.startswith('v') and FORMAT.fullmatch(tag[1:]) and order(tag[1:]) >= order('1.0.0-rc.1'):
                yield verify_release(release)


if __name__ == '__main__':
    # Optional paginated JSON from gh api --paginate --slurp. All assets still
    # use unauthenticated HTTPS and pass through the same digest checks.
    pages = json.loads(Path(sys.argv[2]).read_text(encoding='utf-8')) if len(sys.argv) == 3 else None
    records = list(releases(pages))
    versions = {r['version'] for r in records}
    if '1.0.0-rc.1' not in versions or len(records) != len(versions):
        raise SystemExit('Missing baseline release or duplicate release')
    write(Path(sys.argv[1]), records)
