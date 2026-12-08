# CampusSetuERP – System Requirements

## Server PC (the computer where CampusSetuERP is installed)
| Item | Minimum | Recommended |
|------|---------|-------------|
| Operating system | Windows 10 (64-bit) | Windows 10 / 11 Pro (64-bit) |
| Processor | Dual-core 2 GHz | Intel i5 / Ryzen 5 or better |
| Memory (RAM) | 4 GB | 8 GB or more |
| Free disk space | 5 GB | 20 GB+ (backups and scanned documents grow over time) |
| Network | – (single computer) | Wired LAN with a fixed IP address, for multi-user use |
| Power | – | UPS (prevents database damage during power cuts) |

## Software (free)
| Software | Version | Notes |
|----------|---------|-------|
| XAMPP for Windows | with **PHP 8.2 or newer** (tested with PHP 8.5 and MariaDB 10.11) | Only **MySQL** and **PHP** are used. Apache is not needed. |
| PHP extensions | pdo_mysql, mbstring, openssl, fileinfo, tokenizer, xml, ctype, curl, zip, gd, intl | The installer enables missing ones automatically. |
| Composer | 2.x | **Only** needed if the `vendor` folder is missing (it is included in the delivery package). |
| Web browser | Recent Chrome, Edge or Firefox | Internet Explorer is not supported. |
| PDF reader / Excel | Any | To open downloaded receipts and reports. |

## Client PCs (other computers in the college)
Any computer, laptop or tablet with a modern browser on the same office network. Nothing needs to be installed.

## Internet
**Not required** for daily use. CampusSetuERP works fully offline on the office network. Internet is needed only to download XAMPP / Composer, and if e-mail or SMS sending is configured.

## Capacity (guidance)
Designed for a trust with a few colleges and a few thousand students per college on one server PC, with a small office team working at the same time. These figures are design guidance only; a formal load test has not been carried out. The built-in web server handles requests one after another, so for many simultaneous users (for example a whole admission counter queue on many PCs), ask SAISCOM about an Apache-based setup on a dedicated server PC with an SSD and 16 GB RAM.

---
CampusSetuERP · Developed by SAISCOM – AI SaaS LAB · saiscom.in
