<?php
require __DIR__ . '/../includes/auth.php';
require_perm('recycle.view');
$rows = q('SELECT d.*, c.name AS category, u.full_name AS owner, x.full_name AS deleted_by_name
           FROM documents d LEFT JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.owner_id
           LEFT JOIN users x ON x.id=d.deleted_by WHERE d.is_deleted=1 ORDER BY d.deleted_at DESC')->fetchAll();
$pageTitle = 'Recycle bin';
include __DIR__ . '/../includes/header.php';
?>
<h1>Recycle bin</h1>
<div class="card">
<?php if (!$rows): ?><p class="muted">The recycle bin is empty.</p><?php else: ?>
<div class="tbl-wrap"><table class="tbl"><tr><th>Ref No</th><th>Title</th><th>Owner</th><th>Deleted</th><th>By</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['ref_no']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['owner']) ?></td>
<td><?= e($r['deleted_at']) ?></td><td><?= e($r['deleted_by_name']) ?></td><td class="nowrap">
<?php if (can('recycle.restore')): ?>
<form method="post" action="<?= url('/recycle_bin/restore.php') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small">Restore</button></form>
<?php endif; ?>
<?php if (can('recycle.purge')): ?>
<form method="post" action="<?= url('/recycle_bin/purge.php') ?>" class="inline" data-confirm="Permanently delete this document and ALL its versions? This cannot be undone.">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">Purge</button></form>
<?php endif; ?></td></tr>
<?php endforeach; ?></table></div><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
