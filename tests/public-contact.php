<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../espace-client/inc/public-contact.php';

$valid = ['nom' => 'Élodie', 'email' => 'client@example.test', 'projet' => 'Création de site',
    'message' => 'Je souhaite présenter mon activité avec un site adapté.', 'site_web' => ''];
[$contact, $error] = validate_public_contact($valid);
if ($contact === null || $contact['name'] !== 'Élodie' || $error !== '') {
    throw new RuntimeException('Une demande valide doit être acceptée.');
}
[$contact, $error] = validate_public_contact(array_merge($valid, ['projet' => '  Application de réservation  ']));
if ($contact === null || $contact['project'] !== 'Application de réservation' || $error !== '') {
    throw new RuntimeException('Un objet libre valide doit être accepté et nettoyé.');
}
foreach ([
    ['email' => "client@example.test\r\nBcc: spam@example.test"],
    ['nom' => "Nom\nAutre"],
    ['nom' => str_repeat('a', 121)],
    ['projet' => '   '],
    ['projet' => str_repeat('a', 121)],
    ['projet' => "Projet\nAutre"],
    ['projet' => ['Projet']],
    ['message' => 'Trop court'],
    ['message' => str_repeat('a', 3001)],
    ['site_web' => 'spam'],
    ['email' => ['client@example.test']],
] as $invalid) {
    [$contact, $error] = validate_public_contact(array_merge($valid, $invalid));
    if ($contact !== null || $error === '') {
        throw new RuntimeException('Une demande invalide doit être refusée.');
    }
}
echo "Public contact validation tests passed.\n";
