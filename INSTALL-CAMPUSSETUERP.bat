@echo off
title CampusSetuERP - Install
rem CampusSetuERP - first-time installation and later updates.
rem Checks XAMPP / PHP / extensions, creates the configuration, creates or updates the database,
rem creates the Super Admin and (optionally) schedules daily backups.
rem An existing database is NEVER erased without your typed confirmation.
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\campussetu.ps1" -Action install
echo.
pause
