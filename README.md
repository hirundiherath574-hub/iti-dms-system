# ITI Document Management System (PHP + MySQL)

## Requirements
PHP 8.0+ (extensions: pdo_mysql, fileinfo), MySQL 5.7+/MariaDB 10.3+, Apache (XAMPP is fine).

## Install (XAMPP on Windows)
1. Copy the `iti-dms` folder to `C:\xampp\htdocs\iti-dms`.
2. Start Apache + MySQL. In phpMyAdmin -> Import -> choose `database/iti_dms.sql`.
3. Edit `config/db.php` (DB user/password) and `config/config.php` (`BASE_URL`, `MYSQLDUMP_PATH`) if needed.
4. In `php.ini` set `upload_max_filesize = 25M` and `post_max_size = 30M`, restart Apache.
5. Open http://localhost/iti-dms/  -> login `admin` / `Admin@123` (you must change it at first login).
6. Create users in Admin -> Users.

## Roles
| Role    | Can do |
|---------|--------|
| admin   | everything (users, categories, logs, backup, purge, ownership transfer) |
| manager | see/manage all docs, archive, recycle-bin restore, issue/receive paper files, reports |
| staff   | upload, see non-confidential docs + own docs, edit/delete/version own docs |
| viewer  | read/download non-confidential docs only |
Permissions live in `config/roles.php`.

## Security notes
* Files are stored with random names in `storage/` (protected by `.htaccess`) and only served through `documents/download.php` after a permission check.
  For stronger protection move `storage/` outside `htdocs` and change `STORAGE_PATH` in `config/config.php`.
* CSRF tokens on all forms, prepared statements everywhere, bcrypt passwords, login lock-out, session timeout (30 min), MIME + extension check on upload, SHA-256 duplicate detection.
* Use HTTPS if the system is reachable from other PCs.

## Backups
Schedule `backup\backup_db.bat` daily and `backup\backup_files.bat` (edit the destination drive) in Windows Task Scheduler.
Admin -> Backup can also create and download a database dump.
