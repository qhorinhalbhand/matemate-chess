#!/usr/bin/env bash
# Disposable GitHub runner only. No external database configuration.
set -euo pipefail
[[ "${GITHUB_ACTIONS:-}" == true ]]
case "$1" in
  6.2.2) sha=1866010a481cd5c089ab14c839849dcc345427343f0b372ad402a92a23ef6263 ;;
  *) [[ "$1" =~ ^6\.[0-9]+\.[0-9]+$ && "$3" =~ ^[0-9a-f]{64}$ ]] || exit 2
     sha=$3 ;;
esac
site=$(mktemp -d)
curl -fLsS --retry 3 "https://github.com/joomla/joomla-cms/releases/download/$1/Joomla_$1-Stable-Full_Package.zip" -o "$site.zip"
echo "$sha  $site.zip" | sha256sum -c
unzip -q "$site.zip" -d "$site"
upgrade=$(mktemp -d)
unzip -q "$site.zip" -d "$upgrade"
dbpass=$(openssl rand -hex 20)
dbname="mmci${1//./}"
[[ "$2" == mysql ]]
sudo systemctl start mysql
mysql -uroot -proot -e "CREATE DATABASE $dbname; CREATE USER '$dbname'@'localhost' IDENTIFIED BY '$dbpass'; GRANT ALL ON $dbname.* TO '$dbname'@'localhost';"
mysql -uroot -proot -e 'SELECT VERSION()'
dbhost=localhost
export MM_QA_USER=ciuser MM_QA_PASSWORD="$(openssl rand -hex 20)"
echo "::add-mask::$MM_QA_PASSWORD"
install_core() {
  php "$1/installation/joomla.php" install --no-interaction --site-name=CI \
  --admin-user='Test User' --admin-username=ciuser --admin-email=ci@example.org \
  --admin-password="$MM_QA_PASSWORD" --db-type=mysqli --db-host="$dbhost" \
  --db-name="$dbname" --db-user="$dbname" --db-pass="$dbpass" --db-prefix="$2"
}
install_core "$site" ci_
php tests/integration/platform-ci.php "$site" "$1" "$2" disable
php "$site/cli/joomla.php" extension:install --path="$(realpath dist/*.zip)"
test -f "$site/media/com_matemate/images/branding/matemate-chess-icon.png"
for suite in matemate ratings rounds registration update-lock openings knockout ko112 phase112 team-ko strict club stable101 venues chess107; do
  MM_PHASE_FILE="$site.phase" MM_PROFILE_FILE="$site.player" php "tests/integration/joomla-$suite.php" "$site" --synthetic-local-test
done

python tests/integration/concurrent-writes.py "$site" --synthetic-local-test
# Use the component's direct URL on this ephemeral site, independent of SEF rewrites.
sed -i 's/public \$sef = true;/public $sef = false;/' "$site/configuration.php"
grep -Fq 'public $sef = false;' "$site/configuration.php"
# Pin the site root for assets on the standalone loopback PHP server.
sed -i "s|public .*live_site = '';|public \$live_site = 'http://127.0.0.1:18080';|" "$site/configuration.php"
grep -Fq "public \$live_site = 'http://127.0.0.1:18080';" "$site/configuration.php"
php -d upload_max_filesize=16M -d post_max_size=32M -S 127.0.0.1:18080 -t "$site" >"$site.server.log" 2>&1 &
server=$!
trap 'kill "$server"' EXIT
pid=$(cat "$site.player")
[[ "$pid" =~ ^[1-9][0-9]*$ ]]
curl -fsS --write-out "%{http_code} %{url_effective}\n" -o "$site.profile" --retry 4 --retry-connrefused "http://127.0.0.1:18080/index.php?option=com_matemate&view=player&id=$pid"
for marker in 'Tandem-ELO' 'Chess960-ELO' 'Local test openskill' 'Local test glicko2' 'class="mm-openskill"' 'class="mm-glicko2"' '<polyline' '<circle'; do
  grep -Fq "$marker" "$site.profile" || { echo "Missing profile element $marker"; grep -oE '<(title|h[123]|div class="matemate-empty")>[^<]{0,100}' "$site.profile" || true; exit 1; }
