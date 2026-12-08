# CampusSetuERP – Final Pre-Delivery Audit

**Version audited:** 1.0.0 · **Audit date:** 2026-12-06 · **Prepared by:** SAISCOM – AI SaaS LAB (saiscom.in)
**Environment:** Windows 10 Pro, XAMPP (PHP 8.5.13, MariaDB 10.11.19), Laravel 13.45

Ratings: **PASS** = tested and works · **WARNING** = works, with a limitation to note · **FAIL** = problem found (all FAILs below were fixed and retested) · **NOT TESTED** = could not be tested here. Nothing untested is marked PASS.

## Safety measures taken before the audit
- Before any change, the source and the existing delivery package were zipped into `_audit_backups/` (Apache returns 403 for that folder): `source-before-audit-20261206-020631.tar.gz` and `CampusSetuERP-CLIENT-DELIVERY-before-audit-20261206-020631.zip`.
- The build script now zips the previous delivery package automatically before it replaces it. Two further package backups were taken this way.
- Every file changed during the audit has its original kept as `*.orig` in `_audit_backups/`.
- Install, restore and uninstall tests ran on scratch copies against separate test databases: `campussetuerp_cleaninstall`, `campussetuerp_finaltest` and `campussetuerp_backuptest`. All of them were dropped afterwards. The working database `campussetuerp` was not modified, apart from one backup-then-restore round trip, which was checked table by table.

## Summary
| # | Audit item | Result |
|---|------------|--------|
| 1 | All 17 modules: real implementation | PASS |
| 2 | Automated tests | PASS (76 tests, 813 assertions; the original 64 plus 12 new) |
| 3 | schema.sql, migrations, relationships, indexes, foreign keys | PASS |
| 4 | .env protection under Apache, secret key, file permissions | PASS after fixes (2 WARNING items fixed) |
| 5 | Roles and college-level data isolation | PASS (one route checked by code review only) |
| 6 | Finance, receipts, student records, document permissions | PASS |
| 7 | Backup and restore on a separate test database | **FAIL → fixed → PASS** |
| 8 | Windows START / STOP scripts | PASS |
| 9 | Firewall and scheduled backup configuration | PASS (read-only review); creating the rule and the task: NOT TESTED |
| 10 | Install and uninstall on a clean environment | PASS on a clean copy on this PC; a separate fresh Windows PC: NOT TESTED |
| 11 | PDF, Excel, printing, LAN | PDF / Excel PASS · LAN from this PC PASS · physical printing and second PC NOT TESTED |
| 12 | No credentials, keys or test records in the package | **FAIL → fixed → PASS** |
| 13 | Third-party licences | PASS (one LGPL component, conditions met) |
| 14 | Client handover report | Done: `docs/CLIENT_HANDOVER_REPORT.md` |

## 1. Modules – PASS
- I checked each of the 17 modules in code: controllers, services, validation, permission middleware and database writes. Coverage is listed in `PROJECT_STATUS.md`.
- A scan for unfinished code (TODO, stub, "coming soon", 501 responses, empty methods) found nothing. Its only matches were normal JavaScript in the online-admission form.
- 196 routes, 92 of which change data. 62 of the 92 are exercised directly by automated tests. The other 30 are simple edit, delete and status actions; their pages load in the smoke tests and their code was reviewed. **WARNING (low):** those 30 actions have no dedicated automated test.

## 2. Automated tests – PASS
- **Proof that the tests check real behaviour:** I temporarily disabled the permission check, and 4 access-control tests failed as they should. The check was then restored from the backup copy.
- **New test file `SecurityAuditTest`:** a College A administrator tries to open 26 kinds of College B records by URL. All are refused.
  - The timetable page could not be tried, because the demo data has no College B timetable. That model carries the same college filter (checked in code).
- **New test file `WriteOperationsAuditTest` (9 tests):**
  - privilege escalation through editing a user
  - moving a user into another college
  - admission cancellation
  - creating a student portal login
  - student deletion
  - attendance save
  - settings and logo upload (a `.php` file posing as a logo is rejected)
  - student status change and document upload
  - and more
- **New disaster-recovery test:** restoring into a database that does not exist. It fails against the old code and passes against the fixed code.
- **Final run:** 76 tests, 813 assertions, all passing, on the MySQL test database `campussetuerp_test`.

