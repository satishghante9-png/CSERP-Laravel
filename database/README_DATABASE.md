# CampusSetuERP – Database Guide

CampusSetuERP stores its data in a MySQL or MariaDB database (the one that comes with XAMPP). The default database name is **`campussetuerp`**.

## 1. The source of truth

| Item | Purpose |
|------|---------|
| `database/migrations/` | **Source of truth.** Every table, column, index and foreign key is defined here. The installer runs these. |
| `database/schema.sql` | A structure-only copy exported from a real, migrated database. Use it to inspect tables, or to create an empty structure in phpMyAdmin. It has no data and no `CREATE DATABASE` or `USE` line, so you choose the target database yourself. |
| `database/seeders/` | Start-up data: roles and permissions, default settings, the Super Admin, and optional demo data. |

If you change the structure, write a new migration. Then regenerate `schema.sql` with `scripts\export-database.bat` (option **2**). Never edit `schema.sql` by hand.

## 2. Tables (84)

| Area | Tables |
|------|--------|
| Framework | users, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs, migrations |
| Institution | trusts, colleges, campuses, academic_years, departments, courses, semesters, classes, divisions, subjects |
| Security / system | roles, permissions, permission_role, role_user, settings, activity_logs, login_histories, sequences |
| Staff / HR | designations, employees, staff_attendance, leave_types, leaves, salary_structures, payroll_records |
| Admissions | admission_applications, admission_documents, document_verifications, eligibility_records, admission_approvals, merit_lists, merit_list_entries |
| Students | students, student_addresses, student_parents, student_documents, student_enrollments, student_histories |
| Academics / exams | academic_calendar_events, faculty_allocations, timetables, timetable_entries, attendance, attendance_records, grades, examinations, exam_subjects, marks, results |
| Fees / accounts | fee_categories, fee_structures, fee_structure_items, fee_installments, student_invoices, student_invoice_items, bank_accounts, account_heads, payments, payment_receipts, concessions, scholarships, incomes, expenses, account_transactions |
| Library | book_categories, books, book_issues, book_returns, library_fines |
| Certificates / communication / backup | certificate_types, certificates, system_notifications, notification_reads, message_logs, backups |

Design rules followed throughout:
- **InnoDB** engine, `utf8mb4` character set, with foreign keys between related tables.
- **College isolation:** every college-owned table has a `college_id` column. The application automatically limits each user to the college(s) they are allowed to see.
- **Soft delete:** users, students, employees, applications, invoices, incomes, expenses, books, certificates, examinations and the institution masters (trusts, colleges, campuses, departments, courses, subjects, fee structures) have a `deleted_at` column. Deleting one only hides it, so history is never lost. A record still in use (for example a course that has students) cannot be deleted.
- **Unique numbers:** application, admission, receipt and invoice numbers come from the `sequences` table inside a database transaction, so they never repeat.
- **Money:** amounts are stored as exact decimals (`DECIMAL(12,2)`, and `DECIMAL(14,2)` for bank opening balances and ledger entries), never as floating-point numbers. Every payment, income and expense is also posted to `account_transactions` (the cash and bank books).

## 3. Seeders

| Seeder | What it loads | When |
|--------|---------------|------|
| `RolePermissionSeeder` | 14 roles and all permissions | Always (installer) |
| `SettingsSeeder` | Default number formats, receipt text, library and exam rules | Always |
| `AdminUserSeeder` | The Super Admin. The e-mail and password are typed during installation and never stored in a file. | Always |
| `DemoDataSeeder` | Two sample colleges, with students, fees, staff and books, for training. Demo users get a random password that is shown on screen when the demo data is loaded (or the value of `DEMO_PASSWORD` in `.env`). | **Only if you answer Yes** during installation. Never load it on a live system. |

## 4. Everyday tasks (double-click files)

| Task | File | Safety |
|------|------|--------|
| Back up now | `BACKUP-DATABASE.bat` | Saves to `storage\app\backups\`. Old backups are removed after `BACKUP_KEEP_DAYS` (30 by default). |
| Restore a backup | `RESTORE-DATABASE.bat` | Lists the backups and asks you to type **RESTORE**. |
| Export (to move to another PC) | `scripts\export-database.bat` | Option 1 = full export to `database\exports\`. Option 2 = structure only, written to `schema.sql`. |
| Import a .sql file | `scripts\import-database.bat` (or drag a .sql file onto it) | If the database already has tables you must type **OVERWRITE**, and a safety export is made first. |
| Daily automatic backup | `scripts\schedule-backup.bat` | Creates the Windows task "CampusSetuERP Daily Backup", which runs at 11:00 PM. |

The Super Admin can also back up, download and restore from the web screen **Backup & Restore**. A restore there needs the admin's own password and typing RESTORE.

**Keep a copy off the computer.** Copy the newest file from `storage\app\backups\` to a pen drive or cloud drive at least once a week.

## 5. Manual alternative (phpMyAdmin)

1. Open `http://localhost/phpmyadmin` (Apache and MySQL must be running in the XAMPP Control Panel).
2. Create a database named `campussetuerp` with collation `utf8mb4_unicode_ci`.
3. Select it, open **Import**, and choose your backup `.sql` file.
4. Afterwards, run `INSTALL-CAMPUSSETUERP.bat` and pick option **1 (keep data)** so the structure is brought up to date.
