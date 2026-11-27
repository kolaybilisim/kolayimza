#!/bin/bash
# GitHub'daki en son release tag'ini çeker, değişmişse deploy.sh'i tetikler.
# ISPConfig cron job olarak (örn. her 30 dakikada) çalıştırılır.
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STATE_FILE="$REPO_DIR/.last-deployed-tag"
LOCK_FILE="/tmp/eimza-pull-release.lock"

exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    echo "Başka bir pull-release.sh zaten çalışıyor, çıkılıyor."
    exit 0
fi

cd "$REPO_DIR"

git fetch --tags --quiet origin

# ArkSigner güncel link kontrolü (başarısız olursa betiği durdurmaz)
"$REPO_DIR/scripts/update-live-urls.sh" || true
php "$REPO_DIR/scripts/cleanup.php" || true

LATEST_TAG="$(git tag --list --sort=-v:refname | head -n1)"
if [ -z "$LATEST_TAG" ]; then
    echo "Henüz hiç release tag'i yok."
    exit 0
fi

LAST_DEPLOYED="$(cat "$STATE_FILE" 2>/dev/null || echo '')"

if [ "$LATEST_TAG" == "$LAST_DEPLOYED" ]; then
    echo "Değişiklik yok, mevcut sürüm güncel: $LATEST_TAG"
    exit 0
fi

echo "Yeni sürüm bulundu: $LATEST_TAG (önceki: ${LAST_DEPLOYED:-yok})"
git checkout --quiet "$LATEST_TAG"

"$REPO_DIR/scripts/deploy.sh"

echo "$LATEST_TAG" > "$STATE_FILE"
echo "Dağıtılan sürüm güncellendi: $LATEST_TAG"
