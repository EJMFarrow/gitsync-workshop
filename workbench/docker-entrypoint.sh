#!/usr/bin/env bash
set -euo pipefail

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
