<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/roles.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/logger.php';

function current_user(): ?array { return $_SESSION['user'] ?? null; }
function uid(): int { return (int)($_SESSION['user']['id'] ?? 0); }

function require_login(bool $allowForcedChange = false): void {
    if (empty($_SESSION['user'])) redirect('/auth/login.php');
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        session_unset(); session_destroy(); session_start();
        flash('Session expired. Please log in again.', 'warning');
        redirect('/auth/login.php');
    }
    $_SESSION['last_activity'] = time();
    $u = q('SELECT is_active, role, must_change_password FROM users WHERE id=?', [uid()])->fetch();
    if (!$u || !$u['is_active']) { session_unset(); redirect('/auth/login.php'); }
    $_SESSION['user']['role'] = $u['role'];   // role changes apply immediately
    if ($u['must_change_password'] && !$allowForcedChange) redirect('/auth/change_password.php');
}

function require_perm(string $perm): void {
    require_login();
    if (!can($perm)) {
        http_response_code(403);
        $pageTitle = 'Access denied';
        include __DIR__ . '/header.php';
        echo '<div class="card"><h2>Access denied</h2><p>Your role does not allow this action.</p></div>';
        include __DIR__ . '/footer.php';
        exit;
    }
}
