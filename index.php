<?php
require __DIR__ . '/includes/auth.php';
redirect(empty($_SESSION['user']) ? '/auth/login.php' : '/dashboard.php');
