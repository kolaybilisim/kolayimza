#!/bin/bash
# ArkSigner'ın resmi indirme sayfasından güncel MSI/DMG linklerini okuyup
# docroot'a data/live-urls.json olarak yazar. generate.php bunu manifestin
# üzerine bindirir. Hata olursa mevcut dosya korunur. pull-release.sh çağırır.
set -uo pipefail

WEB_ROOT="${EIMZA_WEB_ROOT:-/var/www/clients/client1/web23/web}"
OUT="$WEB_ROOT/data/live-urls.json"
PAGE_URL="https://arksigner.com/indir"

html="$(curl -sL -m 30 -A 'Mozilla/5.0' "$PAGE_URL")" || { echo "ArkSigner sayfası alınamadı, mevcut değerler korunuyor."; exit 0; }

msi="$(grep -oE 'https://downloadark\.com/ArkSigner-Installer-MSI-v[0-9.]+\.msi' <<<"$html" | sort -uV | tail -n1)"
dmg="$(grep -oE 'https://downloadark\.com/ArkSigner-Installer-v[0-9.]+\.dmg' <<<"$html" | sort -uV | tail -n1)"

ok() { [ -n "$1" ] && [ "$(curl -sI -L -m 30 -o /dev/null -w '%{http_code}' "$1")" = "200" ]; }

parts=()
if ok "$msi"; then parts+=("\"msi\": \"$msi\""); else echo "MSI linki bulunamadı/doğrulanamadı, manifest değeri kullanılacak."; fi
if ok "$dmg"; then parts+=("\"dmg\": \"$dmg\""); else echo "DMG linki bulunamadı/doğrulanamadı, manifest değeri kullanılacak."; fi

if [ ${#parts[@]} -eq 0 ]; then exit 0; fi

mkdir -p "$(dirname "$OUT")"
tmp="$(mktemp)"
printf '{"arksigner": {%s}, "updatedAt": "%s"}\n' "$(IFS=,; echo "${parts[*]}")" "$(date +%F)" > "$tmp"
mv "$tmp" "$OUT"
chmod 644 "$OUT"
echo "Canlı ArkSigner linkleri güncellendi: ${msi:-yok} ${dmg:-yok}"
