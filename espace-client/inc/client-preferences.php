<?php
declare(strict_types=1);

function ensure_client_preferences_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_preferences (
        user_id INT UNSIGNED PRIMARY KEY,
        language VARCHAR(2) NOT NULL DEFAULT 'fr',
        marketing_consent_at DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function client_mail(string $language, string $kind, array $values): array
{
    $messages = [
        'fr' => [
            'project_update' => ['Mise à jour de votre projet', "Bonjour,\n\nUne nouveauté vous attend dans votre espace client DUC DEV.\n{url}\n\nDUC DEV"],
            'project_new' => ['Nouveau projet dans votre espace client', "Bonjour,\n\nUne nouveauté vous attend dans votre espace client DUC DEV.\n{url}\n\nDUC DEV"],
            'message' => ['Nouveau message dans votre espace client', "Bonjour,\n\nUne nouveauté vous attend dans votre espace client DUC DEV.\n{url}\n\nDUC DEV"],
            'reset' => ['Réinitialisation de votre mot de passe', "Bonjour {name},\n\nPour choisir un nouveau mot de passe (lien valable 1 heure) :\n{url}\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.\n\nDUC DEV"],
        ],
        'en' => [
            'project_update' => ['Your project has been updated', "Hello,\n\nThere is an update in your DUC DEV client area.\n{url}\n\nDUC DEV"],
            'project_new' => ['A new project in your client area', "Hello,\n\nThere is an update in your DUC DEV client area.\n{url}\n\nDUC DEV"],
            'message' => ['A new message in your client area', "Hello,\n\nThere is an update in your DUC DEV client area.\n{url}\n\nDUC DEV"],
            'reset' => ['Reset your password', "Hello {name},\n\nChoose a new password using this link (valid for one hour):\n{url}\n\nIf you did not request this, ignore this message. Your password will remain unchanged.\n\nDUC DEV"],
        ],
        'es' => [
            'project_update' => ['Actualización de su proyecto', "Hola:\n\nTiene una novedad en su área de cliente DUC DEV.\n{url}\n\nDUC DEV"],
            'project_new' => ['Un nuevo proyecto en su área de cliente', "Hola:\n\nTiene una novedad en su área de cliente DUC DEV.\n{url}\n\nDUC DEV"],
            'message' => ['Un nuevo mensaje en su área de cliente', "Hola:\n\nTiene una novedad en su área de cliente DUC DEV.\n{url}\n\nDUC DEV"],
            'reset' => ['Restablecimiento de su contraseña', "Hola {name}:\n\nElija una nueva contraseña con este enlace (válido durante una hora):\n{url}\n\nSi no ha solicitado este cambio, ignore este mensaje. Su contraseña no cambiará.\n\nDUC DEV"],
        ],
    ];
    if (!isset($messages[$language][$kind])) {
        throw new InvalidArgumentException('Modèle de courriel inconnu.');
    }
    return [
        $messages[$language][$kind][0],
        strtr($messages[$language][$kind][1], $values),
    ];
}
