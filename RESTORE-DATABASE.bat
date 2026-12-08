@echo off
title CampusSetuERP - Restore
rem CampusSetuERP - restores the database (or documents) from a backup file.
rem Lists the available backups, asks you to type RESTORE and takes a safety backup first.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action restore
echo.
pause