| Test file | Tests |
|---|---|
| AccessControlTest | 10 |
| AdmissionWorkflowTest | 5 |
| AuthenticationTest | 13 |
| BackupRestoreTest | 5 |
| DatabaseIntegrityTest | 10 |
| FinanceTest | 8 |
| MasterDataTest | 4 |
| OperationsTest | 5 |
| PageSmokeTest | 5 |
| SecurityAuditTest | 2 |
| WriteOperationsAuditTest | 9 |

## 3. Database – PASS
- 84 tables, all InnoDB and utf8mb4, and every table has a primary key.
- 205 foreign keys and 319 indexes.
- Three `*_id` columns have no foreign key, by design:
  - `activity_logs.subject_id` and `account_transactions.source_id` are polymorphic links and are indexed together with their type column.
  - `sessions.user_id` is Laravel's own table.
- Date and status columns are covered by combined indexes that start with `college_id`, which matches how the app queries.
- `database/schema.sql` imports cleanly into an empty database (84 tables, 11 migration rows) and has no MariaDB-only lines.

## 4. Configuration protection – PASS after fixes
- **Through XAMPP Apache:** `.env`, `.env.example`, `.htaccess`, `composer.lock`, `artisan`, `storage/`, `database/schema.sql` and `_audit_backups/` all return 403, including tricks with encoded paths.
- **Through the application server:** no source or configuration file is reachable (404).
- Fixed: `storage/app/private/` answered with 403, from a built-in Laravel file route that was switched on. It is now switched off and returns 404. Severity was **WARNING**.
- Fixed: the server sent its exact PHP version (`X-Powered-By: PHP/8.5.13`). That header is now removed. Severity was **WARNING**.
- `APP_KEY` is empty in `.env.example`. The installer generates a new key on each PC.
- **File permissions:** the installer offers to restrict `.env`, `storage` and `public\uploads` to the current Windows user, Administrators and SYSTEM. Tested on a clean install.
  - Bug found: after that restriction, existing log files kept old permissions, so a restore could not write its log.
  - Fixed: the restriction now resets the permissions inside the folders, then checks that the app can still write its logs.
- **WARNING (this developer PC only):** the development copy here runs with `APP_DEBUG=true`, and its `.env` is readable by all Windows users. Neither is part of the client package, and the client's installer sets production values.

## 5. Roles and college isolation – PASS
- **Roles:** the 14 roles are enforced by permission middleware. Tests confirm that each role is refused outside its area. For example, Faculty gets 403 on fee invoices, and the Accountant gets 403 on backups.
- **Re-checked live on 2026-12-06:** the Accountant opens a fee receipt (PDF, 200) and is refused the backups page (403).
- **College isolation:**
  - College A staff cannot open College B records through any of 26 record URLs.
  - A college admin cannot give themselves Super Admin, and cannot move a user into another college.

## 6. Finance, records, documents – PASS
- 13 consistency checks were run on all 33 demo payments, with 0 problems found:
  - every payment has a receipt
  - each receipt amount matches its payment
  - no duplicate receipt, invoice or admission numbers
  - every successful payment has a ledger entry
  - no overpaid invoices
  - invoice totals equal the sum of their payments
- **Collection rules (checked in code):**
  - Collection runs in a database transaction and locks the invoice.
  - Payments above the outstanding balance are refused.
  - A cheque, DD, UPI or bank payment requires a reference number.
- **Documents and receipts:** these are served only through permission-checked routes, never as public files. Students see only their own receipts and marksheets (tested).

## 7. Backup and restore – FAIL → fixed → PASS
- **PASS:** a backup followed by a restore of the working database matched in all 84 tables, except the two tables that record the backup itself (expected; the rows before the snapshot are identical).
- **FAIL, fixed:** on a new PC, restoring into an empty or missing database failed, because the restore tried to write to the backup register before any tables existed. This is the main disaster-recovery case.
  - The restore now creates the database if needed and skips the register write when the tables are missing.
  - It was retested live on an empty database and on a missing one.
  - A permanent automated test now covers it.
