# CampusSetuERP – Administrator Manual

For the **Super Admin**, **Trust Admin** and **College Admin**.

---

## 1. Who sees what
CampusSetuERP keeps each college's data **separate**:

| Role | Scope |
|------|-------|
| Super Admin | Every trust, every college, every module, including Backup & Restore |
| Trust Admin | All colleges of their trust |
| College Admin and all other staff | Only their own college |
| Student | Only their own profile, fees, attendance, results and timetable |

A user who tries to open a record of another college (for example by changing a number in the address bar) gets an *Access denied / Not found* page.

## 2. The 14 roles
| Role | Main work |
|------|-----------|
| Super Admin | Everything; system backup and restore |
| Trust Admin | Trust-level setup, colleges, users, reports across colleges |
| College Admin | Day-to-day administration of one college |
| Principal | Final admission approval, result publishing, concessions, certificates, oversight reports |
| Admission Officer | Applications, merit lists, admission confirmation |
| Document Verification Officer | Approve / reject admission documents |
| Eligibility Officer | Eligibility decision |
| Accountant | Fee structures, fee collection, receipts, cancellations, accounts, payroll payment |
| HOD | Department academics, attendance, marks, leave approval |
| Faculty | Attendance and marks entry |
| Examination Officer | Exams, marks, results, publishing |
| Librarian | Books, issue / return, fines |
| HR Manager | Employees, staff attendance, leave, payroll |
| Student | Student self-service portal |

**Changing what a role can do:** Users & Security → **Roles** → *Permissions*. Tick or untick the permissions and save. Be careful: unticking a permission immediately hides the matching menus from every user with that role.

## 3. Users
- **Users & Security → Users → New User:** name, e-mail, optional username, phone, role(s) and college(s). The password must have at least 8 characters, including letters and numbers.
- Tick **Must change password** so the user picks their own password at first login.
- **Reset password:** edit the user and enter a new temporary password.
- **Deactivate** a user who leaves. They are logged out at once and can no longer log in. Their history is kept.
- An admin cannot give anyone a role higher than their own (for example, a College Admin cannot create a Super Admin).
- Staff logins can also be created from **Staff & HR → Employee → Create Login**.

## 4. College setup and branding
- **Institution:** trusts, colleges, campuses (Super Admin / Trust Admin).
- **System Settings:**
  - **College details:** name, short name, university, affiliation, principal, address, phone, e-mail, website and the **college logo**.
  - **Trust details:** trust name, registration number, chairman, address and the **trust logo**.
  - **Current academic year.**
  - **Number formats** for applications, admissions and student IDs. `{CODE}` = college code, `{YEAR}` = year, `{SEQ:5}` = running number with 5 digits.
  - **Receipt** prefix, footer text and signatory; **library** loan days, fine per day and maximum books; **exam** maximum ATKT subjects; **certificate** signatory.
  - **Online admission** on / off, and the applicant instructions.
- Logos appear on the login page, menus, receipts, marksheets, certificates and PDF reports.

## 5. Masters
Masters are found in the menu of the module they belong to:
- **Institution:** trusts, colleges, campuses
- **Academics:** academic years, departments, courses, semesters, classes, divisions, subjects, faculty allocation, timetables, academic calendar
- **Examinations:** grade scale · **Fees:** fee categories · **Accounts:** account heads, bank accounts
- **Staff & HR:** designations, leave types · **Library:** book categories · **Certificates:** certificate templates

A master that is **still in use** (for example a course that has students) cannot be deleted. The system names the records that use it. Deactivate it instead.

## 6. Security features (built in)
- Passwords are stored encrypted (bcrypt hashes); nobody, including admins, can read them.
- Login lock after 5 wrong attempts; every login and failed attempt is recorded (**Users & Security → Login History**).
- All important actions (create / edit / delete / approve / cancel) are recorded in **Activity Logs** with user, time and IP address.
- Every form has protection against forged requests (CSRF), and the server sends secure browser headers.
- Uploads accept only PDF / JPG / PNG up to 5 MB and are checked by content, not just by name. Student documents are stored outside the public folder and served only to authorised users.
- Sessions expire after 120 minutes without activity.

## 7. Backups (Super Admin)
| Method | How |
|--------|-----|
| Automatic | Every day at 11:00 PM (Windows task "CampusSetuERP Daily Backup", runs hidden). If the PC was off at 11 PM, it runs as soon as the PC is switched on again. Check with CHECK-SYSTEM.bat → "Last database backup". |
| Manual | BACKUP-DATABASE.bat, or **Backup & Restore → Back up database / documents** in the web screen |
| Restore | RESTORE-DATABASE.bat, or **Backup & Restore → Restore** (needs your password and typing RESTORE) |
| Off-site copy | **Download** from the web screen, or copy `storage\app\backups\` to a pen drive / cloud drive every week |

Backups older than 30 days are removed automatically (`BACKUP_KEEP_DAYS` in `.env`). Always test a restore on a spare computer once a term.

## 8. Going live checklist
1. Installed with **no demo data** (or reinstalled with option 2 after training).
2. `.env` shows `APP_ENV=production` and `APP_DEBUG=false` (the installer sets these).
3. The Super Admin password is strong and known only to the responsible person. (Forgotten? `scripts\reset-admin-password.bat` on the server PC.)
4. Every staff member has their **own** login with the correct role.
5. The daily backup is scheduled, and an off-site copy is planned.
6. CHECK-SYSTEM.bat shows no `[FAIL]`.
7. File access restricted during installation (or later with `powershell -ExecutionPolicy Bypass -File scripts\campussetu.ps1 -Action secure`).

## 9. E-mail and SMS
By default, e-mail and SMS are only **recorded** (Notifications → Message Logs) and not sent. To actually send them, your IT person or SAISCOM fills in the `MAIL_...` and `SMS_...` lines in `.env` with the provider details (see CONFIGURATION.md), then restarts CampusSetuERP.

## 10. Updating to a new version
1. Take a backup (BACKUP-DATABASE.bat).
2. Run STOP-CAMPUSSETUERP.bat.
3. Copy the new version's files over the old folder, **except** `.env` and the `storage` folder (keep yours).
4. Run INSTALL-CAMPUSSETUERP.bat and choose **1 – keep data and update**.
5. Run START-CAMPUSSETUERP.bat.

## 11. Licence
Super Admin or Trust Admin: **Administration → Licence**.
1. Paste the licence key from the SAISCOM licence letter or e-mail (it starts with `CSELIC1.`), or choose the `.lic` file.
2. Click **Check licence key** and check the name, Tenant ID, colleges and end date shown.
3. Type your password, tick the box and click **Activate licence**.

To renew, enter the new key the same way. If SAISCOM asks for the **Installation ID**, copy it from the same page.
A reminder appears 30 days before the end date, followed by 30 days of grace. **Your data is never locked:** login, records, backup, restore and export always keep working.

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