done

check_web_log() {
  if grep -Eiq '(PHP )?(Deprecated|Warning|Fatal error|Parse error):' "$1"; then
    echo "Unexpected PHP diagnostic in Joomla HTTP run" >&2
    grep -Ei '(Deprecated|Warning|Fatal error|Parse error):' "$1" | sed -E 's/\?.*$//;s/^.*PHP (Deprecated|Warning|Fatal error|Parse error):/\1:/' | sort -u | cut -c1-240 | head -10 >&2
    exit 1
  fi
}
php tests/integration/joomla-filters.php "$site" --synthetic-local-test > "$site.filters"
python tests/integration/filters-browser.py http://127.0.0.1:18080 "$site.filters"
python tests/integration/masters-browser.py http://127.0.0.1:18080 "$site"
python tests/integration/calendar-browser.py http://127.0.0.1:18080
python tests/integration/calendar116.py http://127.0.0.1:18080
python tests/integration/tournament-browser.py http://127.0.0.1:18080
python tests/integration/squads-browser.py http://127.0.0.1:18080 "$site"
php tests/integration/squad-restore.php "$site" --synthetic-local-test
python tests/integration/desk-browser.py http://127.0.0.1:18080
python tests/integration/player112-browser.py http://127.0.0.1:18080 --synthetic-local-test
python tests/integration/groups112-browser.py http://127.0.0.1:18080 "$(cat "$site.phase")"
read -r assigned foreign < <(php tests/integration/rights-site.php "$site" --synthetic-local-test | tail -1)
for helper in helper110a helper110b; do
  php "$site/cli/joomla.php" user:add --no-interaction --username="$helper" --name="$helper" --password="$MM_QA_PASSWORD" --email="$helper@example.org" --usergroup=Turnierleiter
done
python tests/integration/rights-browser.py "$assigned" "$foreign"
python tests/integration/role-scenarios.py "$site"
python tests/integration/member-rights117.py "$site"
python tests/integration/calendar118.py http://127.0.0.1:18080 "$site"
[[ $(mysql -uroot -proot "$dbname" -N -e "SELECT result FROM ci_matemate_single_games WHERE tournament_id=$assigned") == white ]]
check_web_log "$site.server.log"
php tests/integration/platform-ci.php "$site" "$1" "$2" verify
kill "$server"
wait "$server" || true
trap - EXIT

# Only the published production version is a mandatory upgrade base.
for scenario in 1.1.0; do
  base=$scenario
  port=18081
  prefix=up_
  checksum=abfb2c4873ecbef95a0fc202ff7b3661e42157869cbff64b8494270508e672bb
  install_core "$upgrade" "$prefix"
  php tests/integration/platform-ci.php "$upgrade" "$1" "$2" disable
  curl -fsSL --retry 3 "https://github.com/qhorinhalbhand/matemate-chess/releases/download/v$base/MateMate_Chess_$base.zip" -o "$upgrade.zip"
  echo "$checksum  $upgrade.zip" | sha256sum -c
  php "$upgrade/cli/joomla.php" extension:install --path="$upgrade.zip"
  cp "$upgrade.zip" "$site.$base.base.zip"
  for suite in matemate ratings openings team-ko; do
    php "tests/integration/joomla-$suite.php" "$upgrade" --synthetic-local-test
  done
  php tests/integration/platform-ci.php "$upgrade" "$1" "$2" snapshot > "$upgrade.before"
  sed -i 's/public \$sef = true;/public $sef = false;/' "$upgrade/configuration.php"
  php -d upload_max_filesize=16M -d post_max_size=32M -S 127.0.0.1:$port -t "$upgrade" >"$upgrade.server.log" 2>&1 &
  server=$!
  trap 'kill "$server" 2>/dev/null || true' EXIT
  sleep 1
  kill -0 "$server"
  MM_QA_FROM="$base" python tests/integration/upgrade-browser.py http://127.0.0.1:$port dist/*.zip --synthetic-local-test
  kill "$server"
  wait "$server" || true
  trap - EXIT
  check_web_log "$upgrade.server.log"
  php tests/integration/platform-ci.php "$upgrade" "$1" "$2" compare > "$upgrade.after"
  diff -u "$upgrade.before" "$upgrade.after"
  php tests/integration/platform-ci.php "$upgrade" "$1" "$2" verify
  php tests/integration/joomla-venues.php "$upgrade" --synthetic-local-test
  php tests/integration/platform-ci.php "$site" "$1" "$2" schema > "$site.schema"
  php tests/integration/platform-ci.php "$upgrade" "$1" "$2" schema > "$upgrade.schema"
  diff -u "$site.schema" "$upgrade.schema"
  echo "PASS fresh and upgraded schemas match"
  echo "Upgrade from $base verified with unchanged MateMate data"
