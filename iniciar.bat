@echo off
chcp 65001 >nul
cd /d "%~dp0"
set PORT=8080
echo ==============================================
echo  Radar de Impedimentos - Copque Solutions IA
echo ==============================================
echo  PC:       http://localhost:%PORT%
echo  Celular (mesmo Wi-Fi), use um destes IPs:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /C:"IPv4"') do echo     http://%%a:%PORT%
echo ==============================================
echo  (Ctrl+C para parar)
php -S 0.0.0.0:%PORT% -t public
