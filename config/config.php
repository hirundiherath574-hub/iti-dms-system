<?php
// ---- General settings -------------------------------------------------
define('APP_NAME', 'ITI Document Management System');
define('BASE_URL', '/iti-dms');                 // URL path of this folder (no trailing slash)
define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage/documents');
define('BACKUP_PATH', ROOT_PATH . '/backup/output');
define('MYSQLDUMP_PATH', 'C:\\xampp\\mysql\\bin\\mysqldump.exe');

define('MAX_FILE_SIZE', 20 * 1024 * 1024);      // 20 MB (also raise upload_max_filesize/post_max_size in php.ini)
define('SESSION_TIMEOUT', 1800);                // 30 min inactivity
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCK_MINUTES', 15);
define('PAGE_SIZE', 20);
define('RETURN_DAYS', 7);                       // default loan period for paper files

// extension => allowed real MIME types (checked with finfo, not the browser's claim)
$_ooxml = ['application/zip', 'application/octet-stream'];
define('ALLOWED_TYPES', [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'txt'  => ['text/plain'],
    'doc'  => ['application/msword', 'application/CDFV2', 'application/x-ole-storage', 'application/octet-stream'],
    'xls'  => ['application/vnd.ms-excel', 'application/CDFV2', 'application/x-ole-storage', 'application/octet-stream'],
    'ppt'  => ['application/vnd.ms-powerpoint', 'application/CDFV2', 'application/x-ole-storage', 'application/octet-stream'],
    'docx' => array_merge(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'], $_ooxml),
    'xlsx' => array_merge(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], $_ooxml),
    'pptx' => array_merge(['application/vnd.openxmlformats-officedocument.presentationml.presentation'], $_ooxml),
]);

date_default_timezone_set('Asia/Colombo');

if (session_status() === PHP_SESSION_NONE) {
    session_name('ITIDMSSESS');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}
