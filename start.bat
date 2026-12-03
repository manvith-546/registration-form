@echo off
title Registration Form - PHP Server
cd /d "%~dp0"

set "PHP="
where php >nul 2>nul && set "PHP=php"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"

if not defined PHP (
  echo PHP was not found on this computer.
  echo Install XAMPP from https://www.apachefriends.org  ^(default folder C:\xampp^)
  echo then double-click start.bat again.
  pause
  exit /b
)

echo Starting server at http://localhost:8000  ^(close this window to stop^)
start "" http://localhost:8000
"%PHP%" -S localhost:8000
