<?php
require __DIR__ . '/../includes/auth.php';
require_perm('report.view');
$from = get('from', date('Y-01-01')); $to = get('to', date('Y-m-d'));
$rp = [$from . ' 00:00:00', $to . ' 23:59:59'];

if (get('export') === 'csv') {
    $rows = q('SELECT d.ref_no, d.title, c.name category, u.full_name owner, d.doc_date, d.status, d.confidentiality, d.current_version, d.created_at
               FROM documents d LEFT JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.owner_id
               WHERE d.is_deleted=0 AND d.created_at BETWEEN ? AND ? ORDER BY d.created_at', $rp)->fetchAll();
    log_activity('report_export', 'report', null, "$from to $to");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="documents_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Ref No', 'Title', 'Category', 'Owner', 'Doc date', 'Status', 'Confidentiality', 'Version', 'Uploaded']);
    foreach ($rows as $r) fputcsv($o, array_values($r));
    exit;
}
$tot = q("SELECT COUNT(*) all_docs, SUM(is_deleted=0 AND status='active') active_docs, SUM(is_deleted=0 AND status='archived') archived_docs, SUM(is_deleted=1) deleted_docs FROM documents")->fetch();
$bytes = (int)q('SELECT COALESCE(SUM(v.size),0) FROM document_versions v JOIN documents d ON d.id=v.document_id WHERE d.is_deleted=0')->fetchColumn();
$byCat = q('SELECT c.name, COUNT(d.id) n FROM documents d LEFT JOIN categories c ON c.id=d.category_id WHERE d.is_deleted=0 AND d.created_at BETWEEN ? AND ? GROUP BY c.name ORDER BY n DESC', $rp)->fetchAll();
$byUser = q('SELECT u.full_name name, COUNT(d.id) n FROM documents d JOIN users u ON u.id=d.owner_id WHERE d.is_deleted=0 AND d.created_at BETWEEN ? AND ? GROUP BY u.id ORDER BY n DESC', $rp)->fetchAll();
$byMonth = q("SELECT DATE_FORMAT(created_at,'%Y-%m') name, COUNT(*) n FROM documents WHERE is_deleted=0 AND created_at BETWEEN ? AND ? GROUP BY name ORDER BY name", $rp)->fetchAll();
$issued = (int)q('SELECT COUNT(*) FROM file_tracking WHERE returned_at IS NULL')->fetchColumn();
$over = q('SELECT t.file_title, t.due_date, u.full_name FROM file_tracking t JOIN users u ON u.id=t.issued_to WHERE t.returned_at IS NULL AND t.due_date < CURDATE() ORDER BY t.due_date')->fetchAll();
$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
function rep_table(string $title, array $rows): string {
    $h = '<div class="card"><h2>' . e($title) . '</h2><table class="tbl"><tr><th>Name</th><th>Count</th></tr>';
    foreach ($rows as $r) $h .= '<tr><td>' . e($r['name'] ?? '(none)') . '</td><td>' . (int)$r['n'] . '</td></tr>';
    return $h . '</table></div>';
}
?>
<div class="bar"><h1>Reports</h1></div>
<div class="card"><form method="get" class="filters"><label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
<label>To <input type="date" name="to" value="<?= e($to) ?>"></label><button class="btn primary">Apply</button>
<a class="btn" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv">Export documents (CSV)</a></form></div>
<div class="grid">
<div class="card stat"><span><?= (int)$tot['active_docs'] ?></span>Active documents</div>
<div class="card stat"><span><?= (int)$tot['archived_docs'] ?></span>Archived</div>
<div class="card stat"><span><?= (int)$tot['deleted_docs'] ?></span>In recycle bin</div>
<div class="card stat"><span><?= format_size($bytes) ?></span>Storage used</div>
<div class="card stat"><span><?= $issued ?></span>Paper files issued</div>
<div class="card stat <?= $over ? 'warn' : '' ?>"><span><?= count($over) ?></span>Overdue paper files</div></div>
<div class="grid2"><?= rep_table('Uploads by category', $byCat) ?><?= rep_table('Uploads by user', $byUser) ?></div>
<?= rep_table('Uploads by month', $byMonth) ?>
<?php if ($over): ?><div class="card"><h2>Overdue paper files</h2><table class="tbl"><tr><th>File</th><th>Held by</th><th>Due</th></tr>
<?php foreach ($over as $o): ?><tr class="late"><td><?= e($o['file_title']) ?></td><td><?= e($o['full_name']) ?></td><td><?= e($o['due_date']) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
