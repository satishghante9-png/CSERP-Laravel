# CampusSetuERP Windows Installer — Build Report

**Product:** CampusSetuERP 1.0.2 (development build) · **Developed by:** SAISCOM – AI SaaS LAB (saiscom.in) · **Report date:** 7 December 2026, rebuilt 8 December 2026

> **8 December 2026 rebuild (v1.0.2, development build, NOT approved for delivery).** On the client's request the Setup.exe was rebuilt with every change to date: the v1.0.1 security fixes, the v1.0.2 Software Updates page and the Licence page. Installer scripts and runtime versions are unchanged, and there are no database changes (11 migrations, 84 tables). Built with `build-installer.ps1 -VersionOverride 1.0.2` from a freshly rebuilt delivery package. Previous v1.0.0 Setup.exe (SHA-256 `9e2741d1…2eba4e`): `D:\CampusSetuBuild\previous-builds\CampusSetuERP-Setup-20261207-001558.exe`. Previous delivery package: zipped in `_audit_backups\`. **This build has not been test-installed.** The test results in section 5 are for v1.0.0. **It holds SAISCOM TEST keys only**, so a college installation cannot activate a licence or accept an update until the production keys are added. The sections below describe the v1.0.0 build unless stated otherwise.

## 1. The installer file

| Item | Value |
|---|---|
| File | `D:\Xampp\htdocs\CampusSetuERP\CampusSetuERP-INSTALLER\CampusSetuERP-Setup.exe` |
| Size | 24,055,942 bytes (22.9 MB) |
| SHA-256 | `75da80992310b0376a13af6370ff478080af85bcb1219c5382fc771a90438249` |
| Checksum file | `CampusSetuERP-Setup.exe.sha256.txt` (same folder) |
| Digital signature | **Not signed** (no code-signing certificate available) |
| Built with | Inno Setup 7.1.1 (signed by Pyrsys B.V.) + Windows PowerShell 5.1 scripts |
| Rebuild | `powershell -ExecutionPolicy Bypass -File installer\build-installer.ps1` (sources in `installer\`; build work folder `D:\CampusSetuBuild`) |
| Guides in the same folder | INSTALLATION_GUIDE, SERVER_SETUP_GUIDE, UPGRADE_GUIDE, UNINSTALL_GUIDE, TROUBLESHOOTING (also installed as HTML in the Start menu) |

The EXE carries the application, the setup and maintenance scripts, the guides and the Apache web server. PHP, MariaDB and the Visual C++ runtime are downloaded during setup (about 150 MB) only if they are missing.

## 2. Runtime components (pinned)

Every file is checked against the SHA-256 below **before** it is run or unpacked. A file that does not match is refused and setup stops without installing anything.

| Component | Version | How it is delivered | SHA-256 source |
|---|---|---|---|
| PHP (thread-safe, x64) | 8.5.13 | Downloaded from windows.php.net (archive URL as fallback) | windows.php.net `releases.json` |
| MariaDB Server | 10.11.19 LTS (winx64 ZIP) | Downloaded from archive.mariadb.org | MariaDB `sha256sums.txt` |
| Apache HTTP Server | 2.4.71 (Apache Lounge, VS18, Win64) | **Inside the EXE**, because Apache Lounge removes older builds from its site | Apache Lounge `.zip.txt` checksum file |
| Microsoft Visual C++ Redistributable x64 | 14.52.37029 (installed only if below 14.50) | Downloaded from Microsoft | Pinned SHA-256 plus Microsoft Corporation signature check |

## 3. What the installer sets up

- **Folders:** program in `C:\Program Files\CampusSetuERP`; data in `C:\ProgramData\CampusSetuERP` (`Database`, `Documents`, `Backups`, `Logs`, `Configuration`, `Runtime`). Only Administrators and SYSTEM have full access; the two services get only what they need.
- **Services:** `CampusSetuERP-DB` (MariaDB) and `CampusSetuERP-Web` (Apache). They run under their own limited Windows service accounts, start automatically and restart after a failure.
- **Database:** listens on 127.0.0.1 only (port 3307, or the next free one) and is never opened to the network. A random root password is stored encrypted (Windows DPAPI). The application uses its own account `campussetu_app`, limited to the `campussetuerp` database. Root is never used by the application.
- **Web:**
  - Standalone mode listens on `127.0.0.1:PORT`.
  - College Server mode listens on all addresses but accepts only private network addresses.
  - Only `webapp\public` is served. PHP cannot run inside the uploads folder, and server version headers are hidden.
- **Application:** production settings (`APP_DEBUG=false`), a new random `APP_KEY` for every college, and encrypted sessions. The administrator account is created with the password typed in the wizard. **No demo data and no fixed passwords.**
- **Only with the administrator's approval** (wizard checkboxes):
  - a Windows Firewall rule (Server mode, port only, local subnet, Private/Domain profiles);
  - the daily backup task (11:00 PM, as SYSTEM, kept 30 days).
- **Shortcuts:** the same four on the Desktop (all users) and in the Start menu, plus Start-menu tools and guides. Details in section 4.
- **Upgrade:** a full safety backup is taken (database, documents, configuration) before any program file is replaced, then migrations run. The data folder is never replaced. Rollback steps are in UPGRADE_GUIDE.
- **Uninstall:** asks whether to keep the data (default: keep). Deleting data needs a second confirmation and first takes a final backup. Backups are deleted only after a third, separate confirmation.

## 4. Shortcuts

All shortcuts run `C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -ExecutionPolicy Bypass` with the script `C:\Program Files\CampusSetuERP\tools\campussetu-tool.ps1`. Their working folder is `C:\Program Files\CampusSetuERP\tools`, and their icon is `C:\Program Files\CampusSetuERP\CampusSetuERP.ico`.

**Desktop** (`C:\Users\Public\Desktop`, for all users) and **Start menu** (`Start menu → CampusSetuERP`) both have these four:

| Shortcut name | Arguments after the script | What it does |
|---|---|---|
| **CampusSetuERP** | `-Action open` (no window) | Starts the database and web services **only if they are stopped**, then waits until the application answers. It then opens the default browser: `http://localhost:PORT` in Standalone mode, or the network address (for example `http://192.168.1.2:8090`) in College Server mode, falling back to localhost if that address does not answer. If something fails, a message box explains what to do. |
| **Start CampusSetuERP** | `-Action start -Pause` | Starts only `CampusSetuERP-DB` and `CampusSetuERP-Web` and shows the addresses. |
| **Stop CampusSetuERP** | `-Action stop -Pause` | Stops only those two services. |
| **Backup CampusSetuERP** | `-Action backup -Pause` | Asks for administrator approval. Backs up the database, documents and configuration, and checks all three files. **It never deletes existing backups.** Only the daily scheduled backup applies the 30-day retention. |

The Start menu also has:
- **Tools:** Restore from Backup, Verify Latest Backup, System Check, Reset a User Password, Open Data Folder.
- **Guides:** 7 HTML guides.
- **Uninstall CampusSetuERP.**

Windows services cannot run twice, so a second click never creates a second server. The icon file contains 16, 24, 32, 48, 64, 128 and 256 px images. No shortcut points to XAMPP or the development folder, and no shortcut contains a password.

## 5. Test results (all executed on this PC)

Test PC: Windows 10 Pro 22H2 (build 19045), 64-bit, 4 GB RAM, XAMPP also installed (left running and unaffected).

| # | Test | Result |
|---|---|---|
| 1 | Build: payload check (required files present, `.env`/secrets/demo files absent), PowerShell syntax check, `php -l`, runtime checksums | Pass |
| 2 | Wizard screens: Welcome (internet notice), Licence, Installation type, College details, Administrator, Network and backup, Ready summary (no password shown), Download progress, Finish | Pass (checked on screen) |
| 3 | Wizard checks: empty college name, invalid e-mail, short password, passwords not matching, port already in use (8000), invalid port | Pass — each shows a clear message and stays on the page |
| 4 | Cancel on the Ready page | Pass — nothing installed |
| 5 | **Fresh Standalone install with the final EXE through the wizard** (downloads included) | Pass — 191 s; services running; ports 8090 and 3307 on 127.0.0.1 only; no firewall rule; backup task ready; 4 desktop shortcuts; first backup made; new admin password logs in; college name shown on the dashboard |
| 6 | Unattended (silent) Standalone install | Pass |
| 7 | End-to-end application test on an installed copy (with test data): login, 57 pages, admission with document uploads, verifications, eligibility, approval, admit, student documents, fake-PDF upload refused, invoice, payment, receipt PDF, 14 reports × HTML/PDF/Excel, public application form, 12 protected paths | 37/37 pass |
| 8 | Full automated test suite on the installed PHP 8.5.13 + MariaDB 10.11.19 | 76 tests, 813 assertions, all pass |
| 9 | Security: secrets in logs | 0 occurrences of the admin, application-DB or root password in 22 log files and the program folder |
| 10 | Security: database root without password refused; app account sees only its own database; folder permissions as designed | Pass |
| 11 | Stop / Start shortcuts affect only CampusSetuERP (other Apache/MySQL/PHP processes and XAMPP keep running) | Pass |
| 12 | Backup and Verify Backup tools | Pass (84 tables, 34 students, 34 payments, 201 files verified) |
| 13 | Restore tool (changed record rolled back; safety backup taken first) | Pass |
| 14 | Move to a replacement computer: fresh install, then restore old backup (database, documents, APP_KEY) | Pass — old admin password works, end-to-end test 37/37 |
| 15 | College Server mode | Pass — listens on 0.0.0.0:8090; firewall rule limited to local subnet and Private/Domain; LAN address `http://192.168.1.2:8090` answers; database port refused from the LAN address |
| 16 | Repair (run setup again on an installed copy) | Pass — data kept, college/admin pages skipped |
| 17 | Upgrade 1.0.0 → test build 1.0.1 | Pass — safety backup taken; data, APP_KEY, documents and mode preserved; no downloads |
| 18 | Uninstall keeping data, then reinstall onto the kept data | Pass |
| 19 | Uninstall deleting data (backups kept) | Pass — final backup (with configuration) made; Backups and Logs kept; everything else removed |
| 20 | Uninstall deleting data and backups (final EXE) | Pass — no files, services, task, firewall rule, shortcuts or open ports left |
| 21 | No internet (download hosts blocked) | Pass — clear "cannot reach the internet" message, exit code 1, nothing installed |
| 22 | Wrong checksum (test build with a deliberately wrong PHP hash) | Pass — "File hash is incorrect", nothing unpacked or installed |

### Desktop shortcut verification (7 December 2026)

Each test ran the exact command stored in the installed `.lnk` file. The CampusSetuERP icon was opened through Windows itself, like a double-click.

| # | Test | Result |
|---|---|---|
| S1 | 4 Desktop + 4 Start-menu shortcuts present with the names above; icon file present; targets in `C:\Program Files\CampusSetuERP` | Pass (21 shortcuts checked, 0 problems) |
| S2 | Icon visible, not blank | Pass — Windows Explorer and the system icon loader both draw the blue "CS" icon at 16, 32, 48 and 256 px |
| S3 | No shortcut points to XAMPP/`htdocs`; no password in any shortcut | Pass |
| S4 | **Stop CampusSetuERP** | Pass — both services stopped; the other Apache/MySQL/PHP processes on the PC (XAMPP and the development server) kept the same process IDs; XAMPP still answered HTTP 200 |
| S5 | **CampusSetuERP** icon, services stopped, College Server mode | Pass — both services started; Firefox opened `http://192.168.1.2:8090/`; that address answers HTTP 200 |
| S6 | **CampusSetuERP** icon, services stopped, Standalone mode | Pass — both services started; Firefox opened `http://localhost:8090/`; the network address is refused (as designed) |
| S7 | **CampusSetuERP** icon clicked again while running | Pass — the same CampusSetuERP processes before and after; still exactly 2 services |
| S8 | **Start CampusSetuERP** while running, and from stopped | Pass — no new processes when running; from stopped both services start and `/login` answers 200; other server processes unchanged |
| S9 | **Backup CampusSetuERP** | Pass — new database, documents and configuration backups, all 3 verified (84 tables). 0 of 18 existing files deleted, including 3 planted 45-day-old backups |
| S10 | Daily scheduled backup (retention still works) | Pass — task result 0; the 3 planted 45-day-old backups were removed; no recent backup was removed |
| S11 | Repair without switches keeps earlier choices; `/MODE=standalone` switches mode | Pass (after fix, see section 8) — server mode and firewall rule kept; then Standalone listens on 127.0.0.1 only and the firewall rule is removed |
| S12 | Uninstall with **Keep Data** | Pass — Desktop and Start-menu shortcuts, program folder, services and task removed. Database (169 table files), 53 backups, documents and configuration kept. Only MariaDB's own temporary files are gone, which it deletes at every normal shutdown |
| S13 | Uninstall deleting data and backups (final EXE) | Pass — nothing left: no files, services, task, firewall rule, shortcuts or open ports |
| S14 | Full automated test suite on the XAMPP project after all changes | 76 tests, 813 assertions, all pass |

## 6. Not tested

- Clean Windows 10 and Windows 11 virtual machines: this PC has no Hyper-V or Windows Sandbox (virtualisation is off in the firmware). **Tested Windows version: Windows 10 Pro 22H2 only.**
- A real second computer opening the College Server over the LAN (tested from the server's own LAN address).
- Starting/stopping services as a non-administrator user (the service permission that allows it was set and checked, but not exercised with a standard account).
- Physical printing of receipts and reports.
- Windows Server editions.
- **A real Windows restart** was not done on this PC: the development session and XAMPP server run on it. Both services are set to start automatically (delayed start) and restart after a failure. The shortcuts only read `C:\Program Files\CampusSetuERP`, so nothing they need is lost on restart. The CampusSetuERP icon was tested from a fully stopped state, which matches a PC where the services have not started yet. Recommended check on the college PC: restart, then double-click **CampusSetuERP**.
- Double-clicking Start, Stop or Backup by hand: their exact shortcut commands were run (with the "Press Enter to close" prompt answered automatically). The CampusSetuERP icon itself was opened through Windows.

## 7. Known limitations

1. **Unsigned EXE:** Windows SmartScreen will show "Windows protected your PC". Click **More info → Run anyway**. Signing with a code-signing certificate removes this warning.
2. **PowerShell policy:** if a domain Group Policy enforces `AllSigned` for PowerShell scripts, setup cannot run its configuration steps. Ordinary college PCs are not affected.
3. **Internet needed once:** the first installation downloads PHP, MariaDB and (if missing) the Visual C++ runtime. Repairs and upgrades reuse what is already installed.
4. **Apache bundled:** Apache Lounge does not keep old builds online, so Apache is carried inside the EXE (checked again before use).
5. **No demo data option:** the installer always creates a clean database. Demo data stays available only in the XAMPP development copy.
6. **LAN address can change:** in College Server mode, give the server a fixed IP address, otherwise the address on the other computers may stop working.
7. **Port 3306–3399 reserved:** these ports cannot be chosen for the web address (used for databases).

## 8. Project changes

- `bootstrap/app.php`: an optional hook so installed copies read `.env` and storage from `C:\ProgramData\CampusSetuERP`. Without the installer's file, behaviour is unchanged. All 76 tests still pass on XAMPP.
- `scripts/build-delivery.ps1`: the installer folders are excluded from the delivery ZIP.
- The originals of both files are saved in `_audit_backups/`.
- The audited delivery package `CampusSetuERP-CLIENT-DELIVERY` (v1.0.0) was only read. No existing student or financial records were changed.

Shortcut verification changes (installer files only; no ERP module, database or college record was changed):
- **Icon:** the shortcut icon is now installed as `CampusSetuERP.ico`. An upgrade removes the old `campussetu.ico`.
- **CampusSetuERP icon** (`tools\campussetu-tool.ps1`, open action):
  - checks both services (before, only the web service);
  - waits until the application answers;
  - opens the network address in College Server mode;
  - shows a message box if something fails, instead of failing silently.
- **Backup shortcut:**
  - no longer deletes existing backups (before, every backup also removed backups older than 30 days); the daily scheduled backup keeps the 30-day retention;
  - also verifies the configuration backup.
- **Unattended setup switches:** a switch that is left out now keeps the previous choice. Before, `/MODE=standalone` was ignored on a repair, and leaving out `/FIREWALL=1` removed an approved firewall rule. The setup wizard was not affected.
- **Installation guide:** the shortcut descriptions were updated.
