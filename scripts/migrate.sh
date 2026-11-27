#!/usr/bin/env bash
# Run database migrations.
# Usage: bash scripts/migrate.sh
set -e
cd "$(dirname "$0")/.."
PHP="${PHP:-/home/z/my-project/bin/php}"

if [ ! -x "$PHP" ]; then
    PHP=$(command -v php)
fi

echo "==> Running migrations..."
"$PHP" src/Core/Migrator.php storage/blog.sqlite migrations
echo "==> Done."
