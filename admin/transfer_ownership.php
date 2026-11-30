<?php
require __DIR__ . '/../includes/auth.php';
require_perm('admin.users');
$users = q('SELECT id, CONCAT(full_name, " (", username, IF(is_active, "", ", inactive"), ")") AS name FROM users ORDER BY is_active DESC, full_name')->fetchAll();
$active = active_users();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $from = (int)($_POST['from_user'] ?? 0); $to = (int)($_POST['to_user'] ?? 0);
    if (!$from || !$to || $from === $to) flash('Choose two different users.', 'danger');
    elseif (!q('SELECT 1 FROM users WHERE id=? AND is_active=1', [$to])->fetch()) flash('Target user must be active.', 'danger');
    else {
        $st = q('UPDATE documents SET owner_id=? WHERE owner_id=?', [$to, $from]);
        $n = $st->rowCount();
        log_activity('transfer_ownership', 'user', $from, "$n documents moved from user #$from to user #$to");
        flash("$n document(s) transferred.");
    }
    redirect('/admin/transfer_ownership.php');
}
$counts = q('SELECT u.full_name, u.is_active, COUNT(d.id) n FROM users u LEFT JOIN documents d ON d.owner_id=u.id GROUP BY u.id HAVING n>0 ORDER BY n DESC')->fetchAll();
$pageTitle = 'Transfer ownership';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid2"><div class="card"><h2>Transfer document ownership</h2>
<p class="muted">Use when a staff member leaves. Moves ALL documents (including those in the recycle bin) to another active user.</p>
<form method="post" data-confirm="Transfer all documents now?"><?= csrf_field() ?>
<label>From <select name="from_user" required><option value="">-- select --</option><?= options($users, '') ?></select></label>
<label>To <select name="to_user" required><option value="">-- select --</option><?= options($active, '') ?></select></label>
<button class="btn primary">Transfer</button></form></div>
<div class="card"><h2>Documents per owner</h2><table class="tbl"><tr><th>User</th><th>Documents</th></tr>
<?php foreach ($counts as $c): ?><tr><td><?= e($c['full_name']) ?> <?= $c['is_active'] ? '' : '<span class="badge grey">inactive</span>' ?></td><td><?= (int)$c['n'] ?></td></tr><?php endforeach; ?></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
