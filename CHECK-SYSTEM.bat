@echo off
title CampusSetuERP - System Check
rem CampusSetuERP - checks XAMPP, PHP, extensions, MySQL, database, folders and backups.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action check
echo.
pause
