# CampusSetuERP – Troubleshooting

**Version 1.0.0** · SAISCOM – AI SaaS LAB · saiscom.in

First, run **Start menu → CampusSetuERP → Tools → System Check**. It checks the services, the web address, the database, the backup task and the firewall, and names the problem.

Log files: `C:\ProgramData\CampusSetuERP\Logs`

| Folder | Contents |
|---|---|
| `installer` | Setup, upgrade, backup and restore logs |
| `app` | Application errors (laravel-*.log) |
| `web` | Web server errors (apache-error.log, php-error.log) |
| `database` | Database server errors (mariadb-error.log) |

## During setup

| Message | What to do |
|---|---|
| *Windows protected your PC* | Click **More info → Run anyway**. The setup file is not code-signed. |
| *Setup cannot reach the internet* | Setup must download PHP, MariaDB and the Visual C++ runtime once. Connect to the internet and click **Install** again. |
| *Downloading … failed* / checksum | The download was interrupted or altered. The file was not used. Click **Install** again. If it repeats, a proxy or antivirus may be changing downloads. |
| *Port 8000 is already used* | Another program uses that port. Go back and enter another port, for example 8080. |
| *Setup could not finish: …* | Fix the cause shown, then run CampusSetuERP-Setup.exe again. It continues safely and keeps all data. Send the `Logs\installer` folder to support if it repeats. |
| *Security check failed* | A runtime file did not match its official checksum or signature and was not used. Run setup again. |
| PowerShell blocked by policy | Your organisation's Group Policy may block PowerShell scripts (AllSigned). Ask IT to allow it during setup. |

## Everyday problems

| Problem | What to do |
|---|---|
| Browser says *This site can't be reached* on the server | Double-click **Start CampusSetuERP**. If a service does not start, run **System Check** and look at `Logs\web\apache-error.log` and `Logs\database\mariadb-error.log`. |
| Other computers cannot connect | 1) Does it open on the server itself? 2) Is the server network **Private** (Settings → Network)? 3) Was the firewall rule approved? Run setup again and tick it. 4) Did the server's IP address change? Run **System Check** to see the current address and ask IT for a fixed IP. |
| Forgot the admin password | On the server: **Start menu → CampusSetuERP → Tools → Reset a User Password**, enter `admin`, type a new password twice. |
| Account locked after wrong passwords | Wait 1 minute and try again, or reset the password as above. |
| Backup failed | Run **Backup CampusSetuERP** and read the message. Check free disk space. The log is in `Logs\installer\backup-*.log`. |
| "Forgot password" e-mails do not arrive | E-mail is in log mode until an SMTP account is configured (CONFIGURATION in the user documentation). Use *Reset a User Password* meanwhile. |
| Very slow | Restart the server PC. Check free disk space and RAM (8 GB recommended for a server). |

## Port already in use after installation

If another program later takes the CampusSetuERP port, run **CampusSetuERP-Setup.exe** again (repair) and choose a different port on the *Network and backup* page. Data is kept.

## Getting help

Contact SAISCOM – AI SaaS LAB (https://saiscom.in). Send:

1. a screenshot of **System Check**;
2. the folder `C:\ProgramData\CampusSetuERP\Logs` as a zip. Do **not** send the `Configuration` folder: it contains the database password.
