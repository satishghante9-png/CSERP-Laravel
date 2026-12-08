# CampusSetuERP – Troubleshooting

**First step for any problem:** double-click **CHECK-SYSTEM.bat**. Read every `[FAIL]` or `[WARN]` line; each one says what to do.

## Starting and stopping
| Problem | Solution |
|---------|----------|
| START window says **"MySQL could not be started"** | Open the XAMPP Control Panel and click **Start** next to MySQL. If it turns red, click **Logs** and see the MySQL section below. |
| **"Port 8000 is already used by another program"** | Another program is using the port. Restart the computer and start again. If it still fails, open `.env` with Notepad, change `SERVER_PORT=8000` to `SERVER_PORT=8080` and `APP_URL` to `http://127.0.0.1:8080`, save, and start again. |
| **"The web server did not start"** | The message shows details from `storage\logs\server-error.log`. Run CHECK-SYSTEM.bat. |
| **"The database is not ready (MISSING / EMPTY)"** | Run INSTALL-CAMPUSSETUERP.bat. |
| Browser shows **"This site can't be reached"** | CampusSetuERP is not running. Double-click START-CAMPUSSETUERP.bat. |
| I closed the black window. Is it still running? | Yes. It keeps running in the background until STOP-CAMPUSSETUERP.bat or a restart. |
| STOP says "not running" | That is fine. Nothing needed to be stopped. |

## MySQL (XAMPP)
| Problem | Solution |
|---------|----------|
| MySQL turns red / stops immediately | Usually caused by an improper shutdown. 1) Restart the computer and try again. 2) If it still fails, contact support with a screenshot of the XAMPP **Logs** window. **Do not delete the `mysql\data` folder.** |
| "Port 3306 in use" | Another MySQL is installed (for example MySQL Workbench Server). Stop that service or uninstall it. |
| "Cannot connect to MySQL. Check DB_USERNAME / DB_PASSWORD" | Someone set a MySQL root password. Put it after `DB_PASSWORD=` in `.env` (Notepad) and save. |

## Login
| Problem | Solution |
|---------|----------|
| "Invalid login details" | Check Caps Lock. You can use the e-mail **or** the username. |
| "Too many login attempts" | Wait the number of seconds shown, then try again. |
| "Your account is deactivated. Contact the administrator." | An admin must re-activate the user (Users & Security → Users → Edit). |
| Super Admin password forgotten | On the **server PC**, open the `scripts` folder and double-click **reset-admin-password.bat**. Press Enter to accept `admin` (or type the e-mail), then type the new password twice. The account is also re-activated. Passwords cannot be read from the database, only replaced. |
| START fails with "Access denied" / permission errors after installing | File access was restricted to the Windows user who installed CampusSetuERP. Log in to Windows as that user (or an administrator). |
| "Forgot password" e-mail never arrives | E-mail sending is off until a mail provider is set up (CONFIGURATION.md, E-mail). Until then, ask the College Admin to reset the password (Users & Security → Users → Reset password). |
| Asked to change password after login | Normal for new users and after a reset. Choose a new password with letters and numbers (min 8). |
| "Page expired" (419) | The page was open too long. Press **F5** (refresh) and submit again. |

## Daily use
| Problem | Solution |
|---------|----------|
| A menu is missing | Your role does not include it. Ask the College Admin. |
| "Access denied" (403) | You do not have permission for that page or record (for example another college's data). |
| "Select a college first" | Choose the college in the selector at the top of the screen. |
| Upload refused | Only PDF, JPG or PNG files of at most 5 MB are allowed. Scan at a lower resolution, or save the scan as PDF. |
| "Cannot be deleted because it is still used by …" | The record is in use. Deactivate it instead of deleting it. |
| Receipt / PDF does not open | Allow pop-ups for the CampusSetuERP address, or check the browser's Downloads. |
| Excel file does not open | Use Microsoft Excel 2010+ or LibreOffice Calc. |
| Screens are slow | Close other heavy programs on the server PC. Use a wired network connection. |

## Other computers (LAN)
See **LAN_SETUP_GUIDE.md**, section "Problems?".

## Backup and restore
| Problem | Solution |
|---------|----------|
| CHECK-SYSTEM shows "Daily automatic backup is NOT scheduled" | Run `scripts\schedule-backup.bat`. |
| "mysqldump not found" | Set `MYSQL_BIN_PATH` in `.env` to the XAMPP folder, e.g. `MYSQL_BIN_PATH=C:/xampp/mysql/bin`. |
| Scheduled backup did not run | A missed 11 PM backup runs when the PC is next switched on; check `storage\logs\backup-task.log`. If the task was created on an older version, run `scripts\schedule-backup.bat` again. Take a manual backup with BACKUP-DATABASE.bat. |
| Restore failed | Before every restore, a safety backup of the current data is saved in `storage\app\backups\` (the newest `db-…sql` file from just before the restore). Read the error message. If the data looks wrong afterwards, restore that safety backup with RESTORE-DATABASE.bat. Contact support if needed. |

## Where are the log files?
- `storage\logs\laravel-YYYY-MM-DD.log` – application errors
- `storage\logs\server.log` and `server-error.log` – the web server started by START
- `storage\logs\backup-task.log` – scheduled backups

Send these files to SAISCOM support when you report a problem. They are not meant to contain passwords, but they can contain student names, so share them only with support.

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
