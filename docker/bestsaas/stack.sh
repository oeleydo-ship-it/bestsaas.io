#!/bin/sh
# Usage: stack.sh up-db | up | watch | stop | run <command...> | test [pest args...] | test-js | compose <args...>
# An explicit --env-file keeps Docker Compose from reading the inherited .env in the project root.
set -e
dir="$(cd "$(dirname "$0")" && pwd)"
dc() { docker compose --env-file "$dir/app.env" -f "$dir/compose.yml" "$@"; }
cmd="${1:-}"; [ $# -gt 0 ] && shift
case "$cmd" in
    up-db) dc up -d --wait bestsaas-db ;;
    up) dc --profile web up -d ;;
    watch) dc run --rm -T bestsaas-cli node docker/bestsaas/watch.mjs ;;
    stop) dc --profile web stop ;;
    run) dc run --rm -T bestsaas-cli "$@" ;;
    test) dc run --rm -T bestsaas-test php artisan test --compact "$@" ;;
    test-js) dc run --rm -T bestsaas-test sh -c 'node node_modules/typescript/bin/tsc --noEmit & t=$!; node node_modules/vitest/vitest.mjs run --reporter=dot; v=$?; wait $t && echo "types ok" && exit $v' ;;
    compose) dc "$@" ;;
    *) sed -n '2,3p' "$0"; exit 64 ;;
esac
