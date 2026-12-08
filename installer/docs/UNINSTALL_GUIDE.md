# CampusSetuERP – Uninstall Guide

**Version 1.0.0** · SAISCOM – AI SaaS LAB · saiscom.in

## How to uninstall

**Start menu → CampusSetuERP → Uninstall CampusSetuERP**, or **Settings → Apps → CampusSetuERP → Uninstall**.

The uninstaller asks:

1. **Keep the college data on this computer?**
   - **Yes (recommended)**: the program is removed. The database, documents, configuration and backups stay in `C:\ProgramData\CampusSetuERP`. Installing CampusSetuERP again later uses them automatically.
   - **No**: you are asked to confirm.
2. **Permanently delete all CampusSetuERP data?** (shown only if you answered No). **No** is the default.
   - If you confirm, a **final backup** is taken first. If that backup fails, the data is **not** deleted.
3. **Also delete all backup files?** **No** is the default and recommended. Answer Yes only if you have copies elsewhere.

Student records and backups are never deleted without these explicit confirmations. A silent uninstall (`/SILENT`) always keeps all data.

## What is always removed

- The program folder `C:\Program Files\CampusSetuERP`
- The two Windows services **CampusSetuERP Web Server** and **CampusSetuERP Database** (only these; no other service is stopped)
- The Windows Firewall rule(s) in the group **CampusSetuERP**
- The scheduled task **CampusSetuERP Daily Backup**
- Desktop and Start menu shortcuts

## What is never removed

- Other programs, including any XAMPP, MySQL or Apache installed separately
- The Microsoft Visual C++ runtime (other programs may use it)

## Removing the kept data later

If you kept the data and later want to remove it: copy the `Backups` folder somewhere safe, then delete `C:\ProgramData\CampusSetuERP` as an administrator.
