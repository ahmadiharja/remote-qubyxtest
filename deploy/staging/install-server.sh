#!/usr/bin/env bash
set -euo pipefail
umask 022

source_dir=$(cd "$(dirname "$0")" && pwd)
DEPLOY_ROOT="$HOME/remote_qbx_staging/deploy-managed"
DEPLOY_HEALTH_CHECK="$DEPLOY_ROOT/bin/health.sh"
web="$HOME/domains/remote.qubyxtest.xyz/public_html"
legacy="$HOME/remote_qbx_staging/releases/policy-four-fixes-20261101"
export DEPLOY_ROOT

[[ ! -e "$DEPLOY_ROOT" && ! -e "$web/build/releases" && ! -L "$web/build/releases" ]]
[[ ! -e "$web/release-assets" && ! -L "$web/release-assets" ]]
grep -Fq "\$basePath = '$legacy';" "$web/index.php"
grep -Fxq '    RewriteEngine On' "$web/.htaccess"

mkdir -m 0755 "$DEPLOY_ROOT"
mkdir "$DEPLOY_ROOT"/{bin,releases,builds,shared}
mkdir -m 0700 "$DEPLOY_ROOT"/{incoming,backups}
install -m 0755 "$source_dir"/{server,health,backup-db,releases}.sh "$DEPLOY_ROOT/bin/"
install -m 0644 "$source_dir/database-config.php" "$DEPLOY_ROOT/bin/"
install -m 0600 "$web/index.php" "$DEPLOY_ROOT/backups/legacy-index.php"
install -m 0600 "$web/.htaccess" "$DEPLOY_ROOT/backups/legacy-htaccess"
ln -s "$legacy" "$DEPLOY_ROOT/releases/legacy"
ln -s "$legacy/.env" "$DEPLOY_ROOT/shared/env"
ln -s "$(realpath "$legacy/storage")" "$DEPLOY_ROOT/shared/storage"
# shellcheck source=releases.sh
source "$DEPLOY_ROOT/bin/releases.sh"
set_current_release legacy
record_release legacy

new_index=$(mktemp "$web/.staging-index.XXXXXXXX")
new_rules=$(mktemp "$web/.staging-rules.XXXXXXXX")
probe="$DEPLOY_ROOT/builds/staging-install-probe.txt"
success=false
restore() {
    rm -f -- "$new_index" "$new_rules" "$probe"
    if [[ "$success" == false ]]; then
        install -m 0644 "$DEPLOY_ROOT/backups/legacy-index.php" "$new_index"
        install -m 0644 "$DEPLOY_ROOT/backups/legacy-htaccess" "$new_rules"
        mv -fT "$new_index" "$web/index.php"
        mv -fT "$new_rules" "$web/.htaccess"
        rm -f -- "$web/build/releases" "$web/release-assets"
    fi
}
trap restore EXIT
trap 'exit 1' HUP INT TERM

install -m 0644 "$source_dir/web-entry.php" "$new_index"
php -l "$new_index" >/dev/null
awk '
    {print}
    /^    RewriteEngine On$/ {
        print ""
        print "    # Managed release assets. Uploads remain in the existing public directories."
        print "    RewriteCond %{DOCUMENT_ROOT}/release-assets%{REQUEST_URI} -f"
        print "    RewriteRule ^((assets|images|css|js|vendor)/[a-zA-Z0-9._/-]+)$ release-assets/$1 [L]"
    }
' "$web/.htaccess" > "$new_rules"
chmod 644 "$new_rules"
ln -s "$DEPLOY_ROOT/builds" "$web/build/releases"
ln -s "$DEPLOY_ROOT/current/exposed" "$web/release-assets"
marker=$(date -u +%s)-$RANDOM
printf '%s' "$marker" > "$probe"
[[ "$(curl --fail --silent --show-error --max-time 15 \
    "https://remote.qubyxtest.xyz/build/releases/staging-install-probe.txt?$marker")" == "$marker" ]]
mv -fT "$new_rules" "$web/.htaccess"
mv -fT "$new_index" "$web/index.php"
"$DEPLOY_HEALTH_CHECK" legacy
success=true
printf '%s\n' 'Staging release switch installed and verified on the existing release.'
