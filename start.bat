@echo off
cd /d "%~dp0"

start http://localhost:8000

php\php.exe -S localhost:8000
pause