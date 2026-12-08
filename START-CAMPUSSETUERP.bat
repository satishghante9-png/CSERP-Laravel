@echo off
title CampusSetuERP - Start
rem CampusSetuERP - one-click start. Developed by SAISCOM - AI SaaS LAB (saiscom.in)
rem Detects XAMPP, checks PHP, starts MySQL, starts the web server on http://127.0.0.1:8000,
rem checks the database, shows the status and opens the browser.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action start
echo.
pause
