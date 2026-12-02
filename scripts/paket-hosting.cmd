@echo off
setlocal
cd /d "%~dp0.."
set "ROOT=%CD%"
set "OUT=%TEMP%\karaksa-deploy"
for %%I in ("%ROOT%\..") do set "ZIP=%%~fI\karaksa-deploy.zip"

echo [1/4] Menyiapkan aset (build produksi)...
if exist public\hot del /q public\hot
call npm run build
if errorlevel 1 (
  echo GAGAL: npm run build. Perbaiki dulu lalu jalankan ulang.
  exit /b 1
)

echo [2/4] Menyalin berkas aplikasi...
if exist "%OUT%" rmdir /s /q "%OUT%"
robocopy "%ROOT%" "%OUT%" /E /NFL /NDL /NJH /NJS /NP ^
  /XD "%ROOT%\vendor" "%ROOT%\node_modules" "%ROOT%\.git" "%ROOT%\mobile" "%ROOT%\storage\logs" "%ROOT%\storage\framework" "%ROOT%\storage\app" "%ROOT%\backups" "%ROOT%\.idea" "%ROOT%\.vscode" ^
  /XF .env .env.backup .env.production *.zip hot phpunit.result.cache
if errorlevel 8 (
  echo GAGAL menyalin berkas.
  exit /b 1
)
if exist "%OUT%\bootstrap\cache" del /q "%OUT%\bootstrap\cache\*.php" 2>nul

echo [3/4] Membuat zip di folder induk proyek...
if exist "%ZIP%" del /q "%ZIP%"
"%SystemRoot%\System32\tar.exe" -a -c -f "%ZIP%" -C "%OUT%" .
if errorlevel 1 (
  echo GAGAL membuat zip.
  exit /b 1
)

echo [4/4] Selesai.
for %%F in ("%ZIP%") do echo Berkas: %%~fF  (%%~zF byte)
rmdir /s /q "%OUT%"
endlocal
