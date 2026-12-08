# CampusSetuERP – Project Status

**Version:** 1.0.0  ·  **Status date:** 2026-12-06  ·  **Developer:** SAISCOM – AI SaaS LAB (saiscom.in)
**Stack:** Laravel 13.45 · PHP 8.5.13 (8.2+ supported) · MariaDB 10.11.19 (XAMPP) · Blade · Bootstrap 5.3.3 · Bootstrap Icons · Chart.js (all served locally, works offline)

"Complete" below means the module has working screens, validation, permissions, database writes and an automated test or a page-level test that exercises it, not just a dashboard.

## 1. Modules
| # | Module | Status | Verified by |
|---|--------|--------|-------------|
| 1 | Login, users, 14 roles, permissions, college isolation | Complete | AuthenticationTest (13), AccessControlTest (10) |
| 2 | Institution (trusts, colleges, campuses, academic years, branding / logos) | Complete | MasterDataTest, PageSmokeTest |
| 3 | Academics (departments, courses, semesters, classes, divisions, subjects, faculty allocation, timetable, calendar) | Complete | MasterDataTest, PageSmokeTest |
| 4 | Admissions (office + online, documents, merit lists, confirmation) | Complete | AdmissionWorkflowTest (5) |
| 5 | Verification (documents, eligibility, principal approval, history) | Complete | AdmissionWorkflowTest |
| 6 | Students (profiles, parents, documents, enrolment, status, ID card) | Complete | AdmissionWorkflowTest, AccessControlTest, PageSmokeTest |
| 7 | Attendance (students and staff, reports) | Complete | PageSmokeTest, reports test |
| 8 | Examinations (exams, marks, grading, ATKT, publish, marksheets) | Complete | OperationsTest |
| 9 | Fees (structures, instalments, invoices, collection, receipts, cancellation, outstanding, concessions, scholarships) | Complete | FinanceTest (8) |
| 10 | Accounts (income, expense, cash book, bank book, daily collection, summary) | Complete | FinanceTest |
| 11 | HR and payroll (employees, salary, leave, payroll, slips) | Complete | OperationsTest |
| 12 | Library (books, issue / return, limits, fines) | Complete | OperationsTest |
| 13 | Certificates (4 templates, serials, leaving certificate) | Complete | OperationsTest |
| 14 | Reports (14 reports × screen / PDF / Excel) | Complete | PageSmokeTest (every report in all 3 formats) |
| 15 | Notifications (in-app; e-mail / SMS integration-ready) | Complete (sending is in log mode until a provider is configured) | OperationsTest |
| 16 | Student portal (profile, fees, receipts, attendance, results, timetable) | Complete | AccessControlTest, PageSmokeTest |
| 17 | Settings, audit log, login history, backup and restore | Complete | BackupRestoreTest (4), PageSmokeTest |

Size: 25 controllers, 74 models, 105 Blade views, 196 routes, 84 database tables, 11 migrations, 5 seeders.

## 2. Database
- MySQL / MariaDB database `campussetuerp`; **migrations are the source of truth**.
- `database/schema.sql` was exported from the migrated database by `scripts\export-database.bat` (option 2). It was verified to import into an empty scratch database (84 tables, 11 migration rows) and is MySQL-8 compatible (MariaDB-only line removed).
- See `database/README_DATABASE.md`.

## 3. Automated tests
`php artisan test` (MySQL test database `campussetuerp_test`): **76 tests, 813 assertions, all passing** (last run 2026-12-06, after the final audit; see `FINAL_DELIVERY_AUDIT.md`).

| Test file | Covers |
|-----------|--------|
| AuthenticationTest | branding, login by e-mail / username, wrong password, 5-attempt lock, inactive users, logout, forced password change, hashed passwords, security headers, console password reset |
| AccessControlTest | all 14 roles, permission matrix, cross-college isolation (students, invoices, documents), student sees only own records, no privilege escalation, CSRF tokens on forms |
| AdmissionWorkflowTest | full application → admission workflow through all roles, steps cannot be skipped, validation, dangerous / oversized uploads, online application |
| FinanceTest | instalment totals, invoice → collection → receipt → ledger, cancellation reversal, permissions, concessions, income / expense posting, bulk invoices |
| OperationsTest | exams → marks → results → publish, library limits and fines, salary / payroll / leave, certificates, notifications |
| DatabaseIntegrityTest | required tables, foreign keys, InnoDB, unique numbers, soft deletes, sequence numbers, balances consistent with payments |
| BackupRestoreTest | real mysqldump backup and restore into a scratch database, document zip round trip, super-admin-only access, upload safety |
| MasterDataTest | new college defaults, master CRUD and validation, in-use records cannot be deleted, other college's masters not editable |
| PageSmokeTest | every page for Super Admin and College Admin, every report in HTML / PDF / Excel, portal pages |
| SecurityAuditTest (audit) | College A admin refused on 26 kinds of College B record URLs |
| WriteOperationsAuditTest (audit) | privilege escalation via user edit, cross-college user move, admission cancel, student login / delete / status / documents, attendance save, settings and logo upload |

