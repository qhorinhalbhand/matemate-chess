#!/usr/bin/env bash
# Disposable GitHub runner only. No external database configuration.
set -euo pipefail
[[ "${GITHUB_ACTIONS:-}" == true ]]
case "$1" in
  6.2.2) sha=1866010a481cd5c089ab14c839849dcc345427343f0b372ad402a92a23ef6263 ;;
  *) exit 2 ;;
esac
site=$(mktemp -d)
curl -fLsS --retry 3 "https://github.com/joomla/joomla-cms/releases/download/$1/Joomla_$1-Stable-Full_Package.zip" -o "$site.zip"
echo "$sha  $site.zip" | sha256sum -c
unzip -q "$site.zip" -d "$site"
dbpass=$(openssl rand -hex 20)
case "$2" in
  mysql)
    sudo systemctl start mysql
    mysql -uroot -proot -e "CREATE DATABASE mmci; CREATE USER 'mmci'@'localhost' IDENTIFIED BY '$dbpass'; GRANT ALL ON mmci.* TO 'mmci'@'localhost';"
    mysql -uroot -proot -e 'SELECT VERSION()'
    dbhost=localhost ;;
  mariadb)
    docker run --detach --name mmdb -p 127.0.0.1:43306:3306 \
      -e MARIADB_RANDOM_ROOT_PASSWORD=1 -e MARIADB_DATABASE=mmci -e MARIADB_USER=mmci \
      -e MARIADB_PASSWORD="$dbpass" mariadb:11.4
    for attempt in {1..60}; do
      if docker exec mmdb healthcheck.sh --connect --innodb_initialized; then break; fi
      sleep 2
    done
    docker exec mmdb healthcheck.sh --connect --innodb_initialized
    dbhost=127.0.0.1:43306 ;;
  *) exit 2 ;;
esac
php "$site/installation/joomla.php" install --no-interaction --site-name=CI \
  --admin-user='Test User' --admin-username=ciuser --admin-email=ci@example.org \
  --admin-password="$(openssl rand -hex 20)" --db-type=mysqli --db-host="$dbhost" \
  --db-name=mmci --db-user=mmci --db-pass="$dbpass" --db-prefix=ci_
php "$site/cli/joomla.php" extension:install --path="$(realpath dist/*.zip)"
test -f "$site/media/com_matemate/images/branding/matemate-chess-icon.png"
for suite in matemate ratings rounds registration update-lock openings knockout team-ko strict club stable101; do
  MM_PROFILE_FILE="$site.player" php "tests/integration/joomla-$suite.php" "$site" --synthetic-local-test
done

# Use the component's direct URL on this ephemeral site, independent of SEF rewrites.
sed -i 's/public \$sef = true;/public $sef = false;/' "$site/configuration.php"
grep -Fq 'public $sef = false;' "$site/configuration.php"
php -S 127.0.0.1:18080 -t "$site" >"$site.server.log" 2>&1 &
server=$!
trap 'kill "$server"' EXIT
pid=$(cat "$site.player")
[[ "$pid" =~ ^[1-9][0-9]*$ ]]
curl -fsS --write-out "%{http_code} %{url_effective}\n" -o "$site.profile" --retry 4 --retry-connrefused "http://127.0.0.1:18080/index.php?option=com_matemate&view=player&id=$pid"
for marker in 'Tandem-ELO' 'Chess960-ELO' 'Local test openskill' 'Local test glicko2' 'class="mm-openskill"' 'class="mm-glicko2"' '<polyline' '<circle'; do
  grep -Fq "$marker" "$site.profile" || { echo "Missing profile element $marker"; grep -oE '<(title|h[123]|div class="matemate-empty")>[^<]{0,100}' "$site.profile" || true; exit 1; }
done
