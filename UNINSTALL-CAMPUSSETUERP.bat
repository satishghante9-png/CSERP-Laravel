@echo off
title CampusSetuERP - Uninstall
rem Removes CampusSetuERP from Windows (web server, daily backup task, firewall rule, desktop shortcuts).
rem Offers a final backup first. The database is deleted ONLY if you type DELETE.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action uninstall
echo.
pause
