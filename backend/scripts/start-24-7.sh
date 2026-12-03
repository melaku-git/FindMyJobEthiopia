#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "Starting FindMyJob Ethiopia 24/7 Scheduler & Queue Worker..."
trap 'kill 0' EXIT

php artisan queue:work --tries=3 --sleep=5 &
php artisan schedule:work &

wait
