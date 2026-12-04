<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

// Indique au site public (même domaine uniquement) si le visiteur est connecté.
header('Content-Type: application/json; charset=utf-8');
$user = current_user();
$justConnected = !empty($_SESSION['just_connected']);
unset($_SESSION['just_connected']);
echo json_encode($user
    ? ['connected' => true, 'name' => (string) $user['name'], 'mode' => $user['role'], 'csrf' => csrf_token(), 'justConnected' => $justConnected]
    : ['connected' => false], JSON_UNESCAPED_UNICODE);
