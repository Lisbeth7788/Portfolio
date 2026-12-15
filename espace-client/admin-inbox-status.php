<?php
declare(strict_types=1);
define('ADMIN_BACKGROUND_REQUEST', true);
require __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/admin-inbox.php';

header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Session expirée.']);
    exit;
}
if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé.']);
    exit;
}

$pdo = db();
echo json_encode(admin_inbox_counts($pdo));
