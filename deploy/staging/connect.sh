#!/usr/bin/env bash
set -euo pipefail
umask 077

operation=${1:?operation is required}
release=${2:-}
case "$operation" in
    deploy)
        [[ "$release" =~ ^[0-9a-f]{40}$ ]]
        ;;
    rollback)
        [[ -z "$release" || "$release" =~ ^(legacy|[0-9a-f]{40})$ ]]
        ;;
    status)
        [[ -z "$release" ]]
        ;;
    *)
        exit 64
        ;;
esac

[[ -n "${STAGING_SSH_KEY:-}" ]]
work=$(mktemp -d)
trap 'rm -rf -- "$work"' EXIT
trap 'exit 1' HUP INT TERM
key="$work/id_ed25519"
known_hosts="$work/known_hosts"
printf '%s\n' "$STAGING_SSH_KEY" > "$key"
chmod 600 "$key"

# Do not trust a key returned by the network unless it matches the supplied
# staging ED25519 fingerprint.
ssh-keyscan -T 15 -p 65002 -t ed25519 77.37.37.6 > "$known_hosts"
expected='256 SHA256:EGsRpaZgbQd/K9bkyElAiLEkSw+3okuGhzM3DmdmAyA'
actual=$(ssh-keygen -lf "$known_hosts" -E sha256 | awk '{print $1, $2}')
[[ "$actual" == "$expected" ]]

exec ssh -i "$key" \
    -o BatchMode=yes \
    -o IdentitiesOnly=yes \
    -o StrictHostKeyChecking=yes \
    -o UserKnownHostsFile="$known_hosts" \
    -p 65002 u589795521@77.37.37.6 "$operation${release:+ $release}"
