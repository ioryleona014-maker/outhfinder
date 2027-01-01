@echo off
cd /d "%~dp0"
echo.
echo  http://localhost:8080/index.php
echo  http://localhost:8080/info.php
echo.
start "" "http://localhost:8080/index.php"
php -S localhost:8080
pause