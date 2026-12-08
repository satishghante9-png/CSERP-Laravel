# CampusSetuERP – Configuration Reference

Most settings are changed **inside the application** (System Settings). A few technical settings live in the file **`.env`** in the CampusSetuERP folder.

## 1. Settings inside the application (no file editing)
| Where | What |
|-------|------|
| System Settings → College | College name, short name, university, affiliation, principal, contact details, **college logo** |
| System Settings → Trust | Trust name, registration number, chairman, contact details, **trust logo** |
| System Settings → Academic year | The current academic year |
| System Settings → General / Admission / Receipt / Library / Exam / Certificate | Number formats, online admission on/off and instructions, receipt prefix / footer / signatory, library loan days / fine / limit, ATKT limit, certificate signatory |
| Users & Security → Roles | Permissions of each role |

The product branding *"CampusSetuERP – Developed by SAISCOM – AI SaaS LAB (saiscom.in)"* is fixed. College and trust names and logos are fully configurable.

## 2. The `.env` file
Open it with **Notepad** (right-click → Open with → Notepad). Change only the value after `=`, then save. Afterwards, run **STOP-CAMPUSSETUERP.bat** and **START-CAMPUSSETUERP.bat** so the change takes effect.

> ⚠ `.env` contains the application key and the database password. Never e-mail it or share it. Never copy it to another college's installation.

| Setting | Default | Meaning |
|---------|---------|---------|
| `APP_ENV` | production | Leave as `production` on live systems |
| `APP_DEBUG` | false | **Must stay `false`** on live systems (`true` shows technical error details) |
| `APP_URL` | http://127.0.0.1:8000 | The address users type. Set automatically by `enable-lan-access.bat` |
| `APP_TIMEZONE` | Asia/Kolkata | Time zone for dates and times |
| `APP_KEY` | (generated) | Encryption key created by the installer. **Never change or delete it**, or saved sessions and encrypted data cannot be read. |
| `DB_HOST`, `DB_PORT` | 127.0.0.1, 3306 | MySQL server address |
| `DB_DATABASE` | campussetuerp | Database name |
| `DB_USERNAME`, `DB_PASSWORD` | root, (empty) | MySQL login. If you set a MySQL root password in XAMPP, put it here. |
| `MYSQL_BIN_PATH` | (auto-detected) | Folder containing `mysqldump.exe` and `mysql.exe`, e.g. `C:/xampp/mysql/bin` |
| `SERVER_HOST` | 127.0.0.1 | `127.0.0.1` = this computer only. `0.0.0.0` = also other computers on the LAN (see LAN_SETUP_GUIDE.md) |
| `SERVER_PORT` | 8000 | Port of the web server |
| `SESSION_LIFETIME` | 120 | Minutes of inactivity before automatic logout |
| `UPLOAD_MAX_KB` | 5120 | Maximum upload size (5 MB) |
| `BACKUP_KEEP_DAYS` | 30 | Older backups are deleted automatically |
| `LOG_LEVEL` | warning | How much is written to the log files |

### E-mail (optional)
By default `MAIL_MAILER=log`: e-mails are only written to the log file. To send real e-mails, enter your provider's SMTP details:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=your-account@college.edu.in
MAIL_PASSWORD=(your mail password or app password)
MAIL_FROM_ADDRESS="office@college.edu.in"
```

### SMS (optional)
By default `SMS_DRIVER=log`: SMS are only recorded. For a generic HTTP SMS gateway (most Indian providers):
```
SMS_DRIVER=http
SMS_API_URL=https://provider.example/api/send
SMS_API_KEY=(key from your provider)
SMS_SENDER_ID=COLLEG
```
CampusSetuERP posts the fields `apikey`, `sender`, `numbers` and `message`. If your provider expects different field names, SAISCOM can adapt the connector.

## 3. Folders
| Folder | Contents | Back up? |
|--------|----------|----------|
| `storage\app\private` | Uploaded student and admission documents and photos (not publicly reachable) | Yes – included in the document backup (.zip) |
| `public\uploads` | College / trust logos | Yes – included in the document backup |
| `storage\app\backups` | Database (.sql) and document (.zip) backups | Copy off-site weekly |
| `storage\logs` | Log files | No |
| `database\exports` | Files from export-database.bat | As needed |

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
