@echo off
title CampusSetuERP - Backup
rem CampusSetuERP - creates a database backup (and optionally a documents zip) in storage\app\backups.
rem Used with /silent by the Windows scheduled task for the daily automatic backup.
cd /d "%~dp0"
if /i "%~1"=="/silent" (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action backup -Silent
    exit /b %errorlevel%
)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action backup
echo.
pause
