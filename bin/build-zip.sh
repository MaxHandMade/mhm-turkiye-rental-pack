#!/usr/bin/env bash
# Builds build/mhm-turkiye-rental-pack.zip from the last commit. The list names
# what ships; anything not on it stays out.
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p build
git archive --format=zip --prefix=mhm-turkiye-rental-pack/ -o build/mhm-turkiye-rental-pack.zip HEAD -- \
	mhm-turkiye-rental-pack.php uninstall.php readme.txt LICENSE src assets languages
echo "build/mhm-turkiye-rental-pack.zip"
