@echo off
title CampusSetuERP - Import Database
rem Imports a .sql file into the CampusSetuERP database with the XAMPP mysql tool.
rem If the database already has data you must type OVERWRITE, and a safety export is made first.
rem Usage: double-click, or drag a .sql file onto this file.
cd /d "%~dp0.."
if "%~1"=="" (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0campussetu.ps1" -Action import
) else (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0campussetu.ps1" -Action import -File "%~1"
)
echo.
pause
