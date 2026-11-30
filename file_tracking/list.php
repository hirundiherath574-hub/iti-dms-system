<?php
require __DIR__ . '/../includes/auth.php';
require_perm('track.view');
$show = get('show', 'issued');
$w = match ($show) {
    'overdue'  => 't.returned_at IS NULL AND t.due_date < CURDATE()',
    'returned' => 't.returned_at IS NOT NULL',
    'all'      => '1=1',
    default    => 't.returned_at IS NULL',
};
$rows = q("SELECT t.*, h.full_name holder, i.full_name issuer FROM file_tracking t
           JOIN users h ON h.id=t.issued_to JOIN users i ON i.id=t.issued_by
           WHERE $w ORDER BY t.due_date LIMIT 300")->fetchAll();
$pageTitle = 'Paper files';
include __DIR__ . '/../includes/header.php';
?>
<div class="bar"><h1>Physical file tracking</h1>
<div><a class="btn" href="?show=issued">Issued</a> <a class="btn" href="?show=overdue">Overdue</a> <a class="btn" href="?show=returned">Returned</a> <a class="btn" href="?show=all">All</a>
<?php if (can('track.manage')): ?><a class="btn primary" href="<?= url('/file_tracking/issue.php') ?>">+ Issue file</a><?php endif; ?></div></div>
<div class="card"><?php if (!$rows): ?><p class="muted">No records.</p><?php else: ?>
<div class="tbl-wrap"><table class="tbl"><tr><th>File</th><th>Location ref</th><th>Held by</th><th>Issued</th><th>Due</th><th>Returned</th><th></th></tr>
<?php foreach ($rows as $r): $late = !$r['returned_at'] && $r['due_date'] < date('Y-m-d'); ?>
<tr class="<?= $late ? 'late' : '' ?>"><td><?= $r['document_id'] ? '<a href="' . url('/documents/view.php?id=' . $r['document_id']) . '">' . e($r['file_title']) . '</a>' : e($r['file_title']) ?></td>
<td><?= e($r['physical_ref']) ?></td><td><?= e($r['holder']) ?></td><td><?= e(substr($r['issued_at'], 0, 10)) ?> <small>by <?= e($r['issuer']) ?></small></td>
<td><?= e($r['due_date']) ?> <?= $late ? '<span class="badge red">overdue</span>' : '' ?></td>
<td><?= $r['returned_at'] ? e(substr($r['returned_at'], 0, 10)) : '-' ?></td>
<td><?php if (!$r['returned_at'] && can('track.manage')): ?><a class="btn small" href="<?= url('/file_tracking/return.php?id=' . $r['id']) ?>">Receive</a><?php endif; ?></td></tr>
<?php endforeach; ?></table></div><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
