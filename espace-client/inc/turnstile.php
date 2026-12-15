<?php
declare(strict_types=1);

function turnstile_enabled(array $config): bool
{
    return ($config['turnstile_enabled'] ?? false) === true;
}

function verify_turnstile(array $config, $token, string $action): bool
{
    if (!turnstile_enabled($config)) {
        return true;
    }
    $secret = $config['turnstile_secret'] ?? '';
    if (!is_string($secret) || $secret === '' || !function_exists('curl_init')) {
        error_log('Turnstile : clé secrète ou extension cURL indisponible.');
        return false;
    }
    if (!is_string($token) || $token === '' || strlen($token) > 2048) {
        return false;
    }
    $curl = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $result = is_string($response) ? json_decode($response, true) : null;
    if ($status !== 200 || !is_array($result)) {
        error_log('Turnstile : vérification indisponible.');
        return false;
    }
    return ($result['success'] ?? false) === true
        && ($result['action'] ?? '') === $action
        && in_array($result['hostname'] ?? '', ['ducdev.fr', 'lisbeth7788.github.io'], true);
}
