<?php
require __DIR__ . '/../includes/auth.php';
require_perm('admin.users');
if (!is_dir(BACKUP_PATH)) @mkdir(BACKUP_PATH, 0755, true);

// download an existing backup (admin only, filename whitelisted)
if (get('download') !== '') {
    $n = basename(get('download'));
    $path = BACKUP_PATH . '/' . $n;
    if (!preg_match('/^[\w.-]+\.sql$/', $n) || !is_file($path)) { http_response_code(404); exit('Not found.'); }
    log_activity('backup_download', 'backup', null, $n);
    session_write_close();
    header('Content-Type: application/sql');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: attachment; filename="' . $n . '"');
    readfile($path); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $out = BACKUP_PATH . '/db_' . date('Ymd_His') . '.sql';
    $cmd = escapeshellarg(MYSQLDUMP_PATH) . ' --host=' . escapeshellarg(DB_HOST) . ' --user=' . escapeshellarg(DB_USER)
         . (DB_PASS !== '' ? ' --password=' . escapeshellarg(DB_PASS) : '')
         . ' --routines --single-transaction --result-file=' . escapeshellarg($out) . ' ' . escapeshellarg(DB_NAME) . ' 2>&1';
    $output = []; $code = 1;
    if (function_exists('exec')) exec($cmd, $output, $code);
    if ($code === 0 && is_file($out)) { log_activity('backup_run', 'backup', null, basename($out)); flash('Database backup created: ' . basename($out)); }
    else { @unlink($out); flash('Backup failed. Check MYSQLDUMP_PATH in config.php. ' . implode(' ', array_slice($output, 0, 3)), 'danger'); }
    redirect('/admin/backup.php');
}
$files = [];
foreach (glob(BACKUP_PATH . '/*.sql') ?: [] as $f) $files[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
usort($files, fn($a, $b) => $b['time'] <=> $a['time']);
$pageTitle = 'Backup';
include __DIR__ . '/../includes/header.php';
?>
<h1>Backups</h1>
<div class="card"><h2>Database backup</h2>
<form method="post"><?= csrf_field() ?><button class="btn primary">Run database backup now</button></form>
<p class="muted">Automatic backups: schedule <code>backup\backup_db.bat</code> (database) and <code>backup\backup_files.bat</code> (documents to external drive) in Windows Task Scheduler.</p></div>
<div class="card"><h2>Existing database backups</h2>
<?php if (!$files): ?><p class="muted">No backups yet.</p><?php else: ?><table class="tbl"><tr><th>File</th><th>Size</th><th>Created</th><th></th></tr>
<?php foreach ($files as $f): ?><tr><td><?= e($f['name']) ?></td><td><?= format_size($f['size']) ?></td><td><?= date('Y-m-d H:i', $f['time']) ?></td>
<td><a class="btn small" href="?download=<?= urlencode($f['name']) ?>">Download</a></td></tr><?php endforeach; ?></table><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
