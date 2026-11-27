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

function Calistir-Kurulum {
    param([string]$Dosya, [string]$SessizParametre)
    if ($Dosya -like "*.msi") {
        $msiArgumanlari = "/i `"$Dosya`""
        if ($SessizParametre) { $msiArgumanlari = "$msiArgumanlari $SessizParametre" }
        $islem = Start-Process -FilePath "msiexec.exe" -ArgumentList $msiArgumanlari -Wait -PassThru
        if ($islem.ExitCode -ne 0 -and $islem.ExitCode -ne 3010) {
            throw "msiexec çıkış kodu: $($islem.ExitCode)"
        }
    } elseif ($SessizParametre) {
        Start-Process -FilePath $Dosya -ArgumentList $SessizParametre -Wait
    } else {
        Start-Process -FilePath $Dosya -Wait
    }
}

function Kur-Bilesen {
    param(
        [string]$Ad,
        [string]$Url,
        [string]$DosyaAdi,
        [string]$Tip,
        [string]$SessizParametre,
        [bool]$Zorunlu
    )

    Write-Baslik $Ad

    if ($Tip -eq "page") {
        Write-Host "Bu bileşen otomatik kurulamıyor, resmi indirme sayfası tarayıcınızda açılıyor:"
        Write-Host $Url
        Start-Process $Url
        Write-Host "Lütfen açılan sayfadan '$Ad' dosyasını indirip kurduktan sonra bu pencereye geri dönün." -ForegroundColor Yellow
        Read-Host "Kurulumu tamamladıktan sonra devam etmek için Enter'a basın"
        return
    }

    $hedef = Join-Path $gecici $DosyaAdi

    try {
        Write-Host "İndiriliyor: $Url"
        Invoke-WebRequest -Uri $Url -OutFile $hedef -UseBasicParsing
    } catch {
        Write-Hata "$Ad indirilemedi. Lütfen şu adresten manuel indirin: $Url"
        if ($Zorunlu) { return }
    }

    if (-not (Test-Path $hedef)) { return }

    if ($Tip -eq "jre-zip") {
        try {
            $cikartmaKlasoru = Join-Path $gecici ([System.IO.Path]::GetFileNameWithoutExtension($DosyaAdi))
            Write-Host "Arşiv açılıyor: $DosyaAdi"
            Expand-Archive -Path $hedef -DestinationPath $cikartmaKlasoru -Force
            $jreKlasoru = Get-ChildItem -Path $cikartmaKlasoru -Directory | Select-Object -First 1
            if (-not $jreKlasoru) {
                Write-Hata "$Ad arşivi beklenmeyen bir yapıda. Manuel inceleyin: $cikartmaKlasoru"
                return
            }
            $hedefKlasor = "C:\Program Files\OpenJDK\jre"
            New-Item -ItemType Directory -Force -Path (Split-Path $hedefKlasor) | Out-Null
            if (Test-Path $hedefKlasor) { Remove-Item $hedefKlasor -Recurse -Force }
            Move-Item -Path $jreKlasoru.FullName -Destination $hedefKlasor -Force

            [Environment]::SetEnvironmentVariable("JAVA_HOME", $hedefKlasor, "Machine")
            $mevcutYol = [Environment]::GetEnvironmentVariable("Path", "Machine")
            if ($mevcutYol -notlike "*$hedefKlasor\bin*") {
                [Environment]::SetEnvironmentVariable("Path", "$mevcutYol;$hedefKlasor\bin", "Machine")
            }
            Write-Host "$Ad kuruldu: $hedefKlasor (JAVA_HOME ve PATH ayarlandı)" -ForegroundColor Green
        } catch {
            Write-Hata "$Ad kurulumu başarısız oldu: $($_.Exception.Message)"
        }
        return
    }

    try {
        if ($Tip -eq "zip") {
            $cikartmaKlasoru = Join-Path $gecici ([System.IO.Path]::GetFileNameWithoutExtension($DosyaAdi))
            Write-Host "Arşiv açılıyor: $DosyaAdi"
            Expand-Archive -Path $hedef -DestinationPath $cikartmaKlasoru -Force
            $kurulumDosyasi = Get-ChildItem -Path $cikartmaKlasoru -Recurse -Include *.exe,*.msi | Select-Object -First 1
            if (-not $kurulumDosyasi) {
                Write-Hata "$Ad arşivinde çalıştırılabilir bir kurulum dosyası bulunamadı. Manuel inceleyin: $cikartmaKlasoru"
                return
            }
            Write-Host "Kuruluyor: $($kurulumDosyasi.Name)"
            Calistir-Kurulum -Dosya $kurulumDosyasi.FullName -SessizParametre $SessizParametre
        } else {
            Write-Host "Kuruluyor: $DosyaAdi"
            Calistir-Kurulum -Dosya $hedef -SessizParametre $SessizParametre
        }
        Write-Host "$Ad kurulumu tamamlandı." -ForegroundColor Green
    } catch {
        Write-Hata "$Ad kurulumu başarısız oldu: $($_.Exception.Message)"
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
