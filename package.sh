#!/bin/sh
set -eu
cd "$(dirname "$0")"
mkdir -p deploy/public_html deploy/private/src
cp -R frontend/dist/. deploy/public_html/
cp backend/src/*.php deploy/private/src/
cp backend/config.example.php backend/broadcast_worker.php deploy/private/
for entry in api webhook; do
  sed 's|dirname(__DIR__)|dirname(__DIR__)."/private"|g' "backend/public/$entry.php" > "deploy/public_html/$entry.php"
done
