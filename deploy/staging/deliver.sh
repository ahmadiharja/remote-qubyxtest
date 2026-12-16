#!/usr/bin/env bash
set -euo pipefail

# Only a TCP connection failure before SSH starts can move this deployment to
# another runner. Authentication, host verification and remote errors fail here.
log=$(mktemp)
trap 'rm -f -- "$log"' EXIT
export LC_ALL=C
if bash deploy/staging/connect.sh deploy "$GITHUB_SHA" < remoteqa-release.tar.gz 2>"$log"; then
    cat "$log" >&2
    exit 0
else
    status=$?
fi
cat "$log" >&2
# OpenSSH writes CRLF even on Linux. Match the entire diagnostic so a second
# error or a message from a running remote command cannot trigger a retry.
diagnostic=$(tr -d '\r' < "$log")
unreachable='^ssh: connect to host 77\.37\.37\.6 port 65002: (Connection timed out|Network is unreachable|No route to host|Connection refused)$'
if [[ "$status" == 255 && "${ALLOW_FRESH_RUNNER:-false}" == true ]] &&
   [[ "$diagnostic" =~ $unreachable ]]; then
    echo '::warning::Staging was unreachable before transfer. Retrying on a fresh runner.'
    echo 'retry_connection=true' >> "$GITHUB_OUTPUT"
    exit 0
fi
exit "$status"
