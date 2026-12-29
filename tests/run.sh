#!/bin/sh
set -eu
APP_ENV=local ADMIN_KEY=local-smoke-test-only php -S 127.0.0.1:8714 -t public > /tmp/bite-smoke.log 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
APP_ENV=local ADMIN_KEY=local-smoke-test-only php tests/smoke.php || { cat /tmp/bite-smoke.log; exit 1; }
