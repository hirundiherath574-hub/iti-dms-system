<?php
require __DIR__ . '/../includes/auth.php';
require_perm('admin.users');
$per = 50; $page = max(1, (int)get('page', '1'));
$w = ['1=1']; $p = [];
if (get('user')) { $w[] = 'l.user_id=?'; $p[] = (int)get('user'); }
if (get('action')) { $w[] = 'l.action=?'; $p[] = get('action'); }
if (get('q')) { $w[] = '(l.details LIKE ? OR l.username LIKE ?)'; $p[] = '%' . get('q') . '%'; $p[] = '%' . get('q') . '%'; }
if (get('from')) { $w[] = 'l.created_at >= ?'; $p[] = get('from') . ' 00:00:00'; }
if (get('to')) { $w[] = 'l.created_at <= ?'; $p[] = get('to') . ' 23:59:59'; }
$where = implode(' AND ', $w);
$total = (int)q("SELECT COUNT(*) FROM activity_log l WHERE $where", $p)->fetchColumn();
$rows = q("SELECT l.* FROM activity_log l WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p)->fetchAll();
$actions = q('SELECT DISTINCT action FROM activity_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Activity log';
include __DIR__ . '/../includes/header.php';
?>
<h1>Activity log (<?= $total ?>)</h1>
<div class="card"><form method="get" class="filters">
<label>User <select name="user"><option value="">All</option><?= options(q('SELECT id, full_name name FROM users ORDER BY full_name')->fetchAll(), get('user')) ?></select></label>
<label>Action <select name="action"><option value="">All</option><?php foreach ($actions as $a): ?><option <?= get('action') === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></label>
<label>Text <input name="q" value="<?= e(get('q')) ?>"></label>
<label>From <input type="date" name="from" value="<?= e(get('from')) ?>"></label><label>To <input type="date" name="to" value="<?= e(get('to')) ?>"></label>
<button class="btn primary">Filter</button></form></div>
<div class="card"><div class="tbl-wrap"><table class="tbl small"><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr>
<?php foreach ($rows as $r): ?><tr><td class="nowrap"><?= e($r['created_at']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['action']) ?></td>
<td><?= e($r['entity'] . ($r['entity_id'] ? ' #' . $r['entity_id'] : '')) ?></td><td><?= e($r['details']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?></table></div>
<?= pager($total, $page, $per) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
