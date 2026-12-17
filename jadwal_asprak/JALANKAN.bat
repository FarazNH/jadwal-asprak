@echo off
setlocal
REM Nyalakan server PHP lokal dan sajikan folder public di port 8000.
where php.exe >nul 2>nul
if errorlevel 1 (
  echo Buka Terminal Laragon, lalu jalankan:
  echo cd /d "%~dp0"
  echo JALANKAN.bat
  exit /b 1
)
php.exe -S localhost:8000 -t "%~dp0public"
