#!/usr/bin/env bash
set -euo pipefail

site=https://remote.qubyxtest.xyz
release=$1
for attempt in 1 2 3; do
    if headers=$(curl --fail --silent --show-error --max-time 15 -D - -o /dev/null \
        -H 'Cache-Control: no-cache' "$site/login?deploy_check=$release.$RANDOM") &&
        printf '%s\n' "$headers" | tr -d '\r' | grep -Fixq "X-RemoteQA-Release: $release"; then
        if [[ "$release" == legacy ]]; then exit 0; fi
        manifest="$DEPLOY_ROOT/builds/$release/manifest.json"
        asset=$(php -r '$m=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR); echo $m["resources/js/app.js"]["file"];' "$manifest")
        [[ "$asset" =~ ^assets/[a-zA-Z0-9._-]+\.js$ ]] || exit 1
        expected=$(sha256sum "$DEPLOY_ROOT/builds/$release/$asset" | cut -d ' ' -f 1)
        if received=$(curl --fail --silent --show-error --max-time 15 "$site/build/releases/$release/$asset" |
            sha256sum | cut -d ' ' -f 1) && [[ "$received" == "$expected" ]]; then
            exit 0
        fi
    fi
    sleep 2
done
exit 1
