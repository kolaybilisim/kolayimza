#!/bin/bash
# public/ ve data/ içeriğini ISPConfig docroot'una (web/) senkronize eder.
# pull-release.sh tarafından veya elle çalıştırılır.
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WEB_ROOT="${EIMZA_WEB_ROOT:-/var/www/clients/client1/web23/web}"

if [ ! -d "$WEB_ROOT" ]; then
    echo "HATA: web root bulunamadı: $WEB_ROOT" >&2
    exit 1
fi

rsync -a --delete \
    --exclude 'error' \
    --exclude 'stats' \
    --exclude 'favicon.ico' \
    --exclude 'robots.txt' \
    --exclude 'data/live-urls.json' \
    "$REPO_DIR/public/" "$WEB_ROOT/"

echo "Dağıtım tamamlandı: $(date '+%Y-%m-%d %H:%M:%S')"
