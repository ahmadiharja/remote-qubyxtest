#!/usr/bin/env bash
set -euo pipefail
umask 077

release_path=$1
backup=$2
mode=${3:-pending}
directory=$(dirname "$backup")
input=$(mktemp "$directory/.db-config.XXXXXXXX")
client=$(mktemp "$directory/.db-client.XXXXXXXX")
archive=$(mktemp "$directory/.db-dump.XXXXXXXX")
trap 'rm -f -- "$input" "$client" "$archive"' EXIT
trap 'exit 1' HUP INT TERM

php "$(dirname "$0")/database-config.php" "$release_path" > "$input"
{
    read -r pending
    read -r database
    [[ "$pending" =~ ^[0-9]+$ && "$database" =~ ^[a-zA-Z0-9_]+$ ]]
    cat > "$client"
} < "$input"
if [[ "$pending" == 0 && "$mode" != always ]]; then
    printf '%s\n' 'No pending database migrations.'
    exit 0
fi

[[ ! -e "$backup" ]]
if ! mariadb-dump --defaults-extra-file="$client" --no-tablespaces --single-transaction \
    --quick --skip-lock-tables --hex-blob "$database" 2>/dev/null | gzip -c > "$archive"; then
    printf '%s\n' 'Could not back up the staging database.' >&2
    exit 1
fi
gzip -t "$archive"
[[ -s "$archive" ]]
mv -- "$archive" "$backup"
printf 'Verified compressed database backup (%s bytes).\n' "$(stat -c %s "$backup")"
