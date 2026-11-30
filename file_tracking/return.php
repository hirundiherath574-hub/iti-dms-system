<?php
require __DIR__ . '/../includes/auth.php';
require_perm('track.manage');
$id = (int)get('id', (string)($_POST['id'] ?? 0));
$t = q('SELECT t.*, u.full_name holder FROM file_tracking t JOIN users u ON u.id=t.issued_to WHERE t.id=?', [$id])->fetch();
if (!$t || $t['returned_at']) { flash('That file is not currently issued.', 'warning'); redirect('/file_tracking/list.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    q('UPDATE file_tracking SET returned_at=NOW(), received_by=?, return_notes=? WHERE id=?', [uid(), post('return_notes'), $id]);
    log_activity('return_file', 'file_tracking', $id, $t['file_title'] . ' returned by ' . $t['holder']);
    flash('File marked as returned.');
    redirect('/file_tracking/list.php');
}
$pageTitle = 'Return paper file';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><h2>Receive returned file</h2>
<p><strong><?= e($t['file_title']) ?></strong><br>Held by <?= e($t['holder']) ?> since <?= e(substr($t['issued_at'], 0, 10)) ?> (due <?= e($t['due_date']) ?>)</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>Condition / notes <textarea name="return_notes" rows="2"></textarea></label>
  <button class="btn primary">Confirm return</button> <a class="btn" href="<?= url('/file_tracking/list.php') ?>">Cancel</a></form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
