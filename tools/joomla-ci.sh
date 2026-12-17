#!/usr/bin/env bash
# Disposable GitHub runner only. No external database configuration.
set -euo pipefail
[[ "${GITHUB_ACTIONS:-}" == true ]]
case "$1" in
  5.4.7) sha=f7340a93d03b2b9d13191ab82cb2e08bfca882315998f55ce56a8ebb4309da8f ;;
  6.2.2) sha=1866010a481cd5c089ab14c839849dcc345427343f0b372ad402a92a23ef6263 ;;
  *) exit 2 ;;
esac
site=$(mktemp -d)
curl -fLsS --retry 3 "https://github.com/joomla/joomla-cms/releases/download/$1/Joomla_$1-Stable-Full_Package.zip" -o "$site.zip"
echo "$sha  $site.zip" | sha256sum -c
unzip -q "$site.zip" -d "$site"
sudo systemctl start mysql
dbpass=$(openssl rand -hex 20)
mysql -uroot -proot -e "CREATE DATABASE mmci; CREATE USER 'mmci'@'localhost' IDENTIFIED BY '$dbpass'; GRANT ALL ON mmci.* TO 'mmci'@'localhost';"
php "$site/installation/joomla.php" install --no-interaction --site-name=CI \
  --admin-user='Test User' --admin-username=ciuser --admin-email=ci@example.org \
  --admin-password="$(openssl rand -hex 20)" --db-type=mysqli --db-host=localhost \
  --db-name=mmci --db-user=mmci --db-pass="$dbpass" --db-prefix=ci_
php "$site/cli/joomla.php" extension:install --path="$(realpath dist/*.zip)"
test -f "$site/media/com_matemate/images/branding/matemate-chess-icon.png"
for suite in matemate ratings rounds registration update-lock openings knockout team-ko strict club stable101; do
  php "tests/integration/joomla-$suite.php" "$site" --synthetic-local-test
done
