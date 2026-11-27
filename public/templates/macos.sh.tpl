#!/bin/bash
# Kolay Bilişim e-İmza Kurulum Yardımcısı
# Sağlayıcı : {{PROVIDER_NAME}}
# Kart      : {{CARD_NAME}}
# Üretim    : {{GENERATED_AT}}
# Kaynak    : https://eimza.kolaybilisim.com

set -u
HATA_SAYISI=0
MANUEL_SAYISI=0
SON_HATA=""
GECICI=$(mktemp -d)
KOD='{{KOD}}'
KOD_GOSTER='{{KOD_GOSTER}}'
RAPOR_URL='{{REPORT_URL}}'
OS_BILGI="macOS $(sw_vers -productVersion 2>/dev/null) $(uname -m)"

# Kurulum sonucunu destek koduna bağlı olarak bildirir; hata verse bile betiği etkilemez.
bildir() {
    [ -z "$KOD" ] && return 0
    curl -fsS -m 5 -o /dev/null \
        --data-urlencode "kod=$KOD" --data-urlencode "type=$1" --data-urlencode "key=$2" \
        --data-urlencode "status=$3" --data-urlencode "detail=$4" --data-urlencode "os=$OS_BILGI" \
        "$RAPOR_URL" >/dev/null 2>&1 || true
}

baslik() { echo ""; echo "== $1 =="; }
hata() { echo "HATA: $1"; HATA_SAYISI=$((HATA_SAYISI+1)); SON_HATA="$1"; }

kur_pkg() {
    local pkg="$1" ad="$2"
    sudo installer -pkg "$pkg" -target / </dev/null \
        && echo "$ad kurulumu tamamlandı." \
        || hata "$ad kurulumu başarısız oldu."
}

# .dmg'yi bağlar; içindeki .pkg'yi kurar (yoksa .app'i /Applications'a kopyalar).
kur_dmg() {
    local dmg="$1" ad="$2" baglama_noktasi
    baglama_noktasi=$(mktemp -d)
    if ! hdiutil attach "$dmg" -mountpoint "$baglama_noktasi" -nobrowse -quiet </dev/null; then
        hata "$ad için .dmg bağlanamadı: $dmg"
        return
    fi
    local pkg_dosyasi app_dosyasi
    pkg_dosyasi=$(find "$baglama_noktasi" -maxdepth 2 -iname "*.pkg" | head -n1)
    app_dosyasi=$(find "$baglama_noktasi" -maxdepth 2 -iname "*.app" | head -n1)
    if [ -n "$pkg_dosyasi" ]; then
        kur_pkg "$pkg_dosyasi" "$ad"
    elif [ -n "$app_dosyasi" ]; then
        cp -R "$app_dosyasi" /Applications/ \
            && echo "$ad /Applications içine kopyalandı." \
            || hata "$ad /Applications içine kopyalanamadı."
    else
        hata "$ad .dmg içinde kurulum dosyası bulunamadı, lütfen elle açıp kurun: $dmg"
    fi
    hdiutil detach "$baglama_noktasi" -quiet 2>/dev/null
}

kur_bilesen() {
    local once=$HATA_SAYISI anahtar="${3%.*}" durum="ok"
    SON_HATA=""
    kur_bilesen_ic "$@"
    if [ "$4" == "page" ]; then durum="manual"; MANUEL_SAYISI=$((MANUEL_SAYISI+1))
    elif [ "$HATA_SAYISI" -gt "$once" ]; then durum="fail"; fi
    bildir component "$anahtar" "$durum" "$SON_HATA"
}

kur_bilesen_ic() {
    local ad="$1" url="$2" dosya_adi="$3" tip="$4"
    baslik "$ad"

    if [ "$tip" == "page" ]; then
        echo "Bu bileşen otomatik kurulamıyor, resmi sayfa tarayıcınızda açılıyor: $url"
        open "$url" 2>/dev/null || echo "Lütfen bu adresi tarayıcınızda açın: $url"
        # curl ... | bash ile çalışırken stdin betiğin kendisidir; Enter'ı terminalden oku.
        if [ -r /dev/tty ]; then
            read -r -p "Kurulumu tamamladıktan sonra devam etmek için Enter'a basın..." _ </dev/tty 2>/dev/null || true
        fi
        return
    fi

    local hedef="$GECICI/$dosya_adi"
    echo "İndiriliyor: $url"
    if ! curl -fsSL -o "$hedef" "$url"; then
        hata "$ad indirilemedi. Lütfen şu adresten manuel indirin: $url"
        return
    fi

    case "$tip" in
        pkg)
            kur_pkg "$hedef" "$ad"
            ;;
        dmg)
            kur_dmg "$hedef" "$ad"
            ;;
        zip)
            local cikartma_klasoru="$GECICI/${dosya_adi%.zip}"
            mkdir -p "$cikartma_klasoru"
            if ! unzip -q "$hedef" -d "$cikartma_klasoru" </dev/null; then
                hata "$ad arşivi açılamadı: $hedef"
                return
            fi
            local pkg_dosyasi app_dosyasi dmg_dosyasi
            pkg_dosyasi=$(find "$cikartma_klasoru" -iname "*.pkg" | head -n1)
            app_dosyasi=$(find "$cikartma_klasoru" -iname "*.app" | head -n1)
            dmg_dosyasi=$(find "$cikartma_klasoru" -iname "*.dmg" | head -n1)
            if [ -n "$pkg_dosyasi" ]; then
                kur_pkg "$pkg_dosyasi" "$ad"
            elif [ -n "$app_dosyasi" ]; then
                cp -R "$app_dosyasi" /Applications/ \
                    && echo "$ad /Applications içine kopyalandı." \
                    || hata "$ad /Applications içine kopyalanamadı."
            elif [ -n "$dmg_dosyasi" ]; then
                kur_dmg "$dmg_dosyasi" "$ad"
            else
                hata "$ad arşivinde kurulum dosyası bulunamadı, lütfen elle inceleyin: $cikartma_klasoru"
            fi
            ;;
        *)
            hata "$ad için bilinmeyen kurulum tipi: $tip"
            ;;
    esac
}

[ -n "$KOD_GOSTER" ] && echo "Destek kodunuz: $KOD_GOSTER"
bildir start "" info ""

{{COMPONENTS}}

if [ "$HATA_SAYISI" -gt 0 ]; then bildir finish "" fail "hata sayisi: $HATA_SAYISI, manuel adim: $MANUEL_SAYISI"
elif [ "$MANUEL_SAYISI" -gt 0 ]; then bildir finish "" manual "manuel adim: $MANUEL_SAYISI"
else bildir finish "" ok "hata sayisi: 0"; fi

echo ""
if [ "$HATA_SAYISI" -eq 0 ] && [ "$MANUEL_SAYISI" -eq 0 ]; then
    echo "Kurulum tamamlandı. Tarayıcınızı yeniden başlatıp e-imza ile giriş yapmayı deneyebilirsiniz."
elif [ "$HATA_SAYISI" -eq 0 ]; then
    echo "Otomatik adımlar tamamlandı. $MANUEL_SAYISI manuel adım sizin tarafınızdan tamamlanmalı (yukarıda belirtilen sayfadan indirip kurun)."
else
    echo "Kurulum $HATA_SAYISI hata ile tamamlandı. Yukarıdaki manuel indirme linklerini kontrol edin."
fi
[ -n "$KOD_GOSTER" ] && echo "Destek kodunuz: $KOD_GOSTER (destek isterken bu kodu söyleyin)"
echo "Destek: https://eimza.kolaybilisim.com"
