@echo off
title CampusSetuERP - Schedule Daily Backup
rem Creates the Windows scheduled task "CampusSetuERP Daily Backup" (every day at 11:00 PM).
cd /d "%~dp0.."
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0campussetu.ps1" -Action schedule
echo.
pause
