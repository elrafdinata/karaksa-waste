@echo off
rem Membuat APK rilis KARAKSA WASTE. Jalankan dari folder mobile.
rem --no-fatal-infos: saran gaya/peringatan "deprecated" dari Flutter tidak menggagalkan build.
call flutter analyze --no-fatal-infos || goto :gagal
call flutter test || goto :gagal
call flutter build apk --release --split-per-abi || goto :gagal
echo.
echo Selesai. APK untuk HP 64-bit:
echo   %CD%\build\app\outputs\flutter-apk\app-arm64-v8a-release.apk
goto :eof
:gagal
echo.
echo Gagal. Lihat pesan di atas.
exit /b 1
