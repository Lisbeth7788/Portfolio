<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$user = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = db()->prepare('SELECT id, name, email FROM users WHERE invite_token_hash = ? AND invite_expires_at > NOW() AND password_hash IS NULL AND is_active = 1');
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
        redirect('login.php');
    }
}

page_header('Activer mon compte');
echo '<div data-i18n>';
if (!$user): ?>
<h1>Lien invalide ou expiré</h1>
<p class="lead">Demandez une nouvelle invitation via le <a href="../contact.html#formulaire-contact">formulaire de contact</a>.</p>
<?php else: ?>
<h1>Bienvenue <span data-no-i18n><?= e($user['name']) ?></span></h1>
<p class="lead">Choisissez un mot de passe (12 caractères minimum) pour activer votre compte.</p>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post">
  <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
  <label>Mot de passe<input type="password" name="password" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <label>Confirmer<input type="password" name="confirm" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <button class="btn" type="submit">Activer mon compte</button>
</form>
<?php endif;
echo '</div>';
page_footer();
