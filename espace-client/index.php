<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = current_user();
redirect($user ? ($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php') : 'login.php');
