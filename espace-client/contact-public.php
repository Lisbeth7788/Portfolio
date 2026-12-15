<?php
declare(strict_types=1);
require __DIR__ . '/inc/public-contact.php';
require __DIR__ . '/inc/turnstile.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; base-uri 'none'; frame-ancestors 'none'");

$allowedOrigins = [
    'https://ducdev.fr',
    'https://lisbeth7788.github.io',
];
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

function contact_response(int $status, string $message): never
{
    http_response_code($status);
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $status === 200, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Contact — DUC DEV</title></head><body><main><h1>Contact DUC DEV</h1><p>'
            . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p><p><a href="../contact.html#formulaire-contact">Retour au formulaire de contact</a></p></main></body></html>';
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    contact_response(405, 'Utilisez le formulaire de contact pour envoyer votre demande.');
}
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    contact_response(403, 'Origine de la demande non autorisée.');
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 20000) {
    contact_response(413, 'Votre demande est trop volumineuse.');
}
[$contact, $validationError] = validate_public_contact($_POST);
if ($contact === null) {
    contact_response(422, $validationError);
}

$configFile = __DIR__ . '/inc/config.php';
if (!is_file($configFile)) {
    error_log('Formulaire de contact : configuration manquante.');
    contact_response(503, 'Le formulaire est momentanément indisponible. Réessayez plus tard.');
}
$config = require $configFile;
try {
    $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']),
        $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS contact_rate_limits (
        ip_hash CHAR(64) PRIMARY KEY,
        window_start DATETIME NOT NULL,
        attempts INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pdo->exec('DELETE FROM contact_rate_limits WHERE window_start < NOW() - INTERVAL 1 DAY');
    $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $stmt = $pdo->prepare('INSERT INTO contact_rate_limits (ip_hash, window_start, attempts) VALUES (?, NOW(), 1)
        ON DUPLICATE KEY UPDATE
        attempts = IF(window_start < NOW() - INTERVAL 1 HOUR, 1, attempts + 1),
        window_start = IF(window_start < NOW() - INTERVAL 1 HOUR, NOW(), window_start)');
    $stmt->execute([$ipHash]);
    $stmt = $pdo->prepare('SELECT attempts FROM contact_rate_limits WHERE ip_hash = ?');
    $stmt->execute([$ipHash]);
    if ((int) $stmt->fetchColumn() > 5) {
        contact_response(429, 'Trop de demandes depuis cette connexion. Réessayez dans une heure.');
    }
    if (!verify_turnstile($config, $_POST['cf-turnstile-response'] ?? null, 'contact')) {
        contact_response(422, 'La vérification de sécurité a échoué. Réessayez.');
    }
    ensure_public_contacts_table($pdo);
    $stmt = $pdo->prepare('INSERT INTO public_contacts (name, email, project, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$contact['name'], $contact['email'], $contact['project'], $contact['message']]);
} catch (PDOException $exception) {
    error_log('Formulaire de contact : enregistrement indisponible. ' . $exception->getMessage());
    contact_response(503, 'Le formulaire est momentanément indisponible. Réessayez plus tard.');
}

$subject = '=?UTF-8?B?' . base64_encode('Nouvelle demande de contact — DUC DEV') . '?=';
$body = "Nouvelle demande depuis le site DUC DEV\n\n"
    . "Nom : " . $contact['name'] . "\nE-mail : " . $contact['email'] . "\nBesoin : " . $contact['project']
    . "\n\nMessage :\n" . $contact['message'];
$headers = "From: DUC DEV <no-reply@ducdev.fr>\r\n"
    . 'Reply-To: ' . $contact['email'] . "\r\nContent-Type: text/plain; charset=UTF-8\r\nX-Mailer: DUC DEV";
if (!function_exists('mail') || !mail('ducteillisbeth36@gmail.com', $subject, $body, $headers)) {
    error_log('Formulaire de contact : notification e-mail impossible ; demande enregistrée dans l’administration.');
}
contact_response(200, 'Votre demande a bien été enregistrée. Nous vous répondrons par e-mail.');
