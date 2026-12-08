# CampusSetuERP – Installation Guide (Windows)

This guide is written for office staff. **No programming is needed.** Follow the steps in order.

## Part A – Install XAMPP (one time)
1. Download **XAMPP for Windows** with **PHP 8.2 or newer** from https://www.apachefriends.org.
2. Run the installer. Keep the default folder, **`C:\xampp`**. Leave the components ticked (Apache, MySQL, PHP, phpMyAdmin).
3. At the end, open the **XAMPP Control Panel** and click **Start** next to **MySQL**. It should turn green.
   - Tip: click **Config → Service and Port Settings** and tick *Autostart* for MySQL, so it starts with Windows.
   - Apache is **not** needed for CampusSetuERP.

## Part B – Install Composer (one time, only if the `vendor` folder is missing)
The delivery package already contains the `vendor` folder, so you can **normally skip this part**. If the installer reports "vendor folder missing":
1. Download **Composer-Setup.exe** from https://getcomposer.org/download/.
2. Run it. When asked for PHP, choose `C:\xampp\php\php.exe`.

## Part C – Copy CampusSetuERP
1. Copy the **CampusSetuERP** folder from the delivery package to the computer. Recommended locations:
   - `C:\CampusSetuERP`, or
   - `C:\xampp\htdocs\CampusSetuERP` (this also works; a protection file stops Apache from showing its files).
2. Do not rename the folders inside it.

## Part D – Run the installer
1. Open the CampusSetuERP folder.
2. Double-click **INSTALL-CAMPUSSETUERP.bat**. A blue/black window opens.
3. Answer the questions:

| Question | What to answer |
|----------|----------------|
| Enable them automatically in php.ini? (only shown if something is missing) | **Y** (a backup copy of `php.ini` is kept) |
| MySQL root password | Press **Enter** if you never set one (XAMPP default) |
| The database already contains data (only on re-install) | **1** = keep data and update (safe). **2** = erase everything (you must type ERASE; a backup is made first). **3** = cancel |
| Super Admin e-mail | The e-mail of the person who will manage the system |
| Super Admin password (twice) | At least 8 characters with letters **and** numbers. **Write it down safely.** |
| Load DEMO data? | **N** for a live college. **Y** only on a training computer. The demo password is then shown on screen – write it down. |
| Schedule daily backup at 11 PM? | **Y** (recommended) |
| Create desktop shortcuts? | **Y** |
| Restrict access to these files now? | **Y** (recommended). Only this Windows user and administrators can then read the configuration, documents and backups. Answer **N** only if several different Windows accounts must start CampusSetuERP. |

4. Wait for **INSTALLATION COMPLETE**. The window ends with a system check. Every line should say `[OK]`.
5. Press any key to close.

## Part E – Start and log in
1. Double-click **START-CAMPUSSETUERP.bat** (or the desktop shortcut **Start CampusSetuERP**).
2. Your browser opens **http://127.0.0.1:8000**.
3. Log in with the Super Admin e-mail (or the username **admin**) and the password you chose.
4. You may close the black window. CampusSetuERP keeps running until you use **STOP-CAMPUSSETUERP.bat** or restart the computer.

## Part F – First setup inside the application (Super Admin)
1. **Institution → Trusts / Colleges**: create your trust and college(s). Each new college automatically gets default grades, leave types, fee heads, account heads and certificate types.
2. **System Settings**: enter the college details, upload the **college logo** and **trust logo**, and select the **current academic year**.
3. **Academics**: departments, courses, semesters, classes, divisions, subjects.
4. **Users & Security → Users**: create a login for each staff member and give them the correct role.
5. **Fees → Fee Structures**: create the fee structure for each course and year.
6. Run **CHECK-SYSTEM.bat** once more, and take a first backup with **BACKUP-DATABASE.bat**.

## Other computers in the college
See **LAN_SETUP_GUIDE.md**.

## Files you will use
| File | Purpose |
|------|---------|
| START-CAMPUSSETUERP.bat | Start the system (also starts MySQL if needed) |
| STOP-CAMPUSSETUERP.bat | Stop the system safely (other programs are not touched) |
| CHECK-SYSTEM.bat | Health check – shows [OK] / [WARN] / [FAIL] |
| BACKUP-DATABASE.bat | Back up the database and uploaded documents now |
| RESTORE-DATABASE.bat | Restore a backup (asks you to type RESTORE) |
| INSTALL-CAMPUSSETUERP.bat | First installation, or update after receiving a new version |
| scripts\export-database.bat / import-database.bat | Move the database to another computer |
| scripts\enable-lan-access.bat | Allow other computers on the office network |
| scripts\schedule-backup.bat | Create the 11 PM daily backup task (if the PC is off at 11 PM, it runs when the PC is next switched on) |
| scripts\reset-admin-password.bat | Reset a forgotten password (server PC only) |
| UNINSTALL-CAMPUSSETUERP.bat | Remove CampusSetuERP from Windows (see below) |

## Uninstalling
1. Double-click **UNINSTALL-CAMPUSSETUERP.bat** (right-click → *Run as administrator* if a LAN firewall rule was added).
2. Type **Y** to continue. Accept the **final backup** (recommended).
3. The uninstaller stops CampusSetuERP and removes **only** its own items: the daily backup task, the "CampusSetuERP" firewall rule and the two desktop shortcuts.
4. It then asks about the database. Press **Enter to KEEP it**, or type **DELETE** to delete it permanently.
5. Copy the folder `storage\app\backups` to a safe place, then delete the CampusSetuERP folder.
XAMPP is not removed, because other programs may use it.

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
