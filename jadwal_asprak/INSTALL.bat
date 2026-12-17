@echo off
setlocal
REM Impor database melalui MySQL dari Terminal Laragon.
where mysql.exe >nul 2>nul
if errorlevel 1 (
  echo Buka Terminal Laragon, lalu jalankan:
  echo cd /d "%~dp0"
  echo INSTALL.bat
  exit /b 1
)
mysql.exe -u root -p --default-character-set=utf8mb4 < "%~dp0setup\pasang.sql"
if errorlevel 1 (
  echo Pemasangan berhenti. Baca pesan ERROR di atas.
  exit /b 1
)
echo Database siap. Jalankan JALANKAN.bat dari Terminal Laragon.
