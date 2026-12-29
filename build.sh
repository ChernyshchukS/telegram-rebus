#!/bin/sh
set -eu
cd "$(dirname "$0")"
(cd frontend && npm ci && npm run build)
sh package.sh
