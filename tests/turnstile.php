<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../espace-client/inc/turnstile.php';

if (!verify_turnstile(['turnstile_enabled' => false], null, 'contact')) {
    throw new RuntimeException('La protection désactivée ne doit pas bloquer le formulaire.');
}
if (verify_turnstile(['turnstile_enabled' => true, 'turnstile_secret' => ''], 'token', 'contact')) {
    throw new RuntimeException('Une configuration active incomplète doit être refusée.');
}
if (verify_turnstile(['turnstile_enabled' => true, 'turnstile_secret' => 'secret'], null, 'contact')) {
    throw new RuntimeException('Un jeton manquant doit être refusé.');
}
echo "Turnstile configuration tests passed.\n";
