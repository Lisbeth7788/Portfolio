<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration manquante : copiez inc/config.example.php en inc/config.php.');
}
$config = require $configFile;
require_once __DIR__ . '/stripe-receipts.php';
require_once __DIR__ . '/project-payment.php';
require_once __DIR__ . '/client-preferences.php';
require_once __DIR__ . '/turnstile.php';
require_once __DIR__ . '/first-order-promotion.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');

header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' https://challenges.cloudflare.com; connect-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

const SESSION_IDLE_SECONDS = 1800;
const MAX_FAILED_PER_EMAIL = 5;
const MAX_FAILED_PER_IP = 20;
const LOCK_MINUTES = 15;
const ONLINE_PAYMENTS_ENABLED = false;
const BASE_URL = 'https://ducdev.fr/espace-client';
const MAIL_FROM = 'DUC DEV <no-reply@ducdev.fr>';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool) ($config['secure_cookies'] ?? false),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_name('espace_session');
session_start();

if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_IDLE_SECONDS) {
    $_SESSION = [];
    session_regenerate_id(true);
}
if (!defined('ADMIN_BACKGROUND_REQUEST') || !ADMIN_BACKGROUND_REQUEST) {
    $_SESSION['last_activity'] = time();
}

function db(): PDO
{
    global $config;
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_name']);
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function send_mail(string $to, string $subject, string $body): bool
{
    // Les retours à la ligne sont retirés pour empêcher l'injection d'en-têtes.
    $to = str_replace(["\r", "\n"], '', $to);
    $subject = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $subject)) . '?=';
    $headers = "From: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8\r\nX-Mailer: DUC DEV";
    $sent = function_exists('mail') && @mail($to, $subject, $body, $headers);
    if (!$sent) {
        error_log('DUC DEV : échec de transmission d’un e-mail au service de messagerie.');
    }
    return $sent;
}

function notify_admin(string $subject, string $body): void
{
    $stmt = db()->query("SELECT email FROM users WHERE role = 'admin' AND is_active = 1 AND password_hash IS NOT NULL");
    $admins = $stmt->fetchAll();
    if (!$admins) {
        error_log('DUC DEV : aucune adresse administrateur active pour les notifications.');
    }
    foreach ($admins as $row) {
        send_mail($row['email'], $subject, $body . "\n\n" . BASE_URL . '/admin-login.php');
    }
}

function notify_client(int $userId, string $kind, string $path): bool
{
    ensure_client_preferences_table(db());
    $stmt = db()->prepare("SELECT u.email, COALESCE(p.language, 'fr') AS language FROM users u LEFT JOIN client_preferences p ON p.user_id = u.id WHERE u.id = ? AND u.role = 'client' AND u.is_active = 1");
    $stmt->execute([$userId]);
    $client = $stmt->fetch();
    if (!$client) {
        return true;
    }
    [$subject, $body] = client_mail($client['language'], $kind, ['{url}' => BASE_URL . '/' . $path]);
    return send_mail($client['email'], $subject, $body);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function require_post(): void
{
    $sent = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Requête refusée. Rechargez la page et réessayez.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, email, name, role FROM users WHERE id = ? AND is_active = 1 AND password_hash IS NOT NULL');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        $_SESSION = [];
        return null;
    }
    $user['real_role'] = $user['role'];
    if ($user['role'] === 'admin' && ($_SESSION['mode'] ?? 'admin') === 'client') {
        $user['role'] = 'client';
    }
    return $user;
}

function require_login(?string $role = null): array
{
    $user = current_user();
    if (!$user) {
        redirect($role === 'admin' ? 'admin-login.php' : 'login.php');
    }
    if ($role === 'admin' && $user['real_role'] === 'admin' && $user['role'] !== 'admin') {
        redirect('admin-login.php');
    }
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        exit('Accès refusé.');
    }
    return $user;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function password_error(string $password): ?string
{
    if (strlen($password) < 12) {
        return 'Le mot de passe doit contenir au moins 12 caractères.';
    }
    if (strlen($password) > 200) {
        return 'Le mot de passe est trop long.';
    }
    return null;
}

