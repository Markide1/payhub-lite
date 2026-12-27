#!/usr/bin/env bash
# Apply a Payhub Lite milestone zip to this project, then run every check.
# Usage (from the project root):  scripts/apply-bundle.sh ~/Downloads/payhub-lite-m5.zip
set -uo pipefail

zip="${1:-}"
[ -n "$zip" ] && [ -f "$zip" ] || { echo "Usage: scripts/apply-bundle.sh path/to/bundle.zip"; exit 2; }
[ -f artisan ] || { echo "Run this from the project root (artisan not found)."; exit 2; }

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
unzip -q "$zip" -d "$tmp" || { echo "Could not unzip $zip"; exit 2; }
dir="$(find "$tmp" -mindepth 1 -maxdepth 1 -type d | head -n 1)"
[ -n "$dir" ] || { echo "The zip has no top-level folder."; exit 2; }

cp -a "$dir"/. .
echo "Copied $(basename "$zip")"

# cp -a keeps the files' old timestamps, so Laravel could keep serving stale compiled views and caches.
php artisan optimize:clear > /dev/null

for script in apply-*.py; do
    [ -e "$script" ] || continue
    python3 "$script" && rm "$script"
done

status=0
run() {
    local name="$1"; shift
    if "$@"; then echo "  PASS  $name"; else echo "  FAIL  $name"; status=1; fi
}
echo "Checks:"
run "pint"    ./vendor/bin/pint
run "phpstan" ./vendor/bin/phpstan analyse --no-progress
run "tests"   php artisan test --compact
[ $status -eq 0 ] && echo "All green. Review with: git status && git diff" || echo "Something failed. Scroll up for the first error."
exit $status
