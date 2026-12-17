#!/bin/sh
# Runs inside a stock php:<version>-cli image (no ext-intl) with the agent mounted at $AGENT_DIR and this directory,
# after `composer install`, mounted at the working directory.
set -eu

# Serve the target without the agent.
php -n -S 127.0.0.1:8099 -t public >/dev/null 2>&1 &
i=0
until php -n -r 'exit(@fsockopen("127.0.0.1", 8099) ? 0 : 1);'; do
    i=$((i + 1))
    [ "$i" -lt 50 ] || { echo "FAIL: test server did not start" >&2; exit 1; }
    sleep 0.1
done

PHP_INI_SCAN_DIR=":${AGENT_DIR}" \
OTEL_PHP_AUTOLOAD_ENABLED=true \
OTEL_TRACES_EXPORTER=none \
OTEL_METRICS_EXPORTER=none \
OTEL_LOGS_EXPORTER=none \
    php check.php
