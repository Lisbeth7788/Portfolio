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
