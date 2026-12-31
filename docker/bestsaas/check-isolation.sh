#!/bin/sh
# Proves the running BestSaaS stack shares nothing with other stacks. Read-only; exits 1 on any failure.
dir="$(cd "$(dirname "$0")" && pwd)"
fail=0
check() { if [ "$2" = "$3" ]; then echo "ok    $1"; else echo "FAIL  $1: expected [$3], got [$2]"; fail=1; fi; }

check "database publishes no port" "$(docker inspect bestsaas-db --format '{{len .HostConfig.PortBindings}}')" 0
check "database uses only its own volume" "$(docker inspect bestsaas-db --format '{{range .Mounts}}{{if eq .Type "volume"}}{{.Name}} {{end}}{{end}}')" "bestsaas_pgdata "
check "database is only on the private network" "$(docker inspect bestsaas-db --format '{{range $n, $_ := .NetworkSettings.Networks}}{{$n}} {{end}}')" "bestsaas-private "
check "private network has no outside route" "$(docker network inspect bestsaas-private --format '{{.Internal}}')" true
others="$(docker network inspect bestsaas-private --format '{{range .Containers}}{{.Name}}{{println}}{{end}}' | grep -v '^$' | grep -vc '^bestsaas-')"
check "only BestSaaS containers share the network" "$others" 0
check "both databases exist (parallel tests add numbered copies)" "$(docker exec bestsaas-db psql -U bestsaas -d postgres -Atc "select string_agg(datname, ',' order by datname) from pg_database where datname in ('bestsaas', 'bestsaas_test')")" "bestsaas,bestsaas_test"
if docker inspect bestsaas-web >/dev/null 2>&1; then
    check "web gateway listens on localhost only" "$(docker inspect bestsaas-web --format '{{range .HostConfig.PortBindings}}{{range .}}{{.HostIp}}:{{.HostPort}} {{end}}{{end}}')" "127.0.0.1:8090 "
fi

inside="$(sh "$dir/stack.sh" run sh -c '
    cmp -s .env docker/bestsaas/app.env && cmp -s .env.testing docker/bestsaas/app.env && echo env=masked || echo env=EXPOSED
    [ -e .git/config ] && echo git=EXPOSED || echo git=masked
    php -r "\$p = new PDO(\"pgsql:host=bestsaas-db;dbname=bestsaas_test\", \"bestsaas\"); echo \"db=\", \$p->query(\"select current_database()\")->fetchColumn(), PHP_EOL;"
    php -r "echo \"egress=\", @fsockopen(\"1.1.1.1\", 443, \$e, \$s, 2) ? \"OPEN\" : \"blocked\", PHP_EOL;"
    for h in postgres redis minio aidirectory-postgres host.docker.internal; do
        php -r "foreach ([5432, 5439, 6379, 9000] as \$p) if (@fsockopen(\$argv[1], \$p, \$e, \$s, 1)) { echo \"reach=\", \$argv[1], PHP_EOL; exit; }" "$h"
    done
    [ "${#APP_KEY}" -eq 51 ] && echo key=ephemeral || echo key=BAD
' 2>"$dir/../../storage/logs/bestsaas-probe.log" | tr -d '\r')"
has() { echo "$inside" | grep -qx "$2" && r=yes || r=no; check "$1" "$r" yes; }
has "inherited .env files are masked" env=masked
has "copied Git history is hidden from the app" git=masked
has "PHP reaches the BestSaaS test database" db=bestsaas_test
has "PHP cannot reach the internet" egress=blocked
has "app key exists only in memory" key=ephemeral
check "inherited and host databases are unreachable" "$(echo "$inside" | grep -c '^reach=')" 0
exit $fail
