#!/usr/bin/env bash
set -euo pipefail
umask 022

DEPLOY_ROOT="$HOME/remote_qbx_staging/deploy-managed"
DEPLOY_HEALTH_CHECK="$DEPLOY_ROOT/bin/health.sh"
WEB_ROOT="$HOME/domains/remote.qubyxtest.xyz/public_html"
export DEPLOY_ROOT
# shellcheck source=releases.sh
source "$DEPLOY_ROOT/bin/releases.sh"

read -r operation requested extra <<< "${SSH_ORIGINAL_COMMAND:-}"
[[ -z "$extra" ]] || exit 64
exec 9>"$DEPLOY_ROOT/deploy.lock"
flock --timeout 120 9

if [[ "$operation" == status && -z "$requested" ]]; then
    current_release
    exit
fi

if [[ "$operation" == rollback ]]; then
    release=${requested:-$(sed -n '2p' "$DEPLOY_ROOT/retained")}
    valid_release "$release" && grep -Fxq "$release" "$DEPLOY_ROOT/retained"
    activate_release "$release"
    record_release "$release"
    printf 'Staging rolled back to %s.\n' "$release"
    exit
fi

[[ "$operation" == deploy && "$requested" =~ ^[0-9a-f]{40}$ ]] || exit 64
release=$requested
current=$(current_release)
if [[ "$release" == "$current" ]]; then
    "$DEPLOY_HEALTH_CHECK" "$release"
    printf 'Staging already runs %s.\n' "$release"
    exit
fi
if grep -Fxq "$release" "$DEPLOY_ROOT/retained"; then
    activate_release "$release"
    record_release "$release"
    exit
fi

scratch=$(mktemp -d "$DEPLOY_ROOT/incoming/release.XXXXXXXX")
trap 'rm -rf -- "$scratch"' EXIT
trap 'exit 1' HUP INT TERM
mkdir "$scratch/package"
tar -xzf - --no-same-owner --no-same-permissions -C "$scratch/package"
package="$scratch/package"
[[ -f "$package/artisan" && -f "$package/vendor/autoload.php" && -f "$package/public/build/manifest.json" ]]

target="$DEPLOY_ROOT/releases/$release"
previous="$DEPLOY_ROOT/releases/$current"
mkdir "$scratch/assembled"
rsync -a --no-times --omit-dir-times --checksum --link-dest="$(realpath "$previous")" \
    --exclude='/.env' --exclude='/storage' --exclude='/bootstrap/cache' \
    "$package/" "$scratch/assembled/"
assembled="$scratch/assembled"
ln -s "$DEPLOY_ROOT/shared/env" "$assembled/.env"
ln -s "$DEPLOY_ROOT/shared/storage" "$assembled/storage"
mkdir "$assembled/bootstrap/cache" "$assembled/exposed"

for path in assets/images/profile-images storage favicon logo site_logo firmware updates; do
    mkdir -p "$assembled/public/$(dirname "$path")"
    rm -rf -- "$assembled/public/$path"
    ln -s "$WEB_ROOT/$path" "$assembled/public/$path"
done

# Only static application files are exposed by the web-server rewrite.
asset_list="$scratch/public-assets"
find "$assembled/public" -type f -print0 > "$asset_list"
while IFS= read -r -d '' path; do
    relative=${path#"$assembled/public/"}
    [[ "$relative" =~ ^(assets|images|css|js|vendor)/[a-zA-Z0-9._/-]+\.(js|mjs|css|png|jpg|jpeg|gif|webp|svg|ico|woff|woff2|ttf|map)$ ]] || continue
    [[ "$relative" != */.* ]] || continue
    mkdir -p "$assembled/exposed/$(dirname "$relative")"
    ln -- "$path" "$assembled/exposed/$relative"
done < "$asset_list"

mv -- "$assembled/public/build" "$assembled/vite-build"
mkdir "$assembled/public/build"
ln -s "$DEPLOY_ROOT/builds" "$assembled/public/build/releases"
# An earlier failed deployment of this same commit can be retried.
if [[ -d "$target" && ! -L "$target" ]]; then rm -rf -- "$target"; fi
mv -- "$assembled" "$target"
build="$DEPLOY_ROOT/builds/$release"
rm -rf -- "$build"
mkdir "$build"
# The web server follows the first shared-build symlink but does not serve a
# second symlink inside it. Hard links retain the build without duplicating it.
cp -al -- "$target/vite-build/." "$build/"
(cd "$target" && php artisan package:discover --no-ansi >/dev/null)

backup="$DEPLOY_ROOT/backups/pre-$release-$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
"$DEPLOY_ROOT/bin/backup-db.sh" "$target" "$backup"
if [[ -f "$backup" ]]; then
    (cd "$target" && php artisan migrate --force --no-ansi)
fi

activate_release "$release"
record_release "$release"
for build in "$DEPLOY_ROOT"/builds/*; do
    [[ -d "$build" && ! -L "$build" && "${build##*/}" =~ ^[0-9a-f]{40}$ ]] || continue
    if ! grep -Fxq "${build##*/}" "$DEPLOY_ROOT/retained"; then
        rm -rf -- "$build"
    fi
done
backup_list="$scratch/old-backups"
find "$DEPLOY_ROOT/backups" -maxdepth 1 -type f -name 'pre-*.sql.gz' -printf '%T@ %f\n' |
    sort -rn | awk 'NR > 2 {print $2}' > "$backup_list"
while IFS= read -r old; do
    [[ "$old" =~ ^pre-[0-9a-f]{40}-[0-9]{8}T[0-9]{6}Z\.sql\.gz$ ]] && rm -f -- "$DEPLOY_ROOT/backups/$old"
done < "$backup_list"
printf 'Staging is serving %s.\n' "$release"
