<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../espace-client/inc/client-preferences.php';

foreach (['fr', 'en', 'es'] as $language) {
    foreach (['project_update', 'project_new', 'message', 'reset'] as $kind) {
        [$subject, $body] = client_mail($language, $kind, ['{url}' => 'https://example.test/link', '{name}' => 'Test']);
        if ($subject === '' || !str_contains($body, 'https://example.test/link') || str_contains($body, '{url}')) {
            throw new RuntimeException("Courriel incomplet : $language / $kind");
        }
    }
}
try {
    client_mail('zz', 'reset', []);
    throw new RuntimeException('Une langue inconnue doit être refusée.');
} catch (InvalidArgumentException $expected) {
}
echo "Client preference mail tests passed.\n";
