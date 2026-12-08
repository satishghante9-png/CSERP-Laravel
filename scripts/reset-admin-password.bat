@echo off
title CampusSetuERP - Reset User Password
rem Resets the password of a user (for example a forgotten Super Admin password).
rem Works only on the server computer where CampusSetuERP is installed.
cd /d "%~dp0.."
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0campussetu.ps1" -Action resetpw
echo.
pause
