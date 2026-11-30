<?php
require __DIR__ . '/../includes/auth.php';
require_perm('admin.users');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $name = post('name'); $act = (string)($_POST['action'] ?? 'save');
    if ($act === 'delete') {
        $n = (int)q('SELECT (SELECT COUNT(*) FROM users WHERE department_id = ?) + (SELECT COUNT(*) FROM documents WHERE department_id = ?)', [$id, $id])->fetchColumn();
        if ($n) flash('This department still has users or documents. Deactivate it instead.', 'danger');
        else { q('DELETE FROM departments WHERE id=?', [$id]); log_activity('department_delete', 'department', $id); flash('Department deleted.'); }
    } elseif ($act === 'toggle') {
        q('UPDATE departments SET is_active = 1 - is_active WHERE id=?', [$id]);
        log_activity('department_toggle', 'department', $id);
        flash('Department status changed.');
    } elseif ($name === '') {
        flash('Name is required.', 'danger');
    } elseif (q('SELECT 1 FROM departments WHERE name=? AND id<>?', [$name, $id])->fetch()) {
        flash('A department with that name already exists.', 'danger');
    } else {
        if ($id) q('UPDATE departments SET name=? WHERE id=?', [$name, $id]);
        else { q('INSERT INTO departments(name) VALUES(?)', [$name]); $id = (int)db()->lastInsertId(); }
        log_activity('department_save', 'department', $id, $name);
        flash('Department saved.');
    }
    redirect('/admin/departments.php');
}

$rows = q('SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id) AS users_n,
                  (SELECT COUNT(*) FROM documents x WHERE x.department_id = d.id) AS docs_n
           FROM departments d ORDER BY d.name')->fetchAll();
$pageTitle = 'Departments';
include __DIR__ . '/../includes/header.php';
?>
<h1>Departments</h1>
<div class="card">
  <p class="muted">Users only see documents of their own department, plus <strong>Common</strong> documents. Admins see everything.</p>
  <div class="tbl-wrap"><table class="tbl">
    <tr><th>Name</th><th>Users</th><th>Documents</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $r): $fid = 'f' . (int)$r['id']; ?>
    <tr>
      <td><input form="<?= $fid ?>" name="name" value="<?= e($r['name']) ?>" required></td>
      <td><?= (int)$r['users_n'] ?></td><td><?= (int)$r['docs_n'] ?></td>
      <td><span class="badge <?= $r['is_active'] ? 'green' : 'grey' ?>"><?= $r['is_active'] ? 'active' : 'inactive' ?></span></td>
      <td class="nowrap">
        <button form="<?= $fid ?>" class="btn small primary">Save</button>
        <button form="<?= $fid ?>" class="btn small" name="action" value="toggle"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
        <?php if (!$r['users_n'] && !$r['docs_n']): ?>
          <button form="<?= $fid ?>" class="btn small danger" name="action" value="delete" onclick="return confirm('Delete this department?')">Delete</button>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <tr>
      <td><input form="fnew" name="name" placeholder="New department" required></td>
      <td></td><td></td><td></td>
      <td><button form="fnew" class="btn small primary">Add</button></td>
    </tr>
  </table></div>
  <?php foreach ($rows as $r): ?>
    <form id="f<?= (int)$r['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"></form>
  <?php endforeach; ?>
  <form id="fnew" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="0"></form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>