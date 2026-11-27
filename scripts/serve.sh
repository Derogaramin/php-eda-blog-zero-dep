#!/usr/bin/env bash
# Serve the blog on the PHP built-in dev server.
# Usage: bash scripts/serve.sh [port]
set -e
cd "$(dirname "$0")/.."
PORT="${1:-8000}"
PHP="${PHP:-/home/z/my-project/bin/php}"

if [ ! -x "$PHP" ]; then
    PHP=$(command -v php)
fi

echo "==> EDA Blog — development server"
echo "    PHP:      $PHP ($($PHP -v | head -1))"
echo "    URL:      http://127.0.0.1:${PORT}"
echo "    Docroot:  public/"
echo "    Press Ctrl-C to stop."

exec "$PHP" -S 127.0.0.1:"$PORT" -t public
