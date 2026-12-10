@echo off
setlocal
set "OPENSSL_CONF=C:\xampp\php\extras\ssl\openssl.cnf"
"C:\xampp\php\php.exe" "%~dp0generate-vapid-keys.php"
exit /b %ERRORLEVEL%
