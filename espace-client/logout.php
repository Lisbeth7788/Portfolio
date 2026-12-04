<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

require_post();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
}
session_destroy();
redirect('login.php?deconnexion=1');
