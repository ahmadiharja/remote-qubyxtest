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

if [[ -z "${STAGING_SSH_KEY:-}" ]]; then
    echo 'The staging SSH key is not configured.' >&2
    exit 78
fi
work=$(mktemp -d)
trap 'rm -rf -- "$work"' EXIT
trap 'exit 1' HUP INT TERM
key="$work/id_ed25519"
known_hosts="$work/known_hosts"
printf '%s\n' "$STAGING_SSH_KEY" > "$key"
unset STAGING_SSH_KEY
chmod 600 "$key"

# Staging public host key, verified against the existing pin
# SHA256:EGsRpaZgbQd/K9bkyElAiLEkSw+3okuGhzM3DmdmAyA. Verify rotations out of band.
# Avoid a separate, one-shot keyscan connection before streaming the release.
printf '%s\n' '[77.37.37.6]:65002 ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIEleuLwueXlEapklIoUaF3YOK8qQTaCjlv3SGliOXy4e' > "$known_hosts"

# Only retry opening a connection. Never replay an in-flight release or rollback.
# Keep the shell alive so its EXIT trap removes the key on success and failure.
ssh -i "$key" \
    -o BatchMode=yes \
    -o IdentitiesOnly=yes \
    -o ConnectTimeout=15 \
    -o ConnectionAttempts=3 \
    -o ServerAliveInterval=15 \
    -o ServerAliveCountMax=4 \
    -o HostKeyAlgorithms=ssh-ed25519 \
    -o GlobalKnownHostsFile=/dev/null \
    -o StrictHostKeyChecking=yes \
    -o UserKnownHostsFile="$known_hosts" \
    -p 65002 u589795521@77.37.37.6 "$operation${release:+ $release}"
