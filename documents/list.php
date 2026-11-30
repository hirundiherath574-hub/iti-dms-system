<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.view');
$page = max(1, (int)get('page', '1'));
[$rows, $total] = doc_search(['status' => get('status')], $page);
$pageTitle = 'Documents';
include __DIR__ . '/../includes/header.php';
?>
<div class="bar"><h1>Documents (<?= $total ?>)</h1>
  <div><a class="btn" href="?">All</a> <a class="btn" href="?status=active">Active</a> <a class="btn" href="?status=archived">Archived</a>
  <?php if (can('doc.upload')): ?><a class="btn primary" href="<?= url('/documents/upload.php') ?>">+ Upload</a><?php endif; ?></div></div>
<div class="card"><?= render_doc_table($rows) ?><?= pager($total, $page) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
