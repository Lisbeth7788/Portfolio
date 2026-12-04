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
    // Clé secrète Stripe (facultative) : sans clé, les paiements sont simulés.
    'stripe_secret' => '',
];
