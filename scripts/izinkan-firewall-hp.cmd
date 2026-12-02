@echo off
REM Jalankan sebagai Administrator (klik kanan > Run as administrator), cukup sekali.
netsh advfirewall firewall delete rule name="KARAKSA HP 8000" >nul 2>&1
netsh advfirewall firewall add rule name="KARAKSA HP 8000" dir=in action=allow protocol=TCP localport=8000 profile=private
echo Selesai. Aturan firewall hanya untuk jaringan Private.
pause
