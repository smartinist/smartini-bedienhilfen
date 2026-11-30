#!/bin/bash
# Baut dist/smartini-bedienhilfen.zip für ein GitHub-Release. Der Ordner im ZIP heißt immer smartini-bedienhilfen.
set -euo pipefail
cd "$(dirname "$0")/.."
header=$(sed -n 's/^ \* Version: *//p' smartini-bedienhilfen.php | tr -d '[:space:]')
const=$(sed -n "s/^define('SMRT_BH_VERSION', '\(.*\)');/\1/p" smartini-bedienhilfen.php)
if [ -z "$header" ] || [ "$header" != "$const" ]; then echo "Versionsnummern stimmen nicht überein: Kopf '$header', Konstante '$const'" >&2; exit 1; fi
if [ -n "$(git status --porcelain)" ]; then echo "Es gibt nicht committete Änderungen. Erst committen." >&2; exit 1; fi
rm -rf dist && mkdir -p dist
git archive --format=zip --prefix=smartini-bedienhilfen/ -o dist/smartini-bedienhilfen.zip HEAD
echo "dist/smartini-bedienhilfen.zip für Version $header (Tag v$header)"
