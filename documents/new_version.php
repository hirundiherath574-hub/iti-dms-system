<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.view');
$id = (int)get('id', (string)($_POST['id'] ?? 0));
$d = require_doc($id);
if (!can_manage_doc($d)) { http_response_code(403); exit('You cannot change this document.'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $up = handle_upload($_FILES['file'] ?? null);
    if (!$up['ok']) $errors[] = $up['error'];
    else {
        $same = q('SELECT version_no FROM document_versions WHERE document_id=? AND file_hash=?', [$id, $up['hash']])->fetch();
        if ($same) {
            @unlink(STORAGE_PATH . '/' . $up['path']);
            $errors[] = 'This file is identical to version ' . $same['version_no'] . '.';
        } else {
            $next = (int)q('SELECT MAX(version_no) FROM document_versions WHERE document_id=?', [$id])->fetchColumn() + 1;
            add_version($id, $next, $up, post('note') ?: 'New version');
            q('UPDATE documents SET updated_at=NOW() WHERE id=?', [$id]);
            log_activity('new_version', 'document', $id, $d['ref_no'] . ' v' . $next);
            flash('Version ' . $next . ' uploaded.');
            redirect('/documents/view.php?id=' . $id);
        }
    }
}
$pageTitle = 'New version';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><h2>New version of <?= e($d['ref_no']) ?></h2>
  <p class="muted">Current: v<?= (int)$d['current_version'] ?>. Older versions are kept.</p>
  <?php foreach ($errors as $er): ?><div class="alert danger"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <label>File <input type="file" name="file" required></label>
    <label>What changed? <input name="note" maxlength="255"></label>
    <button class="btn primary">Upload version</button> <a class="btn" href="<?= url('/documents/view.php?id=' . $id) ?>">Cancel</a>
  </form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
