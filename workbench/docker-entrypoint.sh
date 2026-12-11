#!/usr/bin/env bash
set -euo pipefail

gitsyncsource=/opt/gitsync
gitsyncworkspace=/workspace/gitsync

if [[ ! -e "$gitsyncworkspace" ]]; then
    echo "Creating the workshop GitSync clone in $gitsyncworkspace..."
    git clone "$gitsyncsource" "$gitsyncworkspace"
    git -C "$gitsyncworkspace" remote set-url origin "$(git -C "$gitsyncsource" remote get-url origin)"
elif [[ ! -d "$gitsyncworkspace/.git" ]]; then
    echo "$gitsyncworkspace exists but is not a GitSync Git clone." >&2
    echo "Move or remove that directory before starting the workbench." >&2
    exit 1
fi

if [[ ! -f "$gitsyncworkspace/cli/config.php" ]]; then
    cp "$gitsyncsource/cli/config.php" "$gitsyncworkspace/cli/config.php"
fi

tokenfile=/var/moodledata/gitsync-workshop-token
until [[ -s "$tokenfile" ]]; do
    echo "Waiting for the Moodle GitSync token..."
    sleep 2
done

proxyport="${GITSYNC_PROXY_PORT:-8080}"
php -S "127.0.0.1:${proxyport}" /usr/local/lib/gitsync-proxy.php \
    >/proc/1/fd/1 2>/proc/1/fd/2 &
proxypid=$!

cleanup() {
    kill "$proxypid" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

"$@" &
commandpid=$!
wait "$commandpid"
status=$?
exit "$status"
