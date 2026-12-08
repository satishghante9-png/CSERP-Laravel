@echo off
title CampusSetuERP - Stop
rem CampusSetuERP - stops ONLY the CampusSetuERP web server started by START-CAMPUSSETUERP.bat.
rem Other PHP programs, Apache and MySQL are not touched.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action stop
echo.
pause
