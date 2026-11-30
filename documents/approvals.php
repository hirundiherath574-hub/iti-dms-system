<?php
require __DIR__ . '/../includes/auth.php';
require_perm('doc.approve');
[$vis, $vp] = visibility_sql('d');
$rows = q("SELECT d.*, c.name AS category, dp.name AS department, u.full_name AS owner FROM documents d
           LEFT JOIN categories c ON c.id = d.category_id
           LEFT JOIN departments dp ON dp.id = d.department_id
           JOIN users u ON u.id = d.owner_id
           WHERE d.is_deleted = 0 AND d.approval_status = 'pending' AND $vis
           ORDER BY d.created_at", $vp)->fetchAll();
$pageTitle = 'Approvals';
include __DIR__ . '/../includes/header.php';
?>
<h1>Documents waiting for approval (<?= count($rows) ?>)</h1>
<div class="card">
<?php if (!$rows): ?><p class="muted">Nothing is waiting for approval.</p><?php else: ?>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>Ref No</th><th>Title</th><th>Category</th><th>Dept</th><th>Uploaded by</th><th>Submitted</th><th>Decision</th></tr>
  <?php foreach ($rows as $r): $mineDoc = !can_approve_doc($r); ?>
  <tr>
    <td class="nowrap"><?= e($r['ref_no']) ?></td>
    <td><a href="<?= url('/documents/view.php?id=' . (int)$r['id']) ?>"><?= e($r['title']) ?></a>
      <?= $r['confidentiality'] === 'confidential' ? ' <span class="badge red">confidential</span>' : '' ?></td>
    <td><?= e($r['category']) ?></td>
    <td><?= e($r['department'] ?: 'Common') ?></td>
    <td><?= e($r['owner']) ?></td>
    <td class="nowrap"><?= e(substr($r['created_at'], 0, 16)) ?></td>
    <td>
      <?php if ($mineDoc): ?><span class="muted">Another approver must decide</span>
      <?php else: ?>
      <div class="actions">
        <form method="post" action="<?= url('/documents/approve.php') ?>" class="inline"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve">
          <input type="hidden" name="back" value="/documents/approvals.php">
          <button class="btn small primary">Approve</button></form>
        <form method="post" action="<?= url('/documents/approve.php') ?>" class="inline"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject">
          <input type="hidden" name="back" value="/documents/approvals.php">
          <input name="note" placeholder="Reason (required)" required maxlength="255" style="width:170px;display:inline-block;margin:0">
          <button class="btn small danger">Reject</button></form>
      </div>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>