@echo off
title CampusSetuERP - Export Database
rem Exports the CampusSetuERP database with the XAMPP mysqldump tool:
rem   1 = full export (structure + data) to database\exports\
rem   2 = structure only to database\schema.sql
cd /d "%~dp0.."
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0campussetu.ps1" -Action export
echo.
pause
