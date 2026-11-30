<?php
require __DIR__ . '/../includes/auth.php';
require_perm('archive.view');
$f = ['status' => 'archived', 'category' => get('category'), 'year' => get('year'), 'q' => get('q')];
$page = max(1, (int)get('page', '1'));
[$rows, $total] = doc_search($f, $page);
[$vis, $vp] = visibility_sql('d');
$years = q("SELECT DISTINCT YEAR(d.doc_date) y FROM documents d WHERE d.is_deleted=0 AND d.status='archived' AND $vis ORDER BY y DESC", $vp)->fetchAll(PDO::FETCH_COLUMN);
$summary = q("SELECT YEAR(d.doc_date) y, c.name cat, COUNT(*) n FROM documents d LEFT JOIN categories c ON c.id=d.category_id
              WHERE d.is_deleted=0 AND d.status='archived' AND $vis GROUP BY y, c.name ORDER BY y DESC, c.name", $vp)->fetchAll();
$pageTitle = 'Archive';
include __DIR__ . '/../includes/header.php';
?>
<div class="bar"><h1>Archive</h1><?php if (can('doc.archive')): ?><a class="btn" href="<?= url('/archive/retention.php') ?>">Retention rules</a><?php endif; ?></div>
<div class="card">
  <form method="get" class="filters">
    <label>Keyword <input name="q" value="<?= e($f['q']) ?>"></label>
    <label>Year <select name="year"><option value="">All</option>
      <?php foreach ($years as $y): ?><option <?= (string)$f['year'] === (string)$y ? 'selected' : '' ?>><?= (int)$y ?></option><?php endforeach; ?></select></label>
    <label>Category <select name="category"><option value="">All</option><?= options(all_categories(), $f['category']) ?></select></label>
    <button class="btn primary">Filter</button>
  </form>
</div>
<?php if ($summary): ?><div class="card"><h2>Summary by year &amp; category</h2>
<table class="tbl"><tr><th>Year</th><th>Category</th><th>Documents</th></tr>
<?php foreach ($summary as $s): ?><tr><td><?= (int)$s['y'] ?></td><td><?= e($s['cat']) ?></td><td><?= (int)$s['n'] ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<div class="card"><h2><?= $total ?> archived document(s)</h2><?= render_doc_table($rows) ?><?= pager($total, $page) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
