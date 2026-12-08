@echo off
title CampusSetuERP - Enable LAN Access
rem Lets other computers on the office network use CampusSetuERP.
rem Right-click and choose "Run as administrator" so the Windows Firewall rule can be added.
cd /d "%~dp0.."
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0campussetu.ps1" -Action lan
echo.
pause