done

# Fresh install and exact package repair. Require a new postflight receipt.
chain=$(mktemp -d)
unzip -q "$site.zip" -d "$chain"
install_core "$chain" chain_
php tests/integration/platform-ci.php "$chain" "$1" "$2" disable
php "$chain/cli/joomla.php" extension:install --path="$(realpath dist/*.zip)"
php tests/integration/platform-ci.php "$chain" "$1" "$2" verify
sed -i 's/public \$sef = true;/public $sef = false;/' "$chain/configuration.php"
sed -i "s|public .*live_site = '';|public \$live_site = 'http://127.0.0.1:$port';|" "$chain/configuration.php"
php -d upload_max_filesize=16M -d post_max_size=32M -S 127.0.0.1:$port -t "$chain" >"$chain.server.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
receipt="$chain/administrator/components/com_matemate/package.sha256"
test -s "$receipt"
touch -d '2001-01-01' "$receipt"
php tests/integration/platform-ci.php "$chain" "$1" "$2" snapshot > "$chain.before"
MM_QA_FROM="$(jq -r .version com_matemate/release.json)" MM_QA_REPAIR=1 MM_QA_EMPTY=1 python tests/integration/upgrade-browser.py http://127.0.0.1:$port dist/*.zip --synthetic-local-test
test "$(stat -c %Y "$receipt")" -gt 1000000000
php tests/integration/platform-ci.php "$chain" "$1" "$2" compare > "$chain.after"
diff -u "$chain.before" "$chain.after"
for account in role7qa projectorqa; do
  php "$chain/cli/joomla.php" user:add -n --username="$account" --name="$account" --password="$MM_QA_PASSWORD" --email="$account@example.org" --usergroup=Registered
done
php tests/integration/rc5-users.php "$chain" --synthetic-local-test
python tests/integration/screen115-browser.py "http://127.0.0.1:$port"
opening=$(php tests/integration/opening116-seed.php "$chain" --synthetic-local-test)
python tests/integration/opening116-browser.py "http://127.0.0.1:$port" "$opening"
php tests/integration/plan116.php "$chain" --synthetic-local-test
php tests/integration/restore115.php "$chain" --synthetic-local-test
kill "$server"
wait "$server" || true
trap - EXIT
check_web_log "$chain.server.log"

# A component uninstall must retain club data on this disposable site.
php tests/integration/platform-ci.php "$chain" "$1" "$2" snapshot > "$chain.keep"
cid=$(mysql -uroot -proot "$dbname" -N -e "SELECT extension_id FROM chain_extensions WHERE element='com_matemate' AND type='component'")
[[ "$cid" =~ ^[0-9]+$ ]]
php "$chain/cli/joomla.php" extension:remove "$cid" --no-interaction
[[ ! -e "$chain/administrator/components/com_matemate/matemate.xml" ]]
php tests/integration/platform-ci.php "$chain" "$1" "$2" compare > "$chain.retained"
diff -u "$chain.keep" "$chain.retained"
echo "PASS uninstall retained component data"
