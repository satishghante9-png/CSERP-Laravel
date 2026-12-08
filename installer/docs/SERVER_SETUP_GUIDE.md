# CampusSetuERP – College Server Setup Guide

**Version 1.0.0** · SAISCOM – AI SaaS LAB · saiscom.in

In **College Server** mode one Windows computer holds the program, the database and all student documents. Staff on other computers use a web browser only. They keep no copy of the database.

```
 Office PC 1 ─┐
 Office PC 2 ─┼── college network (LAN) ──  SERVER PC: CampusSetuERP (web server + database + documents)
 Laptop      ─┘                             http://192.168.1.100:8000
```

## 1. Choose the server computer

- A desktop that stays **switched on** during college hours, connected by **network cable** (more reliable than Wi-Fi).
- Windows 10/11 64-bit, 8 GB RAM recommended, enough disk for documents and backups.
- A UPS (power backup) is strongly recommended. A sudden power cut can damage the database.
- Ask your network administrator for a **fixed IP address** (or a DHCP reservation) for this computer. If the address changes, other computers lose the bookmark.

## 2. Make the network "Private"

Windows blocks incoming connections on networks marked **Public**.

Settings → Network & Internet → (your connection) → **Network profile: Private**.

## 3. Install

Run **CampusSetuERP-Setup.exe** on the server and choose **College Server** (see INSTALLATION_GUIDE). On the *Network and backup* page:

- keep **Allow other computers on the college network** ticked;
- tick **I approve a Windows Firewall rule**. This allows only the web port, only from the local network, and only on Private or Domain networks. The database port is never opened: the database listens on this computer only (127.0.0.1);
- tick the **daily backup**.

At the end, setup shows the address for other computers, for example:

```
http://192.168.1.100:8000
```

You can also use the computer name, for example `http://SERVER-PC:8000`.

## 4. Connect the other computers

On each office computer:

1. Open Chrome, Edge or Firefox.
2. Type the server address, for example `http://192.168.1.100:8000`.
3. Log in with the user account the administrator created for that person.
4. Bookmark the page or drag it to the desktop.

Nothing is installed on these computers.

## 5. Startup and shutdown

- The server starts CampusSetuERP automatically when Windows starts: two Windows services, **CampusSetuERP Database** and **CampusSetuERP Web Server**. Nobody needs to log in on the server.
- **Stop CampusSetuERP** on the server stops only these two services. Other programs keep running. Staff cannot use CampusSetuERP until it is started again.
- Before shutting the server down, ask staff to save their work. Windows stops the services cleanly when it shuts down.

## 6. Security checklist

| Item | How CampusSetuERP handles it |
|---|---|
| Database | Listens on 127.0.0.1 only; never reachable from the network |
| Database account | The application uses its own restricted account (one database only), never the database root account |
| Configuration and documents | `C:\ProgramData\CampusSetuERP` is readable by Windows administrators and the CampusSetuERP services only |
| Web server | Serves only the public web folder; program files, configuration and documents are never served directly |
| Firewall | One rule, web port only, local subnet only, Private/Domain profiles only |
| Web access | Limited to private network addresses (10.x, 172.16–31.x, 192.168.x) |

Do **not** forward the port on the internet router. CampusSetuERP is meant for the college network. For access from outside, ask your IT provider for a VPN.

## 7. Backups on the server

- Daily at 11:00 PM (database, documents and configuration), kept 30 days. If the computer was off, the backup runs at the next start.
- Every week, copy `C:\ProgramData\CampusSetuERP\Backups` to a USB drive kept **off site**.
- Monthly: **Start menu → CampusSetuERP → Tools → Verify Latest Backup**. It test-restores the latest backup into a temporary database and reports the table and record counts.

## 8. Moving to a new server computer

1. On the old server: **Backup CampusSetuERP**, then copy the newest `db-…sql`, `documents-…zip` and `config\config-…zip` from the Backups folder to a USB drive.
2. On the new computer: install with **CampusSetuERP-Setup.exe** (College Server). Use any temporary administrator password.
3. Copy the three files into `C:\ProgramData\CampusSetuERP\Backups`. Put the config zip into the `Backups\config` subfolder.
4. **Start menu → CampusSetuERP → Tools → Restore from Backup**. Choose the database backup, answer **Y** for documents and **Y** for *Replacement computer*, then type **RESTORE**.
5. Log in with the old accounts and passwords. Give the new address to the staff.
