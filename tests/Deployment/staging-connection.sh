#!/usr/bin/env bash
# Exercise the actual staging client offline. No network or repository secrets.
set -euo pipefail
umask 077
cd "$(dirname "$0")/../.."

export sandbox
sandbox=$(mktemp -d)
trap 'rm -rf -- "$sandbox"' EXIT
mkdir "$sandbox/bin" "$sandbox/tmp"
export TMPDIR="$sandbox/tmp" PATH="$sandbox/bin:$PATH"
unset STAGING_SSH_KEY
ssh-keygen -q -t ed25519 -N '' -f "$sandbox/test-key"
printf '\037\213\010\000a\r\nb\000\377' > "$sandbox/archive"

cat > "$sandbox/bin/ssh-keyscan" <<'STUB'
#!/usr/bin/env bash
touch "$sandbox/scanned"
exit 1
STUB
cat > "$sandbox/bin/ssh" <<'STUB'
#!/usr/bin/env bash
set -euo pipefail
printf '%s\n' "$@" > "$sandbox/args"
while (( $# > 1 )); do
    case "$1" in
        -i) key=$2; shift ;;
        UserKnownHostsFile=*) hosts=${1#*=} ;;
    esac
    shift
done
[[ "$(cat "$key")" == "$(cat "$sandbox/test-key")" ]]
fingerprint=$(ssh-keygen -lf "$hosts" -E sha256 | awk '{print $2}')
[[ "$fingerprint" == 'SHA256:EGsRpaZgbQd/K9bkyElAiLEkSw+3okuGhzM3DmdmAyA' ]]
printf '%s\n' "$1" > "$sandbox/command"
if [[ -n "${SSH_TEST_ERROR:-}" ]]; then
    echo "$SSH_TEST_ERROR" >&2
    exit 255
fi
cat > "$sandbox/received"
exit "${SSH_TEST_EXIT:-0}"
STUB
chmod +x "$sandbox/bin/ssh" "$sandbox/bin/ssh-keyscan"

fail() { echo "staging connection test: $*" >&2; exit 1; }
run_client() {
    rm -f "$sandbox/args" "$sandbox/command" "$sandbox/received"
    result=0
    bash deploy/staging/connect.sh "$@" 2>"$sandbox/stderr" || result=$?
    [[ ! -e "$sandbox/scanned" ]] || fail "unexpected host key scan"
    [[ -z "$(find "$TMPDIR" -mindepth 1 -print -quit)" ]] || fail "temporary files left after $1"
}
reject() {
    run_client "$@" </dev/null
    [[ $result != 0 && ! -e "$sandbox/args" ]] || fail "expected rejection before SSH for $1"
}

release=0123456789abcdef0123456789abcdef01234567
reject deploy "$release" # Missing credential.
export STAGING_SSH_KEY
STAGING_SSH_KEY=$(cat "$sandbox/test-key")
reject unknown
reject deploy '../bad-release'
reject rollback 'legacy;status'
reject status "$release"

run_client status </dev/null
[[ $result == 0 && "$(cat "$sandbox/command")" == status ]] || fail "status request failed"
for option in BatchMode=yes IdentitiesOnly=yes StrictHostKeyChecking=yes; do
    grep -Fxq "$option" "$sandbox/args" || fail "missing $option"
done
grep -Eq '^ConnectTimeout=[1-9][0-9]*$' "$sandbox/args" || fail "missing connect timeout"

for expected in 0 255; do
    SSH_TEST_EXIT=$expected run_client deploy "$release" < "$sandbox/archive"
    [[ $result == "$expected" ]] || fail "expected SSH exit $expected, got $result"
    [[ "$(cat "$sandbox/command")" == "deploy $release" ]] || fail "wrong deploy command"
    cmp "$sandbox/archive" "$sandbox/received" || fail "release bytes changed"
done

# Only a failed TCP connection can request a second runner. Never replay a
# remote command if verification failed or a stream was already in progress.
mkdir -p "$sandbox/job/deploy/staging"
cp deploy/staging/{deliver,connect}.sh "$sandbox/job/deploy/staging/"
cd "$sandbox/job"
cp "$sandbox/archive" remoteqa-release.tar.gz
export GITHUB_OUTPUT="$sandbox/outputs" GITHUB_SHA="$release"
deliver() {
    : > "$GITHUB_OUTPUT"
    result=0
    ALLOW_FRESH_RUNNER=$1 SSH_TEST_ERROR=$2 bash deploy/staging/deliver.sh > "$sandbox/log" 2>&1 || result=$?
}
timeout='ssh: connect to host 77.37.37.6 port 65002: Connection timed out'
deliver true "$timeout"$'\r'
[[ $result == 0 && "$(cat "$GITHUB_OUTPUT")" == retry_connection=true ]] || fail "OpenSSH CRLF timeout was missed"
deliver true "$timeout"
[[ $result == 0 && "$(cat "$GITHUB_OUTPUT")" == retry_connection=true ]] || fail "timeout did not request a fresh runner"
deliver false "$timeout"
[[ $result == 255 && ! -s "$GITHUB_OUTPUT" ]] || fail "unbounded retry"
for message in 'Host key verification failed.' 'Permission denied (publickey).' 'Broken pipe' "$timeout"$'\r\nBroken pipe'; do
    deliver true "$message"
    [[ $result == 255 && ! -s "$GITHUB_OUTPUT" ]] || fail "unsafe retry after $message"
done
deliver true ''
[[ $result == 0 && ! -s "$GITHUB_OUTPUT" ]] || fail "unexpected retry on success"
cmp "$sandbox/archive" "$sandbox/received" || fail "delivery changed release bytes"
echo "Staging connection tests passed."
