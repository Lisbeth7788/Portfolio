<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$user = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = db()->prepare('SELECT id, name, role FROM users WHERE invite_token_hash = ? AND invite_expires_at > NOW() AND password_hash IS NOT NULL AND is_active = 1');
    $stmt->execute([hash('sha256', $token)]);
    $user = $stmt->fetch() ?: null;
}

$error = '';
if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $password = (string) ($_POST['password'] ?? '');
    if ($password !== (string) ($_POST['confirm'] ?? '')) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif ($err = password_error($password)) {
        $error = $err;
    } else {
        db()->prepare('UPDATE users SET password_hash = ?, invite_token_hash = NULL, invite_expires_at = NULL WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        redirect($user['role'] === 'admin' ? 'admin-login.php' : 'login.php');
    }
}

page_header('Nouveau mot de passe');
?>
<div class="auth" data-i18n>
<?php if (!$user): ?>
<h1>Lien invalide ou expiré</h1>
<p class="lead">Ce lien n’est plus valable. Vous pouvez en demander un nouveau.</p>
<p class="small"><a href="forgot.php">Mot de passe oublié</a></p>
<?php else: ?>
<h1>Nouveau mot de passe</h1>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post">
  <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
  <label>Nouveau mot de passe (12 caractères minimum)<input type="password" name="password" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <label>Confirmer<input type="password" name="confirm" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <button class="btn" type="submit">Enregistrer</button>
</form>
<?php endif; ?>
</div>
<?php page_footer();
