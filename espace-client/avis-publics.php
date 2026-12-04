<?php
declare(strict_types=1);

// Liste publique des avis validés : prénom, note, texte, mois. Aucune donnée sensible, aucune session.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');

$out = ['reviews' => []];
$configFile = __DIR__ . '/inc/config.php';
if (!is_file($configFile)) {
    error_log('Avis publics : configuration manquante.');
    http_response_code(503);
    echo json_encode(['error' => 'Avis indisponibles.'], JSON_UNESCAPED_UNICODE);
    exit;
}
try {
    $config = require $configFile;
    $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']),
        $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $rows = $pdo->query("SELECT r.rating, r.body, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id
        WHERE r.status = 'publie' ORDER BY r.created_at DESC LIMIT 12")->fetchAll();
    foreach ($rows as $r) {
        $first = preg_split('/\s+/u', trim((string) $r['name']))[0] ?? '';
        $out['reviews'][] = [
            'name' => mb_substr($first, 0, 30),
            'rating' => (int) $r['rating'],
            'body' => (string) $r['body'],
            'date' => substr((string) $r['created_at'], 0, 7),
        ];
    }
} catch (PDOException $exception) {
    error_log('Avis publics : lecture indisponible. ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Avis indisponibles.'], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
