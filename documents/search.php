<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.view');
$f = ['q' => get('q'), 'category' => get('category'), 'status' => get('status'), 'conf' => get('conf'),
      'owner' => get('owner'), 'from' => get('from'), 'to' => get('to')];
$page = max(1, (int)get('page', '1'));
$searched = isset($_GET['go']);
[$rows, $total] = $searched ? doc_search($f, $page) : [[], 0];
$pageTitle = 'Search documents';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h2>Search</h2>
  <form method="get" class="filters">
    <input type="hidden" name="go" value="1">
    <label>Keyword (title, ref no, description, file name) <input name="q" value="<?= e($f['q']) ?>"></label>
    <label>Category <select name="category"><option value="">All</option><?= options(all_categories(), $f['category']) ?></select></label>
    <label>Status <select name="status"><option value="">All</option>
      <option value="active" <?= $f['status'] === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="archived" <?= $f['status'] === 'archived' ? 'selected' : '' ?>>Archived</option></select></label>
    <label>Confidentiality <select name="conf"><option value="">All</option>
      <?php foreach (['public', 'internal', 'confidential'] as $c): ?><option <?= $f['conf'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></label>
    <label>Owner <select name="owner"><option value="">All</option><?= options(active_users(), $f['owner']) ?></select></label>
    <label>Date from <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label>Date to <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <button class="btn primary">Search</button>
  </form>
</div>
<?php if ($searched): ?><div class="card"><h2><?= $total ?> result(s)</h2><?= render_doc_table($rows) ?><?= pager($total, $page) ?></div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
