<?php
require __DIR__ . '/../includes/auth.php';
require_perm('admin.users');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $name = post('name'); $yrs = max(0, min(100, (int)post('retention_years')));
    if (($_POST['action'] ?? '') === 'delete') {
        $n = (int)q('SELECT COUNT(*) FROM documents WHERE category_id=?', [$id])->fetchColumn();
        if ($n) flash('Category is used by documents; cannot delete.', 'danger');
        else { q('DELETE FROM categories WHERE id=?', [$id]); log_activity('category_delete', 'category', $id); flash('Category deleted.'); }
    } elseif ($name === '') flash('Name is required.', 'danger');
    elseif (q('SELECT 1 FROM categories WHERE name=? AND id<>?', [$name, $id])->fetch()) flash('Category name already exists.', 'danger');
    else {
        if ($id) q('UPDATE categories SET name=?, retention_years=? WHERE id=?', [$name, $yrs, $id]);
        else { q('INSERT INTO categories(name, retention_years) VALUES(?,?)', [$name, $yrs]); $id = (int)db()->lastInsertId(); }
        log_activity('category_save', 'category', $id, "$name ($yrs yrs)");
        flash('Category saved.');
    }
    redirect('/admin/categories.php');
}
$cats = q('SELECT c.*, (SELECT COUNT(*) FROM documents d WHERE d.category_id=c.id) n FROM categories c ORDER BY c.name')->fetchAll();
$pageTitle = 'Categories';
include __DIR__ . '/../includes/header.php';
?>
<h1>Categories &amp; retention</h1>
<div class="card"><p class="muted">Retention 0 = keep permanently.</p>
<table class="tbl"><tr><th>Name</th><th>Retention (years)</th><th>Docs</th><th></th></tr>
<?php foreach ($cats as $c): $fid = 'f' . (int)$c['id']; ?><tr>
<td><input form="<?= $fid ?>" name="name" value="<?= e($c['name']) ?>" required></td>
<td><input form="<?= $fid ?>" type="number" name="retention_years" min="0" max="100" value="<?= (int)$c['retention_years'] ?>"></td>
<td><?= (int)$c['n'] ?></td><td class="nowrap"><button form="<?= $fid ?>" class="btn small primary">Save</button>
<?php if (!$c['n']): ?><button form="<?= $fid ?>" class="btn small danger" name="action" value="delete" onclick="return confirm('Delete this category?')">Delete</button><?php endif; ?></td></tr>
<?php endforeach; ?>
<tr><td><input form="fnew" name="name" placeholder="New category" required></td>
<td><input form="fnew" type="number" name="retention_years" min="0" max="100" value="0"></td><td></td><td><button form="fnew" class="btn small primary">Add</button></td></tr></table>
<?php foreach ($cats as $c): ?><form id="f<?= (int)$c['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"></form><?php endforeach; ?>
<form id="fnew" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="0"></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
