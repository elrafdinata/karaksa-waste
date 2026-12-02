@echo off
setlocal
cd /d "%~dp0\.."

echo ==============================================
echo  KARAKSA WASTE - mode HP (Wi-Fi atau hotspot yang sama)
echo ==============================================

REM Sisa 'npm run dev' membuat HP memuat CSS dari localhost laptop (halaman jadi polos). Buang.
if exist public\hot (
  echo Menghapus public\hot ^(sisa npm run dev^) ...
  del /q public\hot
)

REM Bangun tampilan bila belum ada.
if not exist public\build\manifest.json (
  echo Membangun tampilan ^(npm run build^) ...
  call npm run build
)

set "IP="
for /f "usebackq delims=" %%i in (`powershell -NoProfile -Command "(Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -ne $null -and $_.NetAdapter.Status -eq 'Up' } | Select-Object -First 1).IPv4Address.IPAddress"`) do set "IP=%%i"

if "%IP%"=="" (
  echo Tidak menemukan alamat jaringan. Pastikan laptop tersambung ke Wi-Fi atau hotspot.
  pause
  exit /b 1
)

echo.
echo  Alamat server untuk HP : http://%IP%:8000
echo  Di aplikasi HP: Pengaturan server, isi alamat di atas.
echo.
echo  Syarat: HP dan laptop di jaringan yang sama. Biarkan jendela ini terbuka.
echo  JANGAN menjalankan 'npm run dev' selama dipakai dari HP.
echo  Berhenti: tekan Ctrl+C.
echo ==============================================
echo.

php artisan serve --host=0.0.0.0 --port=8000
