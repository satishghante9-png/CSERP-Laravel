# CampusSetuERP – Installation Guide

**Version 1.0.0** · SAISCOM – AI SaaS LAB · saiscom.in

You need **one file**: `CampusSetuERP-Setup.exe`. You do **not** need XAMPP, PHP, MySQL or Composer: setup installs everything itself.

## Before you start

| Item | Requirement |
|---|---|
| Windows | Windows 10 (version 1809 or newer) or Windows 11, 64-bit |
| Memory | 4 GB RAM minimum; 8 GB recommended for a College Server |
| Disk | 2 GB free on drive C: (more as documents and backups grow) |
| Account | A Windows **administrator** account |
| Internet | Needed **during setup only**, to download about 150 MB (PHP, MariaDB database, Microsoft Visual C++ runtime). Afterwards CampusSetuERP works without internet. |

Every downloaded file is checked against its official SHA-256 checksum before it is used. A file that does not match is never run.

## Step by step

1. Double-click **CampusSetuERP-Setup.exe**. Click **Yes** when Windows asks for permission.
   - If a blue window says *"Windows protected your PC"*, click **More info**, then **Run anyway**.
2. **Welcome** and **Licence**: read, accept, click **Next**.
3. **Installation type**: choose one.
   - **Standalone PC**: only this computer uses CampusSetuERP.
   - **College Server**: this computer is the central server. Other computers on the college network open CampusSetuERP in a web browser. See SERVER_SETUP_GUIDE.
4. **College details**: college name, trust / society name and college e-mail.
5. **Administrator account**: the administrator e-mail and a password (at least 8 characters, letters and numbers). The username is **admin**. Write the password down and keep it safe: setup does not store it anywhere.
6. **Network and backup**:
   - **Web port**: keep **8000** unless setup says it is in use (then try 8080).
   - **Allow other computers on the college network** (College Server only).
   - **Firewall rule**: tick to approve. It opens only the web port, only for the local network. The database is never opened.
   - **Daily backup**: tick to approve the Windows scheduled task (every day at 11:00 PM).
   - **Start automatically with Windows**: recommended.
7. **Ready to install**: click **Install**. Setup downloads what is missing (progress is shown), installs and checks everything. This takes 5–15 minutes.
8. **Finish**: setup shows the web address. Tick **Open CampusSetuERP now** and click **Finish**.

## After installation

- Log in with **admin** (or the administrator e-mail) and your password.
- First steps: **Masters → Colleges** (logo, address), **Academic years**, **Departments**, **Courses**, **Classes**, **Fee heads**. Then create staff user accounts under **Users**.
- Desktop shortcuts:

| Shortcut | What it does |
|---|---|
| CampusSetuERP | Starts CampusSetuERP if it is stopped, then opens it in the web browser (Standalone: `http://localhost:PORT`; College Server: the network address other computers use) |
| Start CampusSetuERP | Starts the CampusSetuERP services |
| Stop CampusSetuERP | Stops **only** the CampusSetuERP services |
| Backup CampusSetuERP | Backs up the database, documents and configuration now and checks each file (asks for administrator approval). It never deletes older backups |

- **Start menu → CampusSetuERP → Tools** also has *Restore from Backup*, *Verify Latest Backup*, *System Check*, *Reset a User Password* and *Open Data Folder*.

## Where things are stored

| Folder | Contents |
|---|---|
| `C:\Program Files\CampusSetuERP` | The program (replaced on upgrade) |
| `C:\ProgramData\CampusSetuERP\Database` | The college database |
| `C:\ProgramData\CampusSetuERP\Documents` | Uploaded student documents and logos |
| `C:\ProgramData\CampusSetuERP\Backups` | Backups. The daily backup removes backups older than 30 days; the Backup shortcut never deletes any |
| `C:\ProgramData\CampusSetuERP\Logs` | Log files for support |
| `C:\ProgramData\CampusSetuERP\Configuration` | Settings, application key, database password |
| `C:\ProgramData\CampusSetuERP\Runtime` | PHP, Apache and MariaDB |

Only Windows administrators can open the data folder. Other Windows users on the computer cannot read student documents or the configuration.

## Copy backups off the computer

Backups on the same disk do not protect against a disk failure or theft. **Every week**, copy `C:\ProgramData\CampusSetuERP\Backups` to a USB drive or another computer.

## Repair

Run **CampusSetuERP-Setup.exe** again. It keeps all data, does not ask for college details or the password again, and repeats every installation step.