function ensure_messages_table(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    db()->exec('CREATE TABLE IF NOT EXISTS messages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        project_id INT UNSIGNED NULL,
        sender ENUM(\'client\',\'admin\') NOT NULL,
        body TEXT NOT NULL,
        rating TINYINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        read_at TIMESTAMP NULL DEFAULT NULL,
        INDEX idx_messages_user (user_id, created_at),
        INDEX idx_messages_project (project_id),
        INDEX idx_messages_unread (sender, read_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $has = db()->query("SHOW COLUMNS FROM messages LIKE 'project_id'");
    if (!$has->fetch()) {
        try {
            db()->exec('ALTER TABLE messages ADD COLUMN project_id INT UNSIGNED NULL, ADD INDEX idx_messages_project (project_id)');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '42S21') {
                throw $exception;
            }
        }
    }
    $ready = true;
}

function ensure_reviews_table(): void
{
    db()->exec('CREATE TABLE IF NOT EXISTS reviews (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        rating TINYINT UNSIGNED NOT NULL,
        body TEXT NOT NULL,
        status ENUM(\'attente\',\'publie\',\'refuse\') NOT NULL DEFAULT \'attente\',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_reviews_status (status, created_at),
        INDEX idx_reviews_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

const REVIEW_STATUSES = ['attente' => 'À valider', 'publie' => 'Publié', 'refuse' => 'Non publié'];

const PROJECT_STATUSES = [
    'brouillon' => 'À finaliser',
    'demande' => 'Devis à préparer',
    'accepte' => 'Accepté',
    'apayer' => 'Paiement en attente',
    'paye' => 'Payé',
    'encours' => 'En cours',
    'termine' => 'Terminé',
    'refuse' => 'Refusé',
];

const SERVICES = [
    'page-unique' => 'Page unique',
    'vitrine' => 'Site vitrine',
    'boutique' => 'Boutique en ligne',
    'application' => 'Application web ou mobile',
    'refonte' => 'Refonte d’un site existant',
    'outil' => 'Outil métier sur mesure',
    'visibilite' => 'Visibilité et performance (SEO)',
    'suivi' => 'Sécurité, mise en ligne et suivi',
];

function ensure_offers_schema(): void
{
    $pdo = db();
    ensure_schema_columns($pdo, 'offers', ['features' => 'TEXT NULL', 'delay_label' => "VARCHAR(80) NOT NULL DEFAULT ''", 'service' => "VARCHAR(30) NOT NULL DEFAULT ''"]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS option_prices (opt_key VARCHAR(40) PRIMARY KEY, amount DECIMAL(10,2) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    foreach (['offers' => ['price_amount' => 'DECIMAL(10,2) NULL'], 'projects' => [
        'offer_id' => 'INT NULL', 'estimate_snapshot' => 'TEXT NULL', 'stripe_session' => 'VARCHAR(120) NULL',
        'confirmed_payment_session' => 'VARCHAR(120) NULL', 'confirmed_payment_amount' => 'DECIMAL(10,2) NULL',
        'confirmed_payment_user_id' => 'INT UNSIGNED NULL',
    ]] as $table => $cols) {
        ensure_schema_columns($pdo, $table, $cols);
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS app_flags (name VARCHAR(60) PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // Estimations de départ, modifiables dans l'administration ; appliquées une seule fois.
    $priced = $pdo->prepare('INSERT IGNORE INTO app_flags (name) VALUES (?)');
    $priced->execute(['prices_seed_v1']);
    if ($priced->rowCount() === 1) {
        $offerBase = ['page-unique' => 490, 'vitrine' => 1290, 'boutique' => 2490, 'application' => 4900, 'refonte' => 1490, 'suivi' => 49];
        $upd = $pdo->prepare("UPDATE offers SET price_amount = ? WHERE service = ? AND price_amount IS NULL");
        foreach ($offerBase as $svc => $amt) {
            $upd->execute([$amt, $svc]);
        }
        $optBase = ['seo' => 290, 'multilingue' => 390, 'reservation' => 450, 'paiement' => 350, 'contenus' => 400, 'identite' => 350, 'maintenance' => 49,
            'formation' => 150, 'comptes' => 600, 'notifications' => 300, 'appli-mobile' => 2500, 'tableau-bord' => 700, 'api' => 500];
        $ins = $pdo->prepare('INSERT IGNORE INTO option_prices (opt_key, amount) VALUES (?, ?)');
        foreach ($optBase as $k => $amt) {
            $ins->execute([$k, $amt]);
        }
    }
    $done = $pdo->prepare('INSERT IGNORE INTO app_flags (name) VALUES (?)');
    $done->execute(['offers_seed_v1']);
    if ($done->rowCount() === 0 || (int) $pdo->query('SELECT COUNT(*) FROM offers')->fetchColumn() > 0) {
        return;
    }
    $seed = $pdo->prepare('INSERT INTO offers (title, description, price_label, delay_label, features, sort_order, service) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $priceOnRequest = 'Sur devis';
    $defaults = [
        ['Page unique', 'Une page claire et soignée pour présenter votre activité et encourager la prise de contact.', $priceOnRequest, '1 à 2 semaines',
            "Design adapté à votre activité\nVersion mobile\nFormulaire ou appel à l’action\nSEO de base et bonnes pratiques de sécurité"],
        ['Site vitrine', 'Un site de 3 à 5 pages pour présenter votre entreprise, vos offres et vos réalisations.', $priceOnRequest, '3 à 5 semaines',
            "Structure pensée pour vos visiteurs\nDesign sur mesure et version mobile\nFormulaire de contact\nSEO technique et configuration HTTPS"],
        ['Boutique en ligne', 'Une boutique simple, conçue autour de votre catalogue et de votre parcours de commande.', $priceOnRequest, '5 à 8 semaines',
            "Catalogue et fiches produits\nPanier et parcours de commande\nPaiement via un prestataire adapté\nPrise en main de votre outil"],
        ['Application web ou mobile', 'Une application sur mesure pour vos clients ou votre équipe : comptes utilisateurs, tableau de bord, réservations, suivi.', $priceOnRequest, '2 à 4 mois',
            "Cahier des charges et maquettes\nComptes utilisateurs et espace sécurisé\nTableau de bord et notifications\nVersion web adaptée au mobile (ou application mobile selon le besoin)\nTests, mise en ligne et formation"],
        ['Refonte d’un site existant', 'Moderniser un site : design, performance, sécurité et référencement.', $priceOnRequest, '3 à 6 semaines',
            "Audit de l’existant\nNouveau design et version mobile\nConservation du référencement\nMise en ligne accompagnée"],
        ['Maintenance et suivi', 'Un accompagnement régulier pour garder votre site ou votre application à jour et sécurisé.', 'Forfait mensuel sur devis', 'Selon le forfait',
            "Mises à jour et sauvegardes\nSurveillance de la sécurité\nCorrections et petites évolutions\nSupport par e-mail"],
    ];
    foreach ($defaults as $i => $d) {
        $seed->execute([$d[0], $d[1], $d[2], $d[3], $d[4], ($i + 1) * 10, ['page-unique', 'vitrine', 'boutique', 'application', 'refonte', 'suivi'][$i]]);
    }
}

function ensure_schema_columns(PDO $pdo, string $table, array $columns): void
{
    foreach ($columns as $col => $def) {
        $has = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $has->execute([$table, $col]);
        if ((int) $has->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $col . ' ' . $def);
        }
    }
}

const PROJECT_OPTIONS = [
    'seo' => 'Référencement (SEO)',
    'multilingue' => 'Site multilingue',
    'reservation' => 'Réservation / prise de rendez-vous',
    'paiement' => 'Paiement en ligne',
    'contenus' => 'Rédaction des contenus',
    'identite' => 'Logo / identité visuelle',
    'maintenance' => 'Maintenance et suivi',
    'formation' => 'Formation à la gestion du site',
    'comptes' => 'Comptes utilisateurs et espace sécurisé',
    'notifications' => 'Notifications (e-mail, mobile)',
    'appli-mobile' => 'Application mobile (iOS / Android)',
    'tableau-bord' => 'Tableau de bord et statistiques',
    'api' => 'Connexion à d’autres outils (API)',
];

const BUDGETS = [
    '' => 'Je ne sais pas encore',
    'moins-500' => 'Moins de 500 €',
    '500-1500' => '500 à 1 500 €',
    '1500-3000' => '1 500 à 3 000 €',
    'plus-3000' => 'Plus de 3 000 €',
];

const WANTED_DELAYS = [
    '' => 'Sans contrainte',
    'urgent' => 'Urgent (moins de 2 semaines)',
    '1-mois' => 'Environ 1 mois',
    '2-3-mois' => '2 à 3 mois',
    'flexible' => 'Flexible',
];

function option_prices(): array
{
    $out = [];
    foreach (db()->query('SELECT opt_key, amount FROM option_prices')->fetchAll() as $r) {
        $out[$r['opt_key']] = (float) $r['amount'];
    }
    return $out;
}

// Estimation : le total n'est affiché que si tous les éléments choisis ont un prix.
function quote(?int $offerId, string $optionsCsv): array
{
    $lines = [];
    $total = 0.0;
    $complete = true;
    if ($offerId) {
        $s = db()->prepare('SELECT title, price_amount FROM offers WHERE id = ?');
        $s->execute([$offerId]);
        if ($o = $s->fetch()) {
            $amount = $o['price_amount'] === null ? null : (float) $o['price_amount'];
            $lines[] = [$o['title'], $amount];
            $amount === null ? $complete = false : $total += $amount;
        }
    }
    $prices = option_prices();
    foreach (array_filter(explode(',', $optionsCsv)) as $key) {
        if (!isset(PROJECT_OPTIONS[$key])) {
            continue;
        }
        $amount = $prices[$key] ?? null;
        $lines[] = [PROJECT_OPTIONS[$key], $amount];
        $amount === null ? $complete = false : $total += $amount;
    }
    return ['lines' => $lines, 'total' => $total, 'complete' => $complete && $lines !== [] && $total > 0];
}

function decode_estimate_snapshot(string $snapshot): array
{
    $estimate = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($estimate) || !isset($estimate['lines'], $estimate['total'], $estimate['complete'])
        || !is_array($estimate['lines']) || !is_numeric($estimate['total']) || !is_bool($estimate['complete'])) {
        throw new UnexpectedValueException('Estimation enregistrée invalide.');
    }
    foreach ($estimate['lines'] as $line) {
        if (!is_array($line) || !isset($line[0]) || !is_string($line[0]) || !array_key_exists(1, $line)
            || ($line[1] !== null && !is_numeric($line[1]))) {
            throw new UnexpectedValueException('Ligne d’estimation invalide.');
        }
    }
    if (isset($estimate['offer_features']) && (!is_array($estimate['offer_features'])
        || count(array_filter($estimate['offer_features'], static fn ($value) => !is_string($value))) > 0)) {
        throw new UnexpectedValueException('Contenu de l’offre invalide.');
    }
    return $estimate;
}

function update_estimate_options(string $snapshot, string $oldOptions, string $newOptions): array
{
    $estimate = decode_estimate_snapshot($snapshot);
    $old = array_values(array_filter(explode(',', $oldOptions), 'strlen'));
    $new = array_values(array_filter(explode(',', $newOptions), 'strlen'));
    if (count($old) !== count(array_unique($old)) || count($new) !== count(array_unique($new))
        || count(array_filter(array_merge($old, $new), static fn ($key) => !isset(PROJECT_OPTIONS[$key]))) > 0) {
        throw new UnexpectedValueException('Options de l’estimation invalides.');
    }
    $base = [];
    $savedOptions = [];
    $index = 0;
    foreach ($estimate['lines'] as $line) {
        if (($line[2] ?? '') === 'offer') {
            $base[] = $line;
        } elseif (($line[2] ?? '') === 'option' && isset($old[$index]) && $line[0] === PROJECT_OPTIONS[$old[$index]]) {
            $savedOptions[$old[$index++]] = $line;
        } else {
            throw new UnexpectedValueException('Les options ne correspondent pas à l’estimation enregistrée.');
        }
    }
    if ($index !== count($old)) {
        throw new UnexpectedValueException('Les options ne correspondent pas à l’estimation enregistrée.');
    }
    $prices = option_prices();
    $lines = $base;
    foreach ($new as $key) {
        $lines[] = $savedOptions[$key] ?? [PROJECT_OPTIONS[$key], $prices[$key] ?? null, 'option'];
    }
    $total = 0.0;
    $complete = $lines !== [];
    foreach ($lines as $line) {
        if ($line[1] === null) {
            $complete = false;
        } else {
            $total += (float) $line[1];
        }
    }
    $estimate['lines'] = $lines;
    $estimate['total'] = $total;
    $estimate['complete'] = $complete && $total > 0;
    return $estimate;
}

function estimate_project_price(array $estimate): ?string
{
    return $estimate['complete'] ? number_format((float) $estimate['total'], 2, '.', '') : null;
}

function estimate_options_version(array $project): string
{
    return hash('sha256', (string) $project['options'] . "\0" . (string) $project['estimate_snapshot']);
}

function stripe_request(string $method, string $path, array $params = [], int $timeout = 15): ?array
{
    $key = (string) ($GLOBALS['config']['stripe_secret'] ?? '');
    if ($key === '' || !function_exists('curl_init')) {
        return null;
    }
    $url = 'https://api.stripe.com/v1/' . $path;
    if ($method === 'GET' && $params) {
        $url .= '?' . http_build_query($params);
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_USERPWD => $key . ':', CURLOPT_CUSTOMREQUEST => $method]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = is_string($body) ? json_decode($body, true) : null;
    return $code >= 200 && $code < 300 && is_array($data) ? $data : null;
}

function review_payment_status(int $userId): string
{
    $stmt = db()->prepare("SELECT id, stripe_session FROM projects WHERE user_id = ? AND stripe_session IS NOT NULL AND stripe_session <> 'demo'");
    $stmt->execute([$userId]);
    $unavailable = false;
    foreach ($stmt->fetchAll() as $project) {
        $sessionId = (string) $project['stripe_session'];
        if (strncmp($sessionId, 'cs_live_', 8) !== 0) {
            continue;
        }
        $session = stripe_request('GET', 'checkout/sessions/' . rawurlencode($sessionId));
        if ($session === null) {
            $unavailable = true;
            continue;
        }
        if (($session['livemode'] ?? false) === true
            && ($session['payment_status'] ?? '') === 'paid'
            && (int) ($session['amount_total'] ?? 0) > 0
            && (string) ($session['client_reference_id'] ?? '') === (string) $project['id']) {
            return 'paid';
        }
    }
    return $unavailable ? 'unavailable' : 'unpaid';
}

function ensure_crm_columns(): void
{
    if (!db()->query("SHOW COLUMNS FROM users LIKE 'admin_notes'")->fetchAll()) {
        db()->exec('ALTER TABLE users ADD COLUMN admin_notes TEXT NULL');
    }
    db()->exec('CREATE TABLE IF NOT EXISTS projects (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL,
        title VARCHAR(150) NOT NULL,
        description TEXT NULL,
        price DECIMAL(10,2) NULL,
        delay_label VARCHAR(80) NOT NULL DEFAULT \'\',
        status VARCHAR(20) NOT NULL DEFAULT \'demande\',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_projects_user (user_id),
        INDEX idx_projects_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!db()->query("SHOW COLUMNS FROM projects LIKE 'service'")->fetchAll()) {
        db()->exec("ALTER TABLE projects ADD COLUMN service VARCHAR(30) NOT NULL DEFAULT '', ADD COLUMN options VARCHAR(255) NOT NULL DEFAULT '',
            ADD COLUMN budget VARCHAR(20) NOT NULL DEFAULT '', ADD COLUMN wanted_delay VARCHAR(20) NOT NULL DEFAULT '', ADD COLUMN admin_note TEXT NULL");
    }
    if (!db()->query("SHOW COLUMNS FROM projects LIKE 'admin_seen'")->fetchAll()) {
        db()->exec('ALTER TABLE projects ADD COLUMN admin_seen TINYINT(1) NOT NULL DEFAULT 0');
        db()->exec('UPDATE projects SET admin_seen = 1');
    }
    if (!db()->query("SHOW COLUMNS FROM projects LIKE 'due_date'")->fetchAll()) {
        try {
            db()->exec('ALTER TABLE projects ADD COLUMN due_date DATE NULL');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '42S21') {
                throw $exception;
            }
        }
    }
}

const MAX_PENDING_REQUESTS = 1000;

function paginate(array $items, string $param, int $perPage = 20): array
{
    $pages = max(1, (int) ceil(count($items) / $perPage));
    $page = min($pages, max(1, (int) ($_GET[$param] ?? 1)));
    return ['items' => array_slice($items, ($page - 1) * $perPage, $perPage), 'page' => $page, 'pages' => $pages];
}

function pager(array $pg, string $base): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pager" aria-label="Pagination">';
    if ($pg['page'] > 1) {
        $html .= '<a href="' . e($base . 'page=' . ($pg['page'] - 1)) . '">← Précédent</a>';
    }
    $html .= '<span>Page ' . $pg['page'] . ' / ' . $pg['pages'] . '</span>';
    if ($pg['page'] < $pg['pages']) {
        $html .= '<a href="' . e($base . 'page=' . ($pg['page'] + 1)) . '">Suivant →</a>';
    }
    return $html . '</nav>';
}

const ACTIVITY_KINDS = [
    'inscription' => 'Création du compte',
    'connexion' => 'Connexion',
    'echec' => 'Tentative de connexion échouée',
    'demande' => 'Demande de projet',
    'message' => 'Message envoyé',
];

function ensure_activity_table(): void
{
    db()->exec('CREATE TABLE IF NOT EXISTS user_activity (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        kind VARCHAR(20) NOT NULL,
        detail VARCHAR(190) NOT NULL DEFAULT \'\',
        ip VARCHAR(45) NOT NULL DEFAULT \'\',
        user_agent VARCHAR(200) NOT NULL DEFAULT \'\',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_activity_user (user_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

// L'historique ne doit jamais bloquer l'action de l'utilisateur.
function log_activity(int $userId, string $kind, string $detail = ''): void
{
    try {
        ensure_activity_table();
        db()->prepare('INSERT INTO user_activity (user_id, kind, detail, ip, user_agent) VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $kind, mb_substr($detail, 0, 190), client_ip(), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200)]);
        if ($kind === 'connexion') {
            db()->exec('DELETE FROM user_activity WHERE created_at < (NOW() - INTERVAL 12 MONTH)');
        }
    } catch (Throwable $e) {
        error_log('Historique des activités indisponible : ' . $e->getMessage());
    }
}

function device_label(string $ua): string
{
    $browser = 'Navigateur inconnu';
    foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) {
            $browser = $name;
            break;
        }
    }
    $os = 'système inconnu';
    foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) {
            $os = $name;
            break;
        }
    }
    return $browser . ' / ' . $os;
}

function option_labels(string $csv): string
{
    $out = [];
    foreach (explode(',', $csv) as $k) {
        if (isset(PROJECT_OPTIONS[$k])) {
            $out[] = PROJECT_OPTIONS[$k];
        }
    }
    return $out ? implode(', ', $out) : '—';
}

function posted_options(): string
{
    $picked = array_filter((array) ($_POST['options'] ?? []), static fn ($k) => is_string($k) && isset(PROJECT_OPTIONS[$k]));
    return implode(',', array_unique($picked));
}

function money(?string $v): string
{
    return $v === null || $v === '' ? '—' : number_format((float) $v, 2, ',', ' ') . ' €';
}
function unread_count(array $user): int
{
    ensure_messages_table();
    if ($user['role'] === 'admin') {
        $stmt = db()->query("SELECT COUNT(*) FROM messages m JOIN users u ON u.id = m.user_id
            WHERE m.sender = 'client' AND m.read_at IS NULL
            AND ((u.role = 'client' AND u.password_hash IS NOT NULL) OR u.role = 'admin')");
    } else {
        $stmt = db()->prepare("SELECT COUNT(*) FROM messages WHERE sender = 'admin' AND read_at IS NULL AND user_id = ?");
        $stmt->execute([$user['id']]);
    }
    return (int) $stmt->fetchColumn();
}

function back_link(?array $user, bool $compact = false): string
{
    $cur = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    $href = '';
    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($ref !== '') {
        $p = parse_url($ref);
        if (($p['host'] ?? '') === parse_url(BASE_URL, PHP_URL_HOST) && basename($p['path'] ?? '') !== $cur) {
            $href = $ref;
        }
    }
    if ($href === '') {
        $home = '../index.html';
        if ($user) {
            $home = $user['role'] === 'admin' ? 'admin.php' : 'dashboard.php';
        }
        $href = $cur === $home ? '../index.html' : $home;
    }
    $label = $compact ? '← Retour' : '← Retour à la page précédente';
    $accessibleLabel = $compact ? ' aria-label="Retour à la page précédente"' : '';
    return '<p class="back"><a href="' . e($href) . '"' . $accessibleLabel . '>' . $label . '</a></p>';
}

function page_header(string $title, ?array $user = null, bool $adminTheme = false): void
{
    $isAdmin = $adminTheme || ($user && $user['role'] === 'admin');
    $GLOBALS['__admin_footer'] = $isAdmin;
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow">'
        . '<title' . ($isAdmin ? '' : ' data-i18n') . '>' . e($title) . ($isAdmin ? ' — Administration' : ' — Espace client') . '</title>'
        . '<link rel="icon" type="image/svg+xml" href="../images/logo-ducdev.svg">'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap">'
        . '<link rel="stylesheet" href="espace.css?v=20261216-9"><link rel="stylesheet" href="../header.css?v=20261204-2">'
        . '<script src="../header.js?v=20261215-3" defer></script>'
        . '<script src="success-notices.js?v=20261204-1" defer></script>'
        . ($isAdmin ? '' : '<script src="../public-language.js?v=6" defer></script>')
        . '</head><body'
        . ($isAdmin ? ' class="is-admin"' : ' data-client-language' . ($user && $user['real_role'] === 'client' ? ' data-sync-language' : '')) . '>';
    if ($user && !empty($_SESSION['just_connected'])) {
        unset($_SESSION['just_connected']);
        echo '<div data-auth-notice="connected" data-auth-name="' . e($user['name']) . '"></div>';
    }
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    render_main_navigation($user, $isAdmin, $script);
    if ($isAdmin && !$user) {
        echo '<main class="wrap admin-login-wrap">' . back_link(null, true);
        return;
    }
    if ($isAdmin) {
        render_admin_navigation($user, $script);
        return;
    }
    echo '<main class="wrap"><p class="language-status" id="home-language-status" role="status" hidden></p>';
}

function render_main_navigation(?array $user, bool $isAdmin, string $script): void
{
    $on = static fn (bool $c): string => $c ? ' class="active" aria-current="page"' : '';
    echo '<header class="site-header"><div class="topbar">'
        . '<a class="logo" href="../index.html" aria-label="DUC DEV, retour à l\'accueil"' . ($isAdmin ? '' : ' data-i18n') . '>'
        . '<img class="logo-icon" src="../images/logo-ducdev.svg" alt="" width="40" height="40"><span class="logo-word"><b>duc</b><em>dev</em></span></a>'
        . '<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="navigation-principale"' . ($isAdmin ? '' : ' data-i18n') . '>'
        . '<span class="menu-toggle-label">Menu</span><span class="menu-icon" aria-hidden="true"><i></i><i></i></span></button>'
        . '<nav id="navigation-principale" class="navigation' . ($isAdmin ? '' : ' navigation-with-language' . ($user ? '' : ' navigation-guest')) . '" aria-label="Navigation principale"' . ($isAdmin ? '' : ' data-i18n') . '>'
        . '<a href="../index.html#accueil">Accueil</a><a href="../index.html#services">Services</a>'
        . '<a href="' . ($user && !$isAdmin ? 'tarifs.php' : '../index.html#tarifs') . '"' . $on($script === 'tarifs.php') . '>Tarifs</a>'
        . '<a href="../index.html#demarche">Méthode</a><a href="../index.html#projets">Projets</a><a href="../contact.html">Contact</a>';
    if ($user) {
        render_user_navigation($user, $isAdmin, $script);
    } else {
        echo '<a href="login.php"' . $on($script === 'login.php') . '>Connexion</a>';
    }
    if (!$isAdmin) {
        echo '<div class="home-language"><label class="sr-only" for="home-language">Langue / Language / Idioma</label>'
            . '<select id="home-language" aria-describedby="home-language-status" disabled>'
            . '<option value="fr">Français</option><option value="en">English</option><option value="es">Español</option>'
            . '</select></div>';
    }
    echo '</nav></div></header>';
}

function render_user_navigation(array $user, bool $isAdmin, string $script): void
{
    $on = static fn (bool $c): string => $c ? ' class="active" aria-current="page"' : '';
    echo '<a href="' . ($isAdmin ? 'admin.php' : 'dashboard.php') . '"' . $on($script === 'dashboard.php' || $script === 'admin.php') . '>'
        . ($isAdmin ? 'Administration' : 'Mon espace') . '</a>';
    echo '<form method="post" action="logout.php">' . csrf_field() . '<button type="submit">Déconnexion</button></form>';
}

function render_admin_navigation(array $user, string $script): void
{
    require_once __DIR__ . '/admin-inbox.php';
    require_once __DIR__ . '/public-contact.php';
    ensure_public_contacts_table(db());
    ensure_messages_table();
    $inbox = admin_inbox_counts(db());
    $tabNow = (string) ($_GET['tab'] ?? 'accueil');
    $isDashboard = $script === 'admin.php' && in_array($tabNow, ['accueil', ''], true);
    $on = static fn (bool $c): string => $c ? ' class="on" aria-current="page"' : '';
    try {
        $new = (int) db()->query('SELECT COUNT(*) FROM projects WHERE admin_seen = 0')->fetchColumn();
    } catch (Throwable $e) {
        error_log('Nombre de nouveaux projets indisponible : ' . $e->getMessage());
        $new = 0;
    }
    $nb = static fn (int $n): string => $n > 0 ? ' <span class="badge">' . $n . '</span>' : '';
    echo '<header class="admin-bar"><nav class="admin-nav" aria-label="Administration">'
        . '<a href="admin.php"' . $on($script === 'admin.php' && in_array($tabNow, ['accueil', ''], true)) . '>Tableau de bord</a>'
        . '<a href="admin.php?tab=tarifs"' . $on($script === 'admin.php' && $tabNow === 'tarifs') . '>Offres et tarifs</a>'
        . '<details class="admin-shortcuts"><summary>Accès rapides <span class="badge" data-inbox-total' . (($inbox['contacts']['count'] + $inbox['messages']['count']) === 0 ? ' hidden' : '') . '>' . ($inbox['contacts']['count'] + $inbox['messages']['count']) . '</span></summary><div>'
        . '<a id="admin-clients-link" href="admin.php?tab=clients" aria-label="Clients et projets : ' . $new . ' nouveauté(s)"' . $on($script === 'admin.php' && in_array($tabNow, ['clients', 'client', 'projet', 'projets'], true)) . '>Clients et projets' . $nb($new) . '</a>'
        . '<a id="admin-contacts-link" href="admin.php?tab=contacts"' . $on($script === 'admin.php' && $tabNow === 'contacts') . '>Demandes <span class="badge admin-inbox-badge" data-inbox-contacts' . ($inbox['contacts']['count'] === 0 ? ' hidden' : '') . '>' . $inbox['contacts']['count'] . '</span></a>'
        . '<a id="admin-messages-link" href="messages.php"' . $on($script === 'messages.php') . '>Messages et avis <span class="badge admin-inbox-badge" data-inbox-messages' . ($inbox['messages']['count'] === 0 ? ' hidden' : '') . '>' . $inbox['messages']['count'] . '</span></a>'
        . '</div></details>'
        . '</nav></header><main class="wrap' . ($isDashboard ? ' admin-dashboard' : '') . '">' . back_link($user, true)
        . '<div id="admin-inbox-status" class="alert admin-inbox-status" role="status" aria-live="polite" hidden data-contacts-latest="' . $inbox['contacts']['latest'] . '" data-messages-latest="' . $inbox['messages']['latest'] . '"></div>'
        . '<script src="admin-inbox.js?v=20261216-1" defer></script>';
}

function page_footer(): void
{
    if (!empty($GLOBALS['__admin_footer'])) {
        echo '</main></body></html>';
        return;
    }
    echo '</main><footer class="site-footer"><div class="footer-inner"><p>© ' . date('Y') . ' DUC DEV</p>'
        . '<nav class="footer-links" aria-label="Informations légales" data-i18n>'
        . '<a href="../mentions-legales.html">Mentions légales</a><a href="../cgv.html">Conditions générales</a>'
        . '<a href="../confidentialite.html">Confidentialité</a></nav></div></footer></body></html>';
}
