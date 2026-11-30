<?php
require __DIR__ . '/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['user'])) {
    csrf_verify();
    log_activity('logout', 'user', uid());
    session_unset(); session_destroy();
}
redirect('/auth/login.php');
