#!/usr/bin/env bash
# Rebuilds the live app demo shown on the landing page ("Try the app") from the Flutter repo.
# Usage: scripts/update-app-demo.sh ../Sports-Mate-FE
# The app calls /api/v1 on the same site, so the demo always uses this server's data.
set -euo pipefail
FE="${1:?path to the Sports-Mate-FE checkout}"
BE="$(cd "$(dirname "$0")/.." && pwd)"
(cd "$FE" && flutter build web --release --base-href /demo/ --dart-define=API_URL=/api/v1)
rm -rf "$BE/public/demo"
mkdir -p "$BE/public/demo"
cp -r "$FE/build/web/." "$BE/public/demo/"
# Keep only the CanvasKit renderer files the app loads (web/flutter_bootstrap.js points at canvaskit/),
# and drop debug symbols and source maps.
find "$BE/public/demo" -name '*.map' -delete
(cd "$BE/public/demo/canvaskit" && find . -type f ! -path './canvaskit.js' ! -path './canvaskit.wasm' \
  ! -path './chromium/canvaskit.js' ! -path './chromium/canvaskit.wasm' -delete && find . -type d -empty -delete)
echo "Demo updated in public/demo. Commit it to publish."