## 4. Windows scripts – what was actually run
| Script | Result |
|--------|--------|
| START-CAMPUSSETUERP.bat (start) | Run live. Server starts hidden, `/login` returns HTTP 200. Running it again reports "already running". |
| STOP-CAMPUSSETUERP.bat (stop) | Run live while an **unrelated PHP server** was running on another port. Only CampusSetuERP's processes were stopped; the unrelated PHP kept running. Stopping twice reports "not running". |
| CHECK-SYSTEM.bat | Run live. All checks `[OK]` (backup schedule `[WARN]` on the developer PC by design). |
| BACKUP-DATABASE.bat /silent | Run live. Database .sql and documents .zip created, log written. |
| scripts\export-database.bat | Run live (option 2), producing `database/schema.sql`. |
| LAN mode (SERVER_HOST=0.0.0.0) | Run live. The application answered on the PC's network address (HTTP 200). |
| INSTALL-CAMPUSSETUERP.bat | Run on a copy of the **delivery package** against a new database: PHP / XAMPP detection, extensions, key, database creation and migrations passed. The hidden password prompt cannot be automated, so the remaining seed steps were run with the same commands. Demo data then loaded with production libraries. The packaged app started with its own START script; login, PDF and Excel worked and it stopped cleanly. |
| RESTORE-DATABASE.bat, scripts\import-database.bat | The restore engine is covered by BackupRestoreTest (real restore into a scratch DB). The interactive .bat dialogs themselves were **not** run live, to avoid overwriting the development database. |
| scripts\enable-lan-access.bat (firewall rule), scripts\schedule-backup.bat, desktop shortcuts | **Not run** on the developer PC (they change Windows firewall / Task Scheduler / desktop). The code paths are syntax-checked. |
| scripts\reset-admin-password.bat | The underlying command is covered by AuthenticationTest; the .bat wrapper was not run interactively. |

## 5. Problems found and fixed during development and verification
1. **Security:** with XAMPP Apache running, `http://<pc>/CampusSetuERP/.env` was downloadable, exposing the app key and DB password. Fixed with a root `.htaccess` deny rule (now 403), and CHECK-SYSTEM fails if the guard is missing.
2. **Security:** the backup screen was reachable by College Admin, a cross-college data risk. It is now Super Admin only.
3. Scripts: artisan output (health checks, migrations) was swallowed and never shown. Fixed.
4. LAN: the address of a **disconnected** network adapter was shown and written to APP_URL. Now only active addresses are used.
5. STOP printed a confusing "process not found" error for child processes. It is now silent.
6. `schema.sql` contained a hard-coded `USE campussetuerp` and a MariaDB-only line that MySQL 8 rejects. It was regenerated without them.
7. Re-running seeders after installing with a custom admin e-mail crashed (duplicate "admin"). Fixed.
8. Online application photo was not really required (array `+` kept the optional rule). Fixed.
9. Creating a login for an employee without a username crashed. Fixed (same pattern fixed in Students).
10. A soft-deleted course with students bypassed foreign keys. Records in use can no longer be deleted.
11. Composer lock file hash was out of date. Refreshed, with no package version changes and no security advisories.
12. New: `scripts\reset-admin-password.bat` for a forgotten Super Admin password (previously there was no recovery path).

Found and fixed in the final pre-delivery audit (details in `FINAL_DELIVERY_AUDIT.md`):

13. **Restore into an empty or missing database failed** (the disaster-recovery case on a new PC). Fixed, retested live, and covered by a new test.
14. Seeders had fixed passwords (`Admin@123`, `Demo@123`). They are now random, shown once, and must be changed at first login.
15. The file lock-down left old log files unwritable. Fixed, and the lock-down now verifies that logs can still be written.
16. The `X-Powered-By` header (exact PHP version) is removed, and the built-in `storage/` file route is disabled (404).
17. PDFs were about 880 KB each. Font subsetting now makes a receipt about 28 KB, with the text unchanged.

## 6. Delivery
`CampusSetuERP-CLIENT-DELIVERY/` is produced by `scripts/build-delivery.ps1` (developer tool, not shipped), 47 MB:
- `CampusSetuERP/`: the application with production libraries only (`composer install --no-dev`), `.env.example`, `.htaccess`, migrations, seeders, `schema.sql`, scripts, empty storage folders.
- The documents: README_CLIENT, INSTALLATION_GUIDE, USER_MANUAL, ADMIN_MANUAL, LAN_SETUP_GUIDE, TROUBLESHOOTING, SYSTEM_REQUIREMENTS, CONFIGURATION, README_DATABASE, schema.sql, VERSION.txt, LICENSE.txt.
- The build fails automatically if it finds `.env`, tests, logs, backups, uploaded documents, dev packages, app keys or private keys.

## 7. Known limitations / pending
- **E-mail and SMS** run in *log* mode; real sending needs provider details in `.env` (connector code is ready, not tested against a real provider).
- The built-in PHP web server handles **one request at a time**. Fine for a small office team; no load test has been done. For many simultaneous users, an Apache-based deployment is recommended.
- Screens were verified at HTTP level (every page renders, with correct data and permissions). A manual click-through on real browsers and printers by the client during user-acceptance testing is still recommended.
- No fixed passwords remain in the seeders. The installer asks for the Super Admin password; otherwise a random one-time password is generated (forced change at first login). Demo users get a random password shown once. (The developer database on this PC still has the older development passwords; it is never shipped.)
- `LICENSE.txt` is a standard proprietary notice; commercial terms should be reviewed against the actual SAISCOM–client agreement.

## 8. How to re-verify
1. `php artisan test` – all tests must pass.
2. Double-click `CHECK-SYSTEM.bat` – no `[FAIL]`.
3. `powershell -ExecutionPolicy Bypass -File scripts\build-delivery.ps1` – must end with "Delivery package ready".
