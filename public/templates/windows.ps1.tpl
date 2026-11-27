#Requires -Version 5
<#
  Kolay Bilişim e-İmza Kurulum Yardımcısı
  Sağlayıcı : {{PROVIDER_NAME}}
  Kart      : {{CARD_NAME}}
  Üretim    : {{GENERATED_AT}}
  Kaynak    : https://eimza.kolaybilisim.com
#>

$ErrorActionPreference = "Stop"
$script:HataSayisi = 0

function Write-Baslik($metin) {
    Write-Host ""
    Write-Host "== $metin ==" -ForegroundColor Cyan
}

function Write-Hata($metin) {
    Write-Host "HATA: $metin" -ForegroundColor Red
    $script:HataSayisi++
}

# Yönetici kontrolü — gerekirse betiği yönetici olarak yeniden başlat
$kimlik = [Security.Principal.WindowsIdentity]::GetCurrent()
$rol = New-Object Security.Principal.WindowsPrincipal($kimlik)
if (-not $rol.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    Write-Host "Bu betik yönetici yetkisi gerektiriyor, yeniden başlatılıyor..." -ForegroundColor Yellow
    $argumanlar = "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`""
    Start-Process powershell -Verb RunAs -ArgumentList $argumanlar
    exit
}

$gecici = Join-Path $env:TEMP "eimza-kurulum"
New-Item -ItemType Directory -Force -Path $gecici | Out-Null

function Kur-Bilesen {
    param(
        [string]$Ad,
        [string]$Url,
        [string]$DosyaAdi,
        [string]$SessizParametre,
        [bool]$Zorunlu
    )

    Write-Baslik $Ad
    $hedef = Join-Path $gecici $DosyaAdi

    try {
        Write-Host "İndiriliyor: $Url"
        Invoke-WebRequest -Uri $Url -OutFile $hedef -UseBasicParsing
    } catch {
        Write-Hata "$Ad indirilemedi. Lütfen şu adresten manuel indirin: $Url"
        if ($Zorunlu) { return }
    }

    if (Test-Path $hedef) {
        try {
            Write-Host "Kuruluyor: $DosyaAdi"
            if ($SessizParametre) {
                Start-Process -FilePath $hedef -ArgumentList $SessizParametre -Wait
            } else {
                Start-Process -FilePath $hedef -Wait
            }
            Write-Host "$Ad kurulumu tamamlandı." -ForegroundColor Green
        } catch {
            Write-Hata "$Ad kurulumu başarısız oldu: $($_.Exception.Message)"
        }
    }
}

{{COMPONENTS}}

Write-Host ""
if ($script:HataSayisi -eq 0) {
    Write-Host "Kurulum tamamlandı. Tarayıcınızı yeniden başlatıp e-imza ile giriş yapmayı deneyebilirsiniz." -ForegroundColor Green
} else {
    Write-Host "Kurulum $($script:HataSayisi) hata ile tamamlandı. Yukarıdaki manuel indirme linklerini kontrol edin." -ForegroundColor Yellow
}
Write-Host "Destek: https://eimza.kolaybilisim.com"
