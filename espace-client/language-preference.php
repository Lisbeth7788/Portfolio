<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user || $user['real_role'] !== 'client') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(401);
    }
    echo json_encode(['connected' => false], JSON_THROW_ON_ERROR);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['connected' => true, 'csrf' => csrf_token()], JSON_THROW_ON_ERROR);
    exit;
}
require_post();
$language = $_POST['language'] ?? '';
if (!is_string($language) || !in_array($language, ['fr', 'en', 'es'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Langue invalide.'], JSON_THROW_ON_ERROR);
    exit;
}
$pdo = db();
ensure_client_preferences_table($pdo);
$pdo->prepare('INSERT INTO client_preferences (user_id, language) VALUES (?, ?)
    ON DUPLICATE KEY UPDATE language = VALUES(language)')->execute([$user['id'], $language]);
echo json_encode(['saved' => true], JSON_THROW_ON_ERROR);
