#!/usr/bin/env bash
# Backup the SQLite database to a timestamped file.
# Usage: bash scripts/backup.sh [destination-dir]
set -e
cd "$(dirname "$0")/.."
PHP="${PHP:-/home/z/my-project/bin/php}"

DEST="${1:-./storage/backups}"
mkdir -p "$DEST"

"$PHP" bin/console backup "$DEST"
