<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.archive');
$cats = q('SELECT c.*, (SELECT COUNT(*) FROM documents d WHERE d.category_id=c.id AND d.is_deleted=0) n FROM categories c ORDER BY c.name')->fetchAll();
$due = q("SELECT d.*, c.name category, c.retention_years, DATE_ADD(d.doc_date, INTERVAL c.retention_years YEAR) expiry
          FROM documents d JOIN categories c ON c.id=d.category_id
          WHERE d.is_deleted=0 AND c.retention_years > 0 AND DATE_ADD(d.doc_date, INTERVAL c.retention_years YEAR) <= CURDATE()
          ORDER BY expiry")->fetchAll();
$pageTitle = 'Retention';
include __DIR__ . '/../includes/header.php';
?>
<h1>Retention rules</h1>
<div class="card"><h2>Retention period per category</h2>
<table class="tbl"><tr><th>Category</th><th>Keep for</th><th>Documents</th></tr>
<?php foreach ($cats as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= $c['retention_years'] ? (int)$c['retention_years'] . ' years' : 'Permanent' ?></td><td><?= (int)$c['n'] ?></td></tr><?php endforeach; ?></table>
<?php if (can('admin.users')): ?><p><a href="<?= url('/admin/categories.php') ?>">Edit retention periods &rarr;</a></p><?php endif; ?></div>
<div class="card"><h2>Retention period expired (<?= count($due) ?>)</h2>
<p class="muted">Review these documents. Only admins can send them to the recycle bin; nothing is deleted automatically.</p>
<?php if ($due): ?><table class="tbl"><tr><th>Ref No</th><th>Title</th><th>Category</th><th>Expired on</th><th>Status</th><th></th></tr>
<?php foreach ($due as $r): ?><tr><td><?= e($r['ref_no']) ?></td><td><a href="<?= url('/documents/view.php?id=' . $r['id']) ?>"><?= e($r['title']) ?></a></td>
<td><?= e($r['category']) ?></td><td><?= e($r['expiry']) ?></td><td><?= e($r['status']) ?></td><td>
<?php if (can('admin.users')): ?><form method="post" action="<?= url('/documents/delete.php') ?>" class="inline" data-confirm="Send to recycle bin?">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="/archive/retention.php"><button class="btn small danger">To recycle bin</button></form><?php endif; ?>
</td></tr><?php endforeach; ?></table><?php else: ?><p class="muted">No documents have passed their retention period.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
