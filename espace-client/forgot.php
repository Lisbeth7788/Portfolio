<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

const MAX_RESETS_PER_IP = 5;

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $ip = client_ip();
    $pdo = db();

    $recent = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = '@reset' AND ip = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)");
    $recent->execute([$ip]);
    if ((int) $recent->fetchColumn() >= MAX_RESETS_PER_IP) {
        $error = 'Trop de demandes. Réessayez plus tard.';
    } else {
        $pdo->prepare("INSERT INTO login_attempts (email, ip) VALUES ('@reset', ?)")->execute([$ip]);
        $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ? AND is_active = 1 AND password_hash IS NOT NULL');
        $stmt->execute([substr($email, 0, 190)]);
        if ($row = $stmt->fetch()) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE users SET invite_token_hash = ?, invite_expires_at = (NOW() + INTERVAL 1 HOUR) WHERE id = ?')
                ->execute([hash('sha256', $token), $row['id']]);
            send_mail($email, 'Réinitialisation de votre mot de passe',
                "Bonjour " . $row['name'] . ",\n\nPour choisir un nouveau mot de passe (lien valable 1 heure) :\n"
                . BASE_URL . '/reset.php?token=' . $token
                . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.\n\nDUC DEV");
        }
        $sent = true; // Même réponse que le compte existe ou non.
    }
}

page_header('Mot de passe oublié');
?>
<div class="auth">
<p class="auth-tag">Espace client</p>
<h1>Mot de passe oublié</h1>
<?php if ($sent): ?>
<p class="lead">Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé si le service de messagerie est disponible. Vérifiez vos courriers indésirables ; si rien n’arrive, contactez DUC DEV.</p>
<?php else: ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post">
  <?= csrf_field() ?>
  <label>Adresse e-mail<input type="email" name="email" required maxlength="190" autocomplete="username"></label>
  <button class="btn" type="submit">Recevoir le lien</button>
</form>
<?php endif; ?>
<p class="small"><a href="login.php">Retour à la connexion</a></p>
</div>
<?php page_footer();
