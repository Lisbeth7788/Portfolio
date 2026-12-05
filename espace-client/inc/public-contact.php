<?php
declare(strict_types=1);

const CONTACT_PROJECTS = [
    'Création de site',
    'Refonte web',
    'Boutique en ligne',
    'Outil métier sur mesure',
    'Visibilité et performance',
    'Maintenance et suivi',
    "Demande d'accès à l'espace client",
    'Je ne sais pas encore',
];

function ensure_public_contacts_table(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS public_contacts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        project VARCHAR(120) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        handled_at TIMESTAMP NULL DEFAULT NULL,
        INDEX idx_contacts_handled (handled_at, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function validate_public_contact(array $input): array
{
    foreach (['nom', 'email', 'projet', 'message', 'site_web'] as $field) {
        if (isset($input[$field]) && !is_string($input[$field])) {
            return [null, 'La demande contient des données invalides.'];
        }
    }
    $name = trim($input['nom'] ?? '');
    $email = trim($input['email'] ?? '');
    $project = trim($input['projet'] ?? '');
    $message = trim($input['message'] ?? '');
    if (trim($input['site_web'] ?? '') !== '') {
        return [null, 'La demande ne peut pas être envoyée.'];
    }
    if ($name === '' || mb_strlen($name) > 120 || preg_match('/[\r\n]/', $name)) {
        return [null, 'Indiquez un nom valide (120 caractères maximum).'];
    }
    if (strlen($email) > 190 || preg_match('/[\r\n]/', $email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [null, 'Indiquez une adresse e-mail valide.'];
    }
    if (!in_array($project, CONTACT_PROJECTS, true)) {
        return [null, 'Choisissez un objet de demande valide.'];
    }
    if (mb_strlen($message) < 20 || mb_strlen($message) > 3000) {
        return [null, 'Décrivez votre projet en 20 à 3000 caractères.'];
    }
    return [['name' => $name, 'email' => $email, 'project' => $project, 'message' => $message], ''];
}
