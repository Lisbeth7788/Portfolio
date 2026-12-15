<?php
// Copiez ce fichier en config.php et renseignez vos valeurs. config.php ne doit jamais être publié.
return [
    'db_host' => 'localhost',
    'db_name' => 'espace_client',
    'db_user' => 'root',
    'db_pass' => '',
    // Clé secrète à usage unique pour créer le premier compte administrateur (setup.php).
    // Choisissez une longue valeur aléatoire (30 caractères minimum).
    'setup_key' => '',
    // Mettre true en production (HTTPS) pour que le cookie de session soit sécurisé.
    'secure_cookies' => false,
    // Paiements Stripe : ils restent désactivés tant que ONLINE_PAYMENTS_ENABLED vaut false.
    'stripe_secret' => '',
    // Activer uniquement après avoir configuré les deux clés Turnstile sur l'hébergement.
    'turnstile_enabled' => false,
    'turnstile_site_key' => '',
    'turnstile_secret' => '',
];
