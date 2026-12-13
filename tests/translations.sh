#!/bin/sh
set -eu
cd "$(dirname "$0")/../languages"
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
for po in *.po; do
    msgcmp --no-fuzzy-matching "$po" privacy-lite-video-embeds.pot
    msgfmt --check -o "$tmp" "$po"
    cmp "$tmp" "${po%.po}.mo"
    echo "PASS $po"
done
