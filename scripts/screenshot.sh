#!/usr/bin/env bash
# Screenshot a URL via agent-browser (headless Chromium) for visual review.
# Usage: bash scripts/screenshot.sh [url] [output]
set -e
PROJ="$(cd "$(dirname "$0")/.." && pwd)"
URL="${1:-http://127.0.0.1:8000/}"
OUT="${2:-${PROJ}/download/preview.png}"
mkdir -p "$(dirname "$OUT")"
agent-browser open "$URL" >/dev/null 2>&1
agent-browser screenshot "$OUT" >/dev/null 2>&1
agent-browser close >/dev/null 2>&1 || true
echo "screenshot saved: $OUT ($(du -h "$OUT" | cut -f1))"
