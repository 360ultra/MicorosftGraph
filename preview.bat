@echo off
setlocal EnableExtensions

cd /d "%~dp0"

echo Checking ports...
powershell -NoProfile -Command "$ports=3000..3010; foreach($port in $ports){ $p=(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty OwningProcess); if($p){ try{ Stop-Process -Id $p -Force -ErrorAction Stop; Write-Host \"Stopped PID $p on port $port\" } catch { Write-Host \"Could not stop PID $p on port $port\" } } }"
powershell -NoProfile -Command "$p=(Get-NetTCPConnection -State Listen -LocalPort 5173 -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty OwningProcess); if($p){ try{ Stop-Process -Id $p -Force -ErrorAction Stop; Write-Host \"Stopped PID $p on port 5173\" } catch { Write-Host \"Could not stop PID $p on port 5173\" } }"
powershell -NoProfile -Command "$p=(Get-NetTCPConnection -State Listen -LocalPort 5174 -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty OwningProcess); if($p){ try{ Stop-Process -Id $p -Force -ErrorAction Stop; Write-Host \"Stopped PID $p on port 5174\" } catch { Write-Host \"Could not stop PID $p on port 5174\" } }"

set "API_PORT="
for /f %%P in ('powershell -NoProfile -Command "$ports=3000..3010; foreach($p in $ports){ if(-not (Get-NetTCPConnection -State Listen -LocalPort $p -ErrorAction SilentlyContinue)){ Write-Output $p; break } }"') do set "API_PORT=%%P"
if not defined API_PORT set "API_PORT=3000"
echo Using API port %API_PORT%

start "Control Panel Dev" cmd /k "set DISABLE_CRON=1 && set PORT=%API_PORT% && set VITE_API_PORT=%API_PORT% && npm run dev:all"
timeout /t 6 >nul
start "" "http://localhost:5173/password-campaigns"
start "" "http://localhost:5174/password-campaigns"

echo.
echo Preview started.
echo If the page doesn't open, check the "Control Panel Dev" window for the Vite port (it is usually 5173, but may switch to 5174 if 5173 is in use).
echo Close the opened terminal to stop the servers.
echo.
