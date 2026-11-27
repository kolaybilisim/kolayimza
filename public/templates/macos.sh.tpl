#!/bin/bash
# Kolay Bilişim e-İmza Kurulum Yardımcısı
# Sağlayıcı : {{PROVIDER_NAME}}
# Kart      : {{CARD_NAME}}
# Üretim    : {{GENERATED_AT}}
# Kaynak    : https://eimza.kolaybilisim.com

set -u
HATA_SAYISI=0
GECICI=$(mktemp -d)

baslik() { echo ""; echo "== $1 =="; }
hata() { echo "HATA: $1"; HATA_SAYISI=$((HATA_SAYISI+1)); }

kur_bilesen() {
    local ad="$1" url="$2" dosya_adi="$3" tip="$4"
    baslik "$ad"
    local hedef="$GECICI/$dosya_adi"

    echo "İndiriliyor: $url"
    if ! curl -fsSL -o "$hedef" "$url"; then
        hata "$ad indirilemedi. Lütfen şu adresten manuel indirin: $url"
        return
    fi

    echo "Kuruluyor: $dosya_adi"
    case "$tip" in
        pkg)
            sudo installer -pkg "$hedef" -target / \
                && echo "$ad kurulumu tamamlandı." \
                || hata "$ad kurulumu başarısız oldu."
            ;;
        dmg)
            hata "$ad için .dmg otomatik kurulumu desteklenmiyor, lütfen elle açıp kurun: $hedef"
            ;;
        *)
            hata "$ad için bilinmeyen kurulum tipi: $tip"
            ;;
    esac
}

{{COMPONENTS}}

echo ""
if [ "$HATA_SAYISI" -eq 0 ]; then
    echo "Kurulum tamamlandı. Tarayıcınızı yeniden başlatıp e-imza ile giriş yapmayı deneyebilirsiniz."
else
    echo "Kurulum $HATA_SAYISI hata ile tamamlandı. Yukarıdaki manuel indirme linklerini kontrol edin."
fi
echo "Destek: https://eimza.kolaybilisim.com"
