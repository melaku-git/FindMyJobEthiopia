#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "Starting FindMyJob Ethiopia 24/7 Scheduler & Queue Worker..."
trap 'kill 0' EXIT

php artisan schedule:run >/dev/null 2>&1 || true
php artisan queue:work --tries=3 --sleep=5 &
php artisan schedule:work &

wait
