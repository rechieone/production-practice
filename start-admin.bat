@echo off
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" goto nophp
netstat -ano | findstr ":3306 " >nul
if errorlevel 1 goto nomysql
start "Admin local server" cmd /k ""%PHP%" -S 127.0.0.1:8000 -t ."
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:8000/admin/"
goto :eof
:nophp
echo PHP not found: %PHP%
pause
goto :eof
:nomysql
echo MySQL is not running. Start MySQL in XAMPP Control Panel and run this file again.
pause
goto :eof
