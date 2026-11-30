<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.view');
$id = (int)get('id');
$d = require_doc($id);
$versions = q('SELECT v.*, u.full_name FROM document_versions v JOIN users u ON u.id=v.uploaded_by
               WHERE v.document_id=? ORDER BY v.version_no DESC', [$id])->fetchAll();
$hist = q('SELECT a.*, u.full_name FROM document_approvals a LEFT JOIN users u ON u.id = a.user_id
           WHERE a.document_id = ? ORDER BY a.id DESC', [$id])->fetchAll();
$cur = null;
foreach ($versions as $v) if ((int)$v['version_no'] === (int)$d['current_version']) $cur = $v;
log_activity('view', 'document', $id, $d['ref_no']);
$manage = can_manage_doc($d);
$apStatus = $d['approval_status'] ?? 'approved';
$canApprove = $apStatus === 'pending' && can_approve_doc($d);
$canResubmit = $apStatus === 'rejected' && (int)$d['owner_id'] === uid();
$pageTitle = $d['title'];
include __DIR__ . '/../includes/header.php';
?>
<?php if ($apStatus === 'pending'): ?>
  <div class="alert info">This document is <strong>waiting for approval</strong>. Until it is approved it is visible only to its owner and the approvers.</div>
<?php elseif ($apStatus === 'rejected'): ?>
  <div class="alert danger">This document was <strong>rejected</strong><?= $d['approval_note'] ? ': ' . e($d['approval_note']) : '.' ?>
    <?= $canResubmit ? ' Fix it (Edit / New version) and resubmit it below.' : '' ?></div>
<?php endif; ?>
<div class="bar"><h1><?= e($d['title']) ?></h1>
  <div class="actions">
    <?php if (can('doc.download') && $cur): ?><a class="btn primary" href="<?= url('/documents/download.php?id=' . $id) ?>">Download</a><?php endif; ?>
    <?php if ($manage): ?>
      <a class="btn" href="<?= url('/documents/edit.php?id=' . $id) ?>">Edit</a>
      <a class="btn" href="<?= url('/documents/new_version.php?id=' . $id) ?>">New version</a>
    <?php endif; ?>
    <?php if (can('doc.archive')): ?>
      <form method="post" action="<?= url('/archive/archive_doc.php') ?>" class="inline"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="action" value="<?= $d['status'] === 'archived' ? 'unarchive' : 'archive' ?>">
        <button class="btn"><?= $d['status'] === 'archived' ? 'Unarchive' : 'Archive' ?></button></form>
    <?php endif; ?>
    <?php if ($manage): ?>
      <form method="post" action="<?= url('/documents/delete.php') ?>" class="inline" data-confirm="Move this document to the recycle bin?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn danger">Delete</button></form>
    <?php endif; ?>
  </div></div>

<?php if ($canApprove): ?>
<div class="card"><h2>Approval</h2>
  <div class="grid2">
    <form method="post" action="<?= url('/documents/approve.php') ?>"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="approve">
      <label>Note (optional) <input name="note" maxlength="255"></label>
      <button class="btn primary">Approve</button>
    </form>
    <form method="post" action="<?= url('/documents/approve.php') ?>"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="reject">
      <label>Reason for rejection (required) <input name="note" maxlength="255" required></label>
      <button class="btn danger">Reject</button>
    </form>
  </div>
</div>
<?php elseif ($canResubmit): ?>
<div class="card"><h2>Resubmit for approval</h2>
  <form method="post" action="<?= url('/documents/approve.php') ?>"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="resubmit">
    <label>Note to the approver (optional) <input name="note" maxlength="255"></label>
    <button class="btn primary">Resubmit</button>
  </form>
</div>
<?php endif; ?>

<div class="grid2">
  <div class="card"><h2>Details</h2>
    <table class="kv">
      <tr><th>Reference</th><td><?= e($d['ref_no']) ?></td></tr>
      <tr><th>Approval</th><td><?= approval_badge($apStatus) ?>
        <?= $apStatus === 'approved' && $d['approver'] ? ' by ' . e($d['approver']) . ' on ' . e(substr((string)$d['approved_at'], 0, 10)) : '' ?></td></tr>
      <tr><th>Category</th><td><?= e($d['category']) ?></td></tr>
      <tr><th>Department</th><td><?= e($d['department'] ?: 'Common (all departments)') ?></td></tr>
      <tr><th>Document date</th><td><?= e($d['doc_date']) ?></td></tr>
      <tr><th>Owner</th><td><?= e($d['owner']) ?></td></tr>
      <tr><th>Confidentiality</th><td><?= e($d['confidentiality']) ?></td></tr>
      <tr><th>Status</th><td><?= e($d['status']) ?><?= $d['archived_at'] ? ' since ' . e(substr($d['archived_at'], 0, 10)) : '' ?></td></tr>
      <tr><th>Created</th><td><?= e($d['created_at']) ?></td></tr>
      <tr><th>Description</th><td><?= nl2br(e($d['description'])) ?></td></tr>
    </table></div>
  <div class="card"><h2>Preview</h2>
    <?php if ($cur && $cur['mime'] === 'application/pdf'): ?>
      <iframe class="preview" src="<?= url('/documents/preview.php?id=' . $id . '&v=' . $cur['version_no']) ?>"></iframe>
    <?php elseif ($cur && strpos($cur['mime'], 'image/') === 0): ?>
      <img class="preview-img" src="<?= url('/documents/preview.php?id=' . $id . '&v=' . $cur['version_no']) ?>" alt="preview">
    <?php else: ?><p class="muted">No inline preview for this file type. Use Download.</p><?php endif; ?>
  </div>
</div>

<?php if ($hist): ?>
<div class="card"><h2>Approval history</h2>
<table class="tbl"><tr><th>When</th><th>By</th><th>Action</th><th>Note</th></tr>
<?php foreach ($hist as $h): ?>
<tr><td class="nowrap"><?= e($h['created_at']) ?></td><td><?= e($h['full_name'] ?: '-') ?></td><td><?= e($h['action']) ?></td><td><?= e($h['note']) ?></td></tr>
<?php endforeach; ?></table></div>
<?php endif; ?>

<div class="card"><h2>Version history</h2>
<table class="tbl"><tr><th>Ver</th><th>File</th><th>Size</th><th>Uploaded by</th><th>When</th><th>Note</th><th></th></tr>
<?php foreach ($versions as $v): $isCur = (int)$v['version_no'] === (int)$d['current_version']; ?>
<tr class="<?= $isCur ? 'current' : '' ?>"><td>v<?= (int)$v['version_no'] ?><?= $isCur ? ' <span class="badge green">current</span>' : '' ?></td>
<td><?= e($v['original_name']) ?></td><td><?= format_size($v['size']) ?></td><td><?= e($v['full_name']) ?></td>
<td><?= e($v['uploaded_at']) ?></td><td><?= e($v['note']) ?></td>
<td class="nowrap">
  <?php if (can('doc.download')): ?><a class="btn small" href="<?= url('/documents/download.php?id=' . $id . '&v=' . $v['version_no']) ?>">Download</a><?php endif; ?>
  <?php if ($manage && !$isCur): ?>
  <form method="post" action="<?= url('/documents/restore_version.php') ?>" class="inline" data-confirm="Restore v<?= (int)$v['version_no'] ?> as a new version?">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version_no" value="<?= (int)$v['version_no'] ?>">
    <button class="btn small">Restore</button></form><?php endif; ?>
</td></tr>
<?php endforeach; ?></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>