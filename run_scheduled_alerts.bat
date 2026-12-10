@echo off
setlocal
set "OPENSSL_CONF=C:\xampp\php\extras\ssl\openssl.cnf"
"C:\xampp\php\php.exe" "%~dp0process_scheduled_alerts.php"
exit /b %ERRORLEVEL%
