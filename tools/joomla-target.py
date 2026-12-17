"""Only emit validated, stable Joomla 6 identifiers to the runner environment."""
import json
from pathlib import Path
import re
import sys

releases = json.loads(Path(sys.argv[1]).read_bytes())
stable = {tuple(map(int, r['tag_name'].split('.'))): r for r in releases
          if not r['draft'] and not r['prerelease'] and re.fullmatch(r'6\.\d+\.\d+', r['tag_name'], re.ASCII)}
if not stable or max(stable) < (6, 2, 2):
    raise SystemExit('No current stable Joomla 6 release found')
release = stable[max(stable)]
version = release['tag_name']
archive = f'Joomla_{version}-Stable-Full_Package.zip'
asset, = [a for a in release['assets'] if a['name'] == archive]
digest = asset['digest']
if not re.fullmatch('sha256:[a-f0-9]{64}', digest or ''):
    raise SystemExit('Missing official Joomla digest')
print(f'LATEST_JOOMLA={version}')
print(f'JOOMLA_SHA={digest[7:]}')
