<?php
require __DIR__ . '/../includes/auth.php';
if (!empty($_SESSION['user'])) redirect('/dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $un = post('username'); $pw = (string)($_POST['password'] ?? '');
    $u = q('SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked FROM users WHERE username = ?', [$un])->fetch();
    if ($u && $u['is_locked']) {
        $err = 'Account temporarily locked after too many failed attempts. Try again later.';
    } elseif ($u && $u['is_active'] && password_verify($pw, $u['password_hash'])) {
        session_regenerate_id(true);
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        }
        q('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login=NOW() WHERE id=?', [$u['id']]);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'full_name' => $u['full_name'], 'role' => $u['role']];
        $_SESSION['last_activity'] = time();
        log_activity('login', 'user', (int)$u['id']);
        redirect('/dashboard.php');
    } else {
        if ($u) {
            $n = (int)$u['failed_attempts'] + 1;
            if ($n >= MAX_LOGIN_ATTEMPTS) q('UPDATE users SET failed_attempts=0, locked_until=DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id=?', [LOCK_MINUTES, $u['id']]);
            else q('UPDATE users SET failed_attempts=? WHERE id=?', [$n, $u['id']]);
        }
        log_activity('login_failed', 'user', $u ? (int)$u['id'] : null, 'username: ' . $un);
        $err = 'Invalid username or password.';
    }
}
$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="login-box card">
  <img class="login-logo" src="<?= e($logo) ?>" alt="ITI" height="64">
  <h2>ITI Document System</h2>
  <p class="sub">Irrigation Training Institute &ndash; Galgamuwa</p>
  <?php if ($err): ?><div class="alert danger"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label>Username <input name="username" required autofocus></label>
    <label>Password
      <span class="pw-wrap">
        <input type="password" name="password" id="pw" required>
        <button type="button" class="pw-toggle" data-toggle-pw="pw" aria-label="Show or hide password">
          <svg class="eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg class="eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </span>
    </label>
    <button class="btn primary block">Log in</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>