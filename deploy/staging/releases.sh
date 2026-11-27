#!/usr/bin/env bash

valid_release() {
    [[ "$1" == legacy || "$1" =~ ^[0-9a-f]{40}$ ]]
}

current_release() {
    local target
    target=$(readlink "$DEPLOY_ROOT/current") || return
    [[ "$target" == releases/* ]] || return 1
    valid_release "${target#releases/}" || return 1
    printf '%s\n' "${target#releases/}"
}

set_current_release() {
    local release=$1 next="$DEPLOY_ROOT/.current-next"
    valid_release "$release" && [[ -d "$DEPLOY_ROOT/releases/$release" ]] || return 1
    rm -f -- "$next" || return
    ln -s "releases/$release" "$next" || return
    mv -fT -- "$next" "$DEPLOY_ROOT/current"
}

activate_release() {
    local release=$1 previous
    previous=$(current_release) || return
    set_current_release "$release" || return
    if "$DEPLOY_HEALTH_CHECK" "$release"; then
        return
    fi

    printf 'Health check failed for %s. Restoring %s.\n' "$release" "$previous" >&2
    set_current_release "$previous" && "$DEPLOY_HEALTH_CHECK" "$previous" || {
        printf 'The restored release could not be verified.\n' >&2
        return 2
    }
    return 1
}

record_release() {
    local release=$1 keep_file="$DEPLOY_ROOT/.retained-next" item
    [[ "$(current_release)" == "$release" ]] || return 1
    {
        printf '%s\n' "$release"
        if [[ -f "$DEPLOY_ROOT/retained" ]]; then
            cat "$DEPLOY_ROOT/retained"
        fi
    } | awk '!seen[$0]++ && ++count <= 3' > "$keep_file" || return
    mv -f -- "$keep_file" "$DEPLOY_ROOT/retained" || return

    for item in "$DEPLOY_ROOT"/releases/*; do
        [[ -d "$item" && ! -L "$item" && "${item##*/}" =~ ^[0-9a-f]{40}$ ]] || continue
        if ! grep -Fxq "${item##*/}" "$DEPLOY_ROOT/retained"; then
            rm -rf -- "$item" || return
        fi
    done
}
