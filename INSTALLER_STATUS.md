# CampusSetuERP Windows Installer — Status

**Product:** CampusSetuERP 1.0.0 · **Installer:** `CampusSetuERP-Setup.exe` (Inno Setup 7.1.1 + PowerShell)
**Developed by:** SAISCOM – AI SaaS LAB (saiscom.in) · **Status date:** 7 December 2026 (desktop shortcuts verified and finalised)

## Overall status

| Area | Status |
|---|---|
| Single EXE builds from the audited v1.0.0 delivery package | Done |
| Standalone PC mode | Done and tested |
| College Server (LAN) mode | Done and tested on this PC (a second LAN computer was not available) |
| Runtime download with pinned versions and SHA-256 checks | Done and tested (including the wrong-checksum and no-internet cases) |
| Daily backup, verify, restore tools | Done and tested |
| Upgrade with data preserved | Done and tested (1.0.0 → test build 1.0.1) |
| Uninstall with keep/delete choice | Done and tested (Keep Data removes the shortcuts and keeps database, documents, backups and configuration) |
| Desktop and Start-menu shortcuts (CampusSetuERP, Start, Stop, Backup) | Done and tested on the installed copy in both modes — see section 4 of the build report |
| Shortcut icon `CampusSetuERP.ico` (16–256 px) | Done; checked that Windows draws it (not a blank icon) |
| Behaviour after a real Windows restart | **Not tested on this PC** (services are set to start automatically; please check once on the college PC) |
| Code signing | **Not done** — needs a code-signing certificate (see the limitations in the build report) |
| Tests on clean Windows 10 / 11 virtual machines | **Not done** — this PC has no Hyper-V or Windows Sandbox |

## Phase 1 inspection: what the application needs

| Item | Finding |
|---|---|
| Framework | Laravel 13 (`laravel/framework ^13.17`, from the audited delivery package `CampusSetuERP-CLIENT-DELIVERY\CampusSetuERP`) |
| PHP | 8.3 or later required (`composer.json`); the installer uses **PHP 8.5.13** (thread-safe, VS17, x64) — all 76 automated tests pass on it |
| PHP extensions enabled | curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, sodium, zip (plus the ones built into PHP); checked with `php -m` during setup |
| Database | MySQL-compatible; the installer uses **MariaDB 10.11.19 LTS** — all 76 tests pass on it |
| Web server | **Apache 2.4.71** (Apache Lounge build, VS18) running PHP as an Apache module (`php8apache2_4.dll`); document root is `webapp\public` only |
| Visual C++ runtime | 14.50 or later required by PHP 8.5 / Apache VS18; installer downloads **14.52.37029** from Microsoft if missing |
| Composer | Not needed on the college PC: `vendor` is shipped with production libraries only |
| Architecture | 64-bit Windows 10 (version 1809) or later, Windows 11, Windows Server 2019 or later |
| Paths | Program: `C:\Program Files\CampusSetuERP` · Data: `C:\ProgramData\CampusSetuERP` (Database, Documents, Backups, Logs, Configuration, Runtime) |
| Environment | `.env` lives in `C:\ProgramData\CampusSetuERP\Configuration` (production, debug off, new random APP_KEY per install, sessions encrypted) |

## Changes made to the project (the ERP itself was not rebuilt)

1. `bootstrap/app.php` — added an optional hook: if `bootstrap/installed-paths.php` exists (only on installed copies), Laravel reads `.env` and storage from the ProgramData folders. Without that file nothing changes. Original saved in `_audit_backups/bootstrap-app.php.before-installer.orig`. All 76 tests (813 assertions) still pass on XAMPP.
2. `scripts/build-delivery.ps1` — the installer folders are excluded from the delivery ZIP. Original saved in `_audit_backups/build-delivery.ps1.before-installer.orig`.
3. New folder `installer/` (installer sources) and output folder `CampusSetuERP-INSTALLER/` (EXE, checksum, guides).
4. Shortcut finalisation, 7 December 2026 (installer files only):
   - **Icon:** renamed to `CampusSetuERP.ico`.
   - **CampusSetuERP icon:** starts both services if needed, opens the network address in College Server mode, and explains problems in a message box.
   - **Backup shortcut:** never deletes existing backups.
   - **Unattended setup switches:** a switch that is left out keeps the previous choice.
   - All 76 tests still pass.

**Current installer:** `CampusSetuERP-INSTALLER\CampusSetuERP-Setup.exe`, 24,031,053 bytes, SHA-256 `9e2741d109a23ca096cd4b6a2e447b57e05aa61b3fdf6138076547cb862eba4e`.

The audited delivery package `CampusSetuERP-CLIENT-DELIVERY` was only read, never modified. No student or financial records in the XAMPP database were changed.

## Not changed on purpose

- The delivery package still contains a harmless sample `.env` (empty key and password), `bootstrap/cache` files and empty student folders. The installer does not copy them; they were left untouched to preserve the audited package.
- Laravel Boost (mentioned in `CLAUDE.md`) was not installed, so the audited dependencies stay exactly as delivered.

See `INSTALLER_BUILD_REPORT.md` for the EXE details, test results and limitations.
