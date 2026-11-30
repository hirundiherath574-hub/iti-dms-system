<?php
require __DIR__ . '/includes/auth.php';
require_login();
[$vis, $vp] = visibility_sql('d');
$total   = (int)q("SELECT COUNT(*) FROM documents d WHERE d.is_deleted=0 AND $vis", $vp)->fetchColumn();
$mine    = (int)q('SELECT COUNT(*) FROM documents WHERE is_deleted=0 AND owner_id=?', [uid()])->fetchColumn();
$myIssued = q('SELECT * FROM file_tracking WHERE issued_to=? AND returned_at IS NULL ORDER BY due_date', [uid()])->fetchAll();
$overdue = (int)q('SELECT COUNT(*) FROM file_tracking WHERE returned_at IS NULL AND due_date < CURDATE()')->fetchColumn();
[$recent] = doc_search([], 1, 8);
$myDocs = q('SELECT d.*, c.name AS category, u.full_name AS owner FROM documents d LEFT JOIN categories c ON c.id=d.category_id
             JOIN users u ON u.id=d.owner_id WHERE d.is_deleted=0 AND d.owner_id=? ORDER BY d.created_at DESC LIMIT 8', [uid()])->fetchAll();
$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<h1>Welcome, <?= e($_SESSION['user']['full_name']) ?></h1>
<div class="grid">
  <div class="card stat"><span><?= $total ?></span>Documents I can see</div>
  <div class="card stat"><span><?= $mine ?></span>My documents</div>
  <div class="card stat"><span><?= count($myIssued) ?></span>Paper files with me</div>
  <div class="card stat <?= $overdue ? 'warn' : '' ?>"><span><?= $overdue ?></span>Overdue paper files (all)</div>
</div>
<div class="card"><h2>Pending returns (files issued to me)</h2>
<?php if (!$myIssued): ?><p class="muted">Nothing to return.</p><?php else: ?>
<table class="tbl"><tr><th>File</th><th>Issued</th><th>Due</th></tr>
<?php foreach ($myIssued as $t): $late = $t['due_date'] && $t['due_date'] < date('Y-m-d'); ?>
<tr class="<?= $late ? 'late' : '' ?>"><td><?= e($t['file_title']) ?></td><td><?= e(substr($t['issued_at'], 0, 10)) ?></td>
<td><?= e($t['due_date']) ?> <?= $late ? '<span class="badge red">overdue</span>' : '' ?></td></tr>
<?php endforeach; ?></table><?php endif; ?></div>
<div class="card"><h2>Recent documents</h2><?= render_doc_table($recent) ?></div>
<div class="card"><h2>My files</h2><?= render_doc_table($myDocs) ?></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
