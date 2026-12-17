#!/usr/bin/env bash
set -euo pipefail

docker compose exec -T postgres pg_dump -U postgres -Fc buscamoda_test |
    docker run --rm -i --network none --user postgres --entrypoint sh pgvector/pgvector:pg17-bookworm -ec '
        initdb -D /tmp/restore-cluster -A trust >/dev/null
        pg_ctl -D /tmp/restore-cluster -o "-c listen_addresses= -k /tmp" -w start >/dev/null
        export PGHOST=/tmp
        createdb restore_check
        pg_restore --no-owner --no-acl --exit-on-error --single-transaction -d restore_check
        psql -v ON_ERROR_STOP=1 -d restore_check \
            -c "SELECT count(*) AS migrations FROM migrations" \
            -c "SELECT count(*) AS offers FROM offers" \
            -c "SELECT count(*) AS analytics_events FROM analytics_events" \
            -c "SELECT vector_dims(array[1, 0]::vector(2)) AS vector_dimensions"
    '
