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
        ensure_client_preferences_table($pdo);
        $stmt = $pdo->prepare("SELECT u.id, u.name, COALESCE(p.language, 'fr') AS language FROM users u LEFT JOIN client_preferences p ON p.user_id = u.id WHERE u.email = ? AND u.is_active = 1 AND u.password_hash IS NOT NULL");
        $stmt->execute([substr($email, 0, 190)]);
        if ($row = $stmt->fetch()) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE users SET invite_token_hash = ?, invite_expires_at = (NOW() + INTERVAL 1 HOUR) WHERE id = ?')
                ->execute([hash('sha256', $token), $row['id']]);
            [$subject, $body] = client_mail($row['language'], 'reset', [
                '{name}' => $row['name'], '{url}' => BASE_URL . '/reset.php?token=' . $token,
            ]);
            send_mail($email, $subject, $body);
        }
        $sent = true; // Même réponse que le compte existe ou non.
    }
}

page_header('Mot de passe oublié');
?>
<div class="auth" data-i18n>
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
