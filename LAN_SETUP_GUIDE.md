# CampusSetuERP – Using it from Several Computers (LAN Setup)

CampusSetuERP runs on **one main computer**, called the *server PC*. Other computers in the college (office, accounts, library, principal's cabin) open it in their web browser over the office network. Nothing needs to be installed on the other computers.

```
  [Office PC] ----\
  [Accounts PC] ---+---- office network / Wi-Fi ---- [Server PC: CampusSetuERP + MySQL]
  [Library PC] ---/
```

## Before you start
- CampusSetuERP must already be installed and working on the server PC (`INSTALL-CAMPUSSETUERP.bat`).
- All computers must be on the **same office network** (the same router or switch, or the same Wi-Fi).
- Ideally, ask your network person to give the server PC a **fixed IP address** (a "DHCP reservation" in the router). Otherwise its address may change after a restart.

## Step-by-step (on the server PC)
1. Double-click **STOP-CAMPUSSETUERP.bat** if CampusSetuERP is running.
2. Open the CampusSetuERP folder, then the **scripts** folder.
3. **Right-click** `enable-lan-access.bat` and choose **Run as administrator**. Click **Yes** on the Windows question.
4. The window shows this computer's network address, for example `192.168.1.20`. Type **Y** and press Enter.
5. You should see:
   - `[OK] Configuration updated`
   - `[OK] Windows Firewall rule added for port 8000`
6. Press any key to close the window.
7. Double-click **START-CAMPUSSETUERP.bat**. It now also shows "Other computers: http://192.168.1.20:8000".

## On every other computer
1. Open Chrome, Edge or Firefox.
2. Type the address shown on the server PC, for example `http://192.168.1.20:8000`, and press Enter.
3. Log in with your own username and password.
4. Optional: press **Ctrl + D** to bookmark the page.

## Rules for daily use
- The server PC must be **switched on** and CampusSetuERP **started** while others are working.
- Set the server PC to never sleep: **Settings → System → Power & sleep → Sleep = Never**.
- To start CampusSetuERP automatically, put the desktop shortcut "Start CampusSetuERP" into the Startup folder. Press **Windows + R**, type `shell:startup`, press Enter, and copy the shortcut into the folder that opens.
- Daily backups run on the server PC at 11:00 PM (if scheduled during installation), so leave it on in the evening.

## Security notes
- The firewall rule is added for **Private / Domain (office) networks only**. On a **Public** network (hotel, café Wi-Fi) other computers will not reach the server, by design.
  - Make sure the office network is marked **Private**: **Settings → Network & Internet → Properties → Network profile → Private**.
- Do **not** open port 8000 on the internet router (no "port forwarding"). CampusSetuERP is designed for the college's internal network.
- Every user should have their own login. Never share the Super Admin account.
- The XAMPP Apache server is **not** needed for CampusSetuERP. A protection file (`.htaccess`) stops Apache from showing the project's files if it happens to be running.

## Problems?
| What you see | What to do |
|--------------|-----------|
| Other PCs: "This site can't be reached" | 1) Check that CampusSetuERP is started on the server PC. 2) Run `enable-lan-access.bat` **as administrator** again. 3) Check the network is set to **Private** (see above). 4) Check you typed the address with `http://` and `:8000`. |
| It worked yesterday but not today | The server PC's address changed. Run `enable-lan-access.bat` again to see the new address, and ask your network person for a fixed IP. |
| Very slow on other PCs | Use a wired (LAN cable) connection for the server PC, and close heavy programs on it. |
| Antivirus blocks it | Allow `php.exe` (inside the XAMPP `php` folder) on private networks in your antivirus. |

## Turning LAN access off again
1. Double-click **STOP-CAMPUSSETUERP.bat**.
2. Open the file `.env` in the CampusSetuERP folder with **Notepad** (right-click → Open with → Notepad).
3. Find the line `SERVER_HOST=0.0.0.0` and change it to `SERVER_HOST=127.0.0.1`. Save and close.
4. Double-click **START-CAMPUSSETUERP.bat**. Now only the server PC itself can open CampusSetuERP.

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
