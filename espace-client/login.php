<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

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
        $stmt = $pdo->prepare('SELECT id, password_hash, is_active FROM users WHERE email = ?');
        $stmt->execute([substr($email, 0, 190)]);
        $row = $stmt->fetch();
        // Hash factice pour garder un temps de réponse comparable si le compte n'existe pas.
        $hash = $row['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash) && $row && $row['is_active'] && $row['password_hash'] !== null;

        if ($valid) {
            $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $row['id'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
            }
            $next = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            redirect($next === 'messages.php' ? 'messages.php' : 'index.php');
        }
        $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([substr($email, 0, 190), $ip]);
        $error = 'Identifiants incorrects.';
    }
}

page_header('Connexion');
?>
<div class="auth">
<h1>Connexion</h1>
<p class="lead">Espace réservé aux clients invités et à l’administratrice.</p>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post" autocomplete="on">
  <?= csrf_field() ?>
  <label>Adresse e-mail<input type="email" name="email" required autocomplete="username" maxlength="190"></label>
  <label>Mot de passe<input type="password" name="password" required autocomplete="current-password" maxlength="200"></label>
  <button class="btn" type="submit">Se connecter</button>
</form>
<p class="small">Pas encore de compte ? L’accès se fait sur invitation : <a href="../contact.html#formulaire-contact">demandez-le ici</a>.</p>
</div>
<?php page_footer();
