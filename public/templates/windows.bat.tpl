@echo off
REM Kolay Bilişim e-İmza Kurulum Yardımcısı - başlatıcı
REM Bu dosya, aynı adımları içeren PowerShell betiğini indirir ve çalıştırır.

set "EIMZA_URL={{RAW_URL}}"

powershell -NoProfile -ExecutionPolicy Bypass -Command "irm '%EIMZA_URL%' | iex"

pause
