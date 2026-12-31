#!/usr/bin/env bash
# Builds the installable ZIP in dist/. The folder name inside it must never change:
# WordPress uses it to recognize the plugin when updating.
set -euo pipefail
cd "$(dirname "$0")/.."
folder=create2be-divi-event-filters
mkdir -p "dist/$folder"
cp -R create2be-divi-event-filters.php events.js uninstall.php LICENSE "dist/$folder/"
cd dist
zip -qrX create2be-divi-event-filters.zip "$folder"
echo "dist/create2be-divi-event-filters.zip"
