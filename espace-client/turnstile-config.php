<?php
declare(strict_types=1);
require __DIR__ . '/inc/turnstile.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ['https://ducdev.fr', 'https://lisbeth7788.github.io'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
$configFile = __DIR__ . '/inc/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    error_log('Turnstile : configuration absente.');
    exit('{"error":"unavailable"}');
}
$config = require $configFile;
$enabled = turnstile_enabled($config);
$siteKey = $config['turnstile_site_key'] ?? '';
if ($enabled && (!is_string($siteKey) || $siteKey === '')) {
    http_response_code(503);
    error_log('Turnstile : clé de site absente.');
    exit('{"error":"unavailable"}');
}
echo json_encode(['enabled' => $enabled, 'siteKey' => $enabled ? $siteKey : '']);