- **PASS:** a restore with the wrong confirmation word cancels and changes nothing. A restore over existing data takes a safety backup first.
- **PASS:** the document backup (zip) restores. IMPORT works into an empty database, and OVERWRITE takes a safety export first.
- **NOT TESTED:** restoring a real college's live data. Only test databases were used.

## 8. START / STOP – PASS
- **START:** checks PHP and MySQL, prepares the database, starts the server and confirms HTTP 200. Started a second time, it reports "already running".
- **STOP:** an unrelated PHP program was running on port 8099. STOP closed only CampusSetuERP's own server processes (tracked by PID file and command line), and the unrelated program kept running in every test. MySQL is left running.

## 9. Firewall and scheduled backup – PASS (read-only); creating them: NOT TESTED
- Nothing was added to this PC's firewall or Task Scheduler.
- **Firewall rule (code review):** inbound TCP on the app port only, from the local subnet only, on Private and Domain profiles only (never Public). It is added only in LAN mode and only after the user confirms.
- **Daily backup task (checked with the new `taskpreview` action):**
  - Runs at 23:00 and starts later if the PC was off at that time.
  - Has a 2-hour limit, never runs twice at once and runs hidden.
  - Created only when the user answers Yes during installation, or runs `scripts\schedule-backup.bat` on purpose.
- **Uninstall:** removes only items named CampusSetuERP.
- **NOT TESTED:** actually creating the rule and the task. Doing so needs administrator approval on a real target PC.

## 10. Install and uninstall – PASS (same PC); fresh Windows PC: NOT TESTED
- **Install:** the final package was copied to a scratch folder and installed against a new database. Admin login, dashboard, backups page and backup creation all worked.
- **Uninstall:** with the final backup accepted and DELETE typed, the test database was removed, along with only CampusSetuERP's own items.
- **NOT TESTED:** a completely fresh Windows PC with a new XAMPP install.

## 11. PDF, Excel, printing, LAN
- **PASS:** every one of the 14 reports was tested on screen, as PDF and as Excel. The Excel files contain the college title and the data rows.
- **Fixed (efficiency):** each PDF was about 880 KB because whole fonts were embedded. Font subsetting brought a receipt down to 28 KB, and the extracted text (including the ₹ sign) is identical before and after.
- **PASS:** in LAN mode the app answered through the developer PC's own network address (HTTP 200).
- **NOT TESTED:**
  - opening the app from a second physical computer
  - physical printing and visual print layout (no PDF renderer on this machine)
  - load or capacity: the PHP built-in server handles one request at a time, which suits a small office. Capacity figures in the docs are guidance only.

## 12. Credentials in the package – FAIL → fixed → PASS
- **FAIL, fixed:** the seeders had fixed, publicly readable passwords: one admin fallback password and one shared password for every demo user.
  - The admin password is now typed during installation, or else generated at random. It is never stored and must be changed at first login.
  - Demo users get a random password, shown once.
- **PASS:**
  - the build's own check: no `.env`, tests, logs, backups, uploaded documents, dev packages, app keys or private keys
  - my separate scan: no secrets and no paths from this PC
  - the e-mail addresses found are package authors' public addresses in `composer.lock`, which is normal
- The package is 47.2 MB. It contains production libraries only (`composer install --no-dev`).

## 13. Licences – PASS
- **PHP libraries:** 78 MIT, 5 BSD-3-Clause, 2 BSD/GPL (dual-licensed), 1 Apache-2.0, and 3 LGPL (dompdf and its font and SVG libraries).
  - Every package includes its licence file.
  - dompdf is shipped unmodified with its licence, which LGPL allows.
- **Front end:** Bootstrap, Bootstrap Icons and Chart.js 4.4.4 are MIT.
- **Fonts:** DejaVu fonts use the free Bitstream Vera / DejaVu licence.
- Listed in `LICENSE.txt`.

## Open items for the client or on-site visit
1. Install on the college's real server PC and test from a second computer on the LAN.
2. Print one fee receipt, one certificate and one ID card on the college's printer.
3. Configure an SMTP mail provider, or "forgot password" e-mails will only be written to the log. Until then, use `scripts\reset-admin-password.bat`.
4. Allow the firewall rule and the daily backup task during installation (administrator approval).
5. Do not load demo data on the live system.
