<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$loginRole = $loginRole ?? null;
if (!in_array($loginRole, ['client', 'admin'], true)) {
    throw new LogicException('Le rôle de connexion doit être client ou admin.');
}

$returnToTarifs = $loginRole === 'client' && ($_GET['next'] ?? '') === 'tarifs';
$returnToAvis = $loginRole === 'client' && ($_GET['next'] ?? '') === 'avis';
$returnDestination = null;
$registerDestination = 'register.php';
if ($returnToTarifs) {
    $returnDestination = 'tarifs.php';
    $registerDestination = 'register.php?next=tarifs';
} elseif ($returnToAvis) {
    $returnDestination = 'dashboard.php?conversation=general#avis';
    $registerDestination = 'register.php?next=avis';
}
$connectedUser = current_user();
if ($connectedUser && !($loginRole === 'admin' && $connectedUser['real_role'] === 'admin' && $connectedUser['role'] !== 'admin')) {
    redirect($returnDestination ?? 'index.php');
}

$isAdminLogin = $loginRole === 'admin';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $ip = client_ip();
    $pdo = db();

    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)')->execute();
    $byEmail = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)');
    $byEmail->execute([$email]);
    $byIp = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)');
    $byIp->execute([$ip]);

    if ((int) $byEmail->fetchColumn() >= MAX_FAILED_PER_EMAIL || (int) $byIp->fetchColumn() >= MAX_FAILED_PER_IP) {
        $error = 'Trop de tentatives. Réessayez dans ' . LOCK_MINUTES . ' minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT id, password_hash, is_active, role FROM users WHERE email = ?');
        $stmt->execute([substr($email, 0, 190)]);
        $row = $stmt->fetch();
        // Hash factice pour garder un temps de réponse comparable si le compte n'existe pas.
        $hash = $row['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash) && $row && $row['is_active'] && $row['password_hash'] !== null
            && ($row['role'] === $loginRole || $row['role'] === 'admin');

        if ($valid) {
            $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $row['id'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['mode'] = $loginRole;
            $_SESSION['just_connected'] = true;
            unset($_SESSION['preview']);
            log_activity((int) $row['id'], 'connexion');
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
            }
            redirect($returnDestination ?? ($loginRole === 'client' ? '../index.html' : 'index.php'));
        }
        $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([substr($email, 0, 190), $ip]);
        if ($row && ($row['role'] === $loginRole || $row['role'] === 'admin')) {
            log_activity((int) $row['id'], 'echec');
        }
        $error = 'Identifiants incorrects.';
    }
}

page_header($isAdminLogin ? 'Connexion administrateur' : 'Connexion', null, $isAdminLogin);
?>
<div class="auth auth-login<?= $isAdminLogin ? ' auth-admin' : '' ?>"<?= $isAdminLogin ? '' : ' data-i18n' ?>>
<p class="auth-tag"><?= $isAdminLogin ? 'Espace administrateur' : 'Espace client' ?></p>
<h1><?= $isAdminLogin ? 'Connexion administrateur' : 'Connexion client' ?></h1>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post" autocomplete="on">
  <?= csrf_field() ?>
  <label>Adresse e-mail<input type="email" name="email" required autocomplete="username" maxlength="190"></label>
  <div class="password-field">
    <label for="login-password">Mot de passe</label>
    <div class="password-control">
      <input id="login-password" type="password" name="password" required autocomplete="current-password" maxlength="200">
      <button class="password-toggle" type="button" aria-label="Afficher le mot de passe" aria-controls="login-password" aria-pressed="false" title="Afficher le mot de passe" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <g class="password-toggle__open">
            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </g>
          <g class="password-toggle__closed">
            <path d="M3 9c2.4 3.2 5.4 4.8 9 4.8s6.6-1.6 9-4.8M12 14v3M6.5 12.5 5 15M17.5 12.5 19 15"></path>
          </g>
        </svg>
      </button>
    </div>
  </div>
  <button class="btn" type="submit">Se connecter</button>
</form>
<p class="small"><a href="forgot.php">Mot de passe oublié ?</a></p>
<?php if ($isAdminLogin): ?>
<p class="small">Vous êtes client ? <a href="login.php">Accéder à l’espace client</a></p>
<?php else: ?>
<p class="small">Pas encore de compte ? <a href="<?= $registerDestination ?>">Créer un compte</a></p>
<p class="small"><a href="admin-login.php">Accès administrateur</a></p>
<?php endif; ?>
</div>
<script src="password-toggle.js?v=20261215-2" defer></script>
<?php page_footer();
