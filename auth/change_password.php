<?php
require __DIR__ . '/../includes/auth.php';
require_login(true);

/** Password input with show/hide eye icon. */
function pw_field(string $label, string $name, string $id, string $extra = ''): string {
    return '<label>' . e($label) . '
      <span class="pw-wrap">
        <input type="password" name="' . e($name) . '" id="' . e($id) . '" required ' . $extra . '>
        <button type="button" class="pw-toggle" data-toggle-pw="' . e($id) . '" aria-label="Show or hide password">
          <svg class="eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg class="eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </span>
    </label>';
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $conf = (string)($_POST['confirm'] ?? '');
    $row = q('SELECT password_hash FROM users WHERE id=?', [uid()])->fetch();
    if (!password_verify($cur, $row['password_hash'])) $errors[] = 'Current password is incorrect.';
    if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors[] = 'Use letters and numbers in the new password.';
    if ($new !== $conf) $errors[] = 'Password confirmation does not match.';
    if ($new === $cur) $errors[] = 'New password must differ from the current one.';
    if (!$errors) {
        q('UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), uid()]);
        log_activity('password_changed', 'user', uid());
        session_regenerate_id(true);
        flash('Password changed.');
        redirect('/dashboard.php');
    }
}
$pageTitle = 'Change password';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h2>Change password</h2>
  
  <?php foreach ($errors as $er): ?><div class="alert danger"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <?= pw_field('Current password', 'current', 'pw-cur') ?>
    <?= pw_field('New password', 'new', 'pw-new', 'minlength="8"') ?>
    <?= pw_field('Confirm new password', 'confirm', 'pw-conf') ?>
    <button class="btn primary">Update password</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>