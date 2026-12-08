# CampusSetuERP – Upgrade Guide

**Version 1.0.0** · SAISCOM – AI SaaS LAB · saiscom.in

## How to upgrade

1. Ask staff to save their work and log out (the upgrade stops CampusSetuERP for a few minutes).
2. On the server (or standalone PC), double-click the new **CampusSetuERP-Setup.exe**.
3. Setup recognises the existing installation. It does **not** ask for college details or the administrator password again. Check the network and backup page and click **Install**.
4. Setup then:
   1. stops the CampusSetuERP web server;
   2. takes a **full safety backup** (database, documents, configuration) with the version that is still installed. **If this backup fails, setup stops and changes nothing**;
   3. replaces the program files in `C:\Program Files\CampusSetuERP`;
   4. downloads a newer PHP / MariaDB only if the new version needs it (checksums verified);
   5. takes another database backup, then updates the database structure (migrations);
   6. starts CampusSetuERP and checks that the login page answers.

## What is preserved

| Item | Preserved? |
|---|---|
| Database (students, fees, receipts, everything) | Yes |
| Uploaded student documents and logos | Yes |
| Configuration (application key, database password, port, LAN setting) | Yes |
| Backups | Yes, and two new safety backups are added |
| User accounts and passwords | Yes |

Data lives in `C:\ProgramData\CampusSetuERP` and is never touched by the program file update.

## Rollback (if something goes wrong)

The safety backups are in `C:\ProgramData\CampusSetuERP\Backups` (newest `db-campussetuerp-….sql` and `documents-….zip` from the time of the upgrade). The previous configuration is saved as `Backups\config\pre-upgrade-….env`.

1. Run the **previous** `CampusSetuERP-Setup.exe` (keep every setup file you were given). It reinstalls the previous program version and keeps the data folder.
2. **Start menu → CampusSetuERP → Tools → Restore from Backup**: choose the backup taken just before the upgrade and type **RESTORE**.
3. Contact SAISCOM support with the log files from `C:\ProgramData\CampusSetuERP\Logs\installer`.

If the database update itself fails, setup reports it and leaves the data as it was before the update. A backup from just before is always available.

## Good practice

- Keep a copy of every CampusSetuERP-Setup.exe version you install.
- Run **Verify Latest Backup** before a major upgrade.
- Upgrade outside college hours.
