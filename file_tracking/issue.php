<?php
require __DIR__ . '/../includes/auth.php';
require_perm('track.manage');
[$vis, $vp] = visibility_sql('d');
$docs = q("SELECT d.id, CONCAT(d.ref_no, ' - ', d.title) AS name FROM documents d WHERE d.is_deleted=0 AND $vis ORDER BY d.created_at DESC LIMIT 500", $vp)->fetchAll();
$errors = [];
$v = ['document_id' => '', 'file_title' => '', 'physical_ref' => '', 'issued_to' => '', 'due_date' => date('Y-m-d', strtotime('+' . RETURN_DAYS . ' days')), 'issue_notes' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($v as $k => $_) $v[$k] = post($k);
    $docId = (int)$v['document_id'] ?: null;
    if ($docId) {
        $doc = get_doc($docId);
        if (!$doc || !can_view_doc($doc)) { $errors[] = 'Linked document not found.'; $docId = null; }
        elseif ($v['file_title'] === '') $v['file_title'] = $doc['title'];
    }
    if ($v['file_title'] === '') $errors[] = 'Enter the file title or pick a linked document.';
    if (!q('SELECT 1 FROM users WHERE id=? AND is_active=1', [(int)$v['issued_to']])->fetch()) $errors[] = 'Choose who the file is issued to.';
    if (!strtotime($v['due_date']) || $v['due_date'] < date('Y-m-d')) $errors[] = 'Due date must be today or later.';
    if (!$errors) {
        q('INSERT INTO file_tracking(document_id,file_title,physical_ref,issued_to,issued_by,due_date,issue_notes) VALUES(?,?,?,?,?,?,?)',
          [$docId, $v['file_title'], $v['physical_ref'], (int)$v['issued_to'], uid(), $v['due_date'], $v['issue_notes']]);
        $id = (int)db()->lastInsertId();
        log_activity('issue_file', 'file_tracking', $id, $v['file_title'] . ' -> user #' . (int)$v['issued_to']);
        flash('Paper file issued.');
        redirect('/file_tracking/list.php');
    }
}
$pageTitle = 'Issue paper file';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><h2>Issue a paper file</h2>
<?php foreach ($errors as $er): ?><div class="alert danger"><?= e($er) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
  <label>Linked document (optional) <select name="document_id"><option value="">-- none --</option><?= options($docs, $v['document_id']) ?></select></label>
  <label>File title <input name="file_title" value="<?= e($v['file_title']) ?>" placeholder="Leave empty to use the linked document's title"></label>
  <label>Physical reference / cabinet / shelf <input name="physical_ref" value="<?= e($v['physical_ref']) ?>"></label>
  <label>Issued to <select name="issued_to" required><option value="">-- select --</option><?= options(active_users(), $v['issued_to']) ?></select></label>
  <label>Due back <input type="date" name="due_date" value="<?= e($v['due_date']) ?>" required></label>
  <label>Notes <textarea name="issue_notes" rows="2"><?= e($v['issue_notes']) ?></textarea></label>
  <button class="btn primary">Issue file</button>
</form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
