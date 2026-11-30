<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.view');
$id = (int)get('id', (string)($_POST['id'] ?? 0));
$d = require_doc($id);
if (!can_manage_doc($d)) { http_response_code(403); exit('You cannot edit this document.'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $v = ['title' => post('title'), 'category_id' => (int)post('category_id'), 'description' => post('description'),
          'doc_date' => post('doc_date'), 'confidentiality' => post('confidentiality')];
    if ($v['title'] === '') $errors[] = 'Title is required.';
    if (!in_array($v['confidentiality'], ['public', 'internal', 'confidential'], true)) $errors[] = 'Invalid confidentiality.';
    if (!strtotime($v['doc_date'])) $errors[] = 'Invalid date.';
    if (!q('SELECT 1 FROM categories WHERE id=?', [$v['category_id']])->fetch()) $errors[] = 'Invalid category.';
    if (!$errors) {
        q('UPDATE documents SET title=?, category_id=?, description=?, doc_date=?, confidentiality=? WHERE id=?',
          [$v['title'], $v['category_id'], $v['description'], $v['doc_date'], $v['confidentiality'], $id]);
        log_activity('edit', 'document', $id, $d['ref_no'] . ' metadata updated');
        flash('Document updated.');
        redirect('/documents/view.php?id=' . $id);
    }
    $d = array_merge($d, $v);
}
$pageTitle = 'Edit document';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><h2>Edit <?= e($d['ref_no']) ?></h2>
  <?php foreach ($errors as $er): ?><div class="alert danger"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <label>Title <input name="title" value="<?= e($d['title']) ?>" required></label>
    <label>Category <select name="category_id"><?= options(all_categories(), $d['category_id']) ?></select></label>
    <label>Document date <input type="date" name="doc_date" value="<?= e($d['doc_date']) ?>" required></label>
    <label>Confidentiality <select name="confidentiality">
      <?php foreach (['public', 'internal', 'confidential'] as $c): ?><option <?= $d['confidentiality'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></label>
    <label>Description <textarea name="description" rows="4"><?= e($d['description']) ?></textarea></label>
    <button class="btn primary">Save</button> <a class="btn" href="<?= url('/documents/view.php?id=' . $id) ?>">Cancel</a>
  </form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
