<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.upload');
$cats = all_categories();
$allowed = allowed_departments();
$errors = [];
$v = ['title' => '', 'category_id' => '', 'department_id' => (string)(my_dept() ?? ''), 'description' => '',
      'doc_date' => date('Y-m-d'), 'confidentiality' => 'internal'];
$autoApprove = can('doc.approve');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($v as $k => $_) $v[$k] = post($k);
    [$okDept, $deptId] = resolve_department($v['department_id']);
    if ($v['title'] === '') $errors[] = 'Title is required.';
    if (!in_array($v['confidentiality'], ['public', 'internal', 'confidential'], true)) $errors[] = 'Invalid confidentiality level.';
    if (!q('SELECT 1 FROM categories WHERE id=?', [(int)$v['category_id']])->fetch()) $errors[] = 'Choose a category.';
    if (!$okDept) $errors[] = 'You cannot upload to that department.';
    if (!strtotime($v['doc_date'])) $errors[] = 'Invalid document date.';
    if (!$errors) {
        $up = handle_upload($_FILES['file'] ?? null);
        if (!$up['ok']) $errors[] = $up['error'];
        elseif ($dup = find_duplicate($up['hash'])) {
            @unlink(STORAGE_PATH . '/' . $up['path']);
            $errors[] = can_view_doc($dup) ? 'This exact file is already stored as ' . $dup['ref_no'] . ' (' . $dup['title'] . ').' : 'This exact file is already stored in the system.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $ref = generate_ref_no();
                $status = $autoApprove ? 'approved' : 'pending';
                q('INSERT INTO documents(ref_no,title,description,category_id,department_id,owner_id,doc_date,confidentiality,current_version,approval_status,approved_by,approved_at)
                   VALUES(?,?,?,?,?,?,?,?,1,?,?,?)',
                  [$ref, $v['title'], $v['description'], (int)$v['category_id'], $deptId, uid(), $v['doc_date'], $v['confidentiality'],
                   $status, $autoApprove ? uid() : null, $autoApprove ? date('Y-m-d H:i:s') : null]);
                $id = (int)$pdo->lastInsertId();
                add_version($id, 1, $up, 'Initial upload');
                if ($autoApprove) doc_approval_log($id, 'approved', 'Auto-approved (uploaded by an approver)');
                else doc_approval_log($id, 'submitted', 'Submitted for approval');
                $pdo->commit();
                log_activity('upload', 'document', $id, $ref . ' - ' . $v['title'] . ' [' . $status . ']');
                flash($autoApprove ? 'Document uploaded as ' . $ref : 'Document uploaded as ' . $ref . '. It is waiting for approval and is visible only to you and the approvers until then.');
                redirect('/documents/view.php?id=' . $id);
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                @unlink(STORAGE_PATH . '/' . $up['path']);
                $errors[] = 'Database error while saving the document: ' . $ex->getMessage();
            }
        }
    }
}
$pageTitle = 'Upload document';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h2>Upload new document</h2>
  <?php if (!$autoApprove): ?><div class="alert info">Documents you upload are sent for approval first.</div><?php endif; ?>
  <?php foreach ($errors as $er): ?><div class="alert danger"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Title <input name="title" value="<?= e($v['title']) ?>" required></label>
    <label>Category <select name="category_id" required><option value="">-- select --</option><?= options($cats, $v['category_id']) ?></select></label>
    <label>Department
      <select name="department_id">
        <option value="" <?= $v['department_id'] === '' ? 'selected' : '' ?>>Common (visible to all departments)</option>
        <?= options($allowed, $v['department_id']) ?>
      </select></label>
    <label>Document date <input type="date" name="doc_date" value="<?= e($v['doc_date']) ?>" required></label>
    <label>Confidentiality
      <select name="confidentiality">
        <?php foreach (['public', 'internal', 'confidential'] as $c): ?><option <?= $v['confidentiality'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?>
      </select></label>
    <label>Description <textarea name="description" rows="3"><?= e($v['description']) ?></textarea></label>
    <label>File (PDF, Office, JPG/PNG, TXT &middot; max <?= format_size(MAX_FILE_SIZE) ?>)
      <input type="file" name="file" required data-dupcheck></label>
    <div id="dup-msg"></div>
    <button class="btn primary">Upload</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>