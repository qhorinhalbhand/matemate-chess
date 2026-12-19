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
case "$2" in
  mysql)
    sudo systemctl start mysql
    mysql -uroot -proot -e "CREATE DATABASE $dbname; CREATE USER '$dbname'@'localhost' IDENTIFIED BY '$dbpass'; GRANT ALL ON $dbname.* TO '$dbname'@'localhost';"
    mysql -uroot -proot -e 'SELECT VERSION()'
    dbhost=localhost ;;
  mariadb)
    docker run --rm --detach --name mmdb -p 127.0.0.1:43306:3306 \
      -e MARIADB_RANDOM_ROOT_PASSWORD=1 -e MARIADB_DATABASE="$dbname" -e MARIADB_USER="$dbname" \
      -e MARIADB_PASSWORD="$dbpass" mariadb:11.4
    for attempt in {1..60}; do
      if docker exec mmdb healthcheck.sh --connect --innodb_initialized; then break; fi
      sleep 2
    done
    docker exec mmdb healthcheck.sh --connect --innodb_initialized
    dbhost=127.0.0.1:43306 ;;
  *) exit 2 ;;
esac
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
for suite in matemate ratings rounds registration update-lock openings knockout team-ko strict club stable101; do
  MM_PROFILE_FILE="$site.player" php "tests/integration/joomla-$suite.php" "$site" --synthetic-local-test
done

# Use the component's direct URL on this ephemeral site, independent of SEF rewrites.
sed -i 's/public \$sef = true;/public $sef = false;/' "$site/configuration.php"
grep -Fq 'public $sef = false;' "$site/configuration.php"
# Pin the site root for assets on the standalone loopback PHP server.
sed -i "s|public .*live_site = '';|public \$live_site = 'http://127.0.0.1:18080';|" "$site/configuration.php"
grep -Fq "public \$live_site = 'http://127.0.0.1:18080';" "$site/configuration.php"
php -S 127.0.0.1:18080 -t "$site" >"$site.server.log" 2>&1 &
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
check_web_log "$site.server.log"
php tests/integration/platform-ci.php "$site" "$1" "$2" verify
kill "$server"
wait "$server" || true
trap - EXIT

install_core "$upgrade" up_
php tests/integration/platform-ci.php "$upgrade" "$1" "$2" disable
curl -fsSL --retry 3 https://github.com/qhorinhalbhand/matemate-chess/releases/download/v1.0.5/MateMate_Chess_1.0.5.zip -o "$upgrade.zip"
echo "636ebb32e16a0794556ff5a98cdadbae3ebd268014e666f850419efdf435f600  $upgrade.zip" | sha256sum -c
php "$upgrade/cli/joomla.php" extension:install --path="$upgrade.zip"
for suite in matemate ratings openings; do
  php "tests/integration/joomla-$suite.php" "$upgrade" --synthetic-local-test
done
php tests/integration/platform-ci.php "$upgrade" "$1" "$2" snapshot > "$upgrade.before"
sed -i 's/public \$sef = true;/public $sef = false;/' "$upgrade/configuration.php"
php -S 127.0.0.1:18081 -t "$upgrade" >"$upgrade.server.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
MM_QA_FROM=1.0.5 python tests/integration/upgrade-browser.py http://127.0.0.1:18081 dist/*.zip --synthetic-local-test
check_web_log "$upgrade.server.log"
php tests/integration/platform-ci.php "$upgrade" "$1" "$2" snapshot > "$upgrade.after"
diff -u "$upgrade.before" "$upgrade.after"
php tests/integration/platform-ci.php "$upgrade" "$1" "$2" verify
echo "Upgrade verified with unchanged MateMate data"
if [[ "$2" == mariadb ]]; then docker stop mmdb; fi
