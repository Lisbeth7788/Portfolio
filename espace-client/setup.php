<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

// Création du premier administrateur, utilisable une seule fois. Supprimez ce fichier ensuite.
$pdo = db();
if ((int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0) {
    http_response_code(404);
    exit('Introuvable.');
}
$setupKey = (string) ($config['setup_key'] ?? '');
if (strlen($setupKey) < 30) {
    http_response_code(500);
    exit('Définissez setup_key (30 caractères minimum) dans inc/config.php.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    if (!hash_equals($setupKey, (string) ($_POST['setup_key'] ?? ''))) {
        $error = 'Clé de configuration incorrecte.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nom ou e-mail invalide.';
    } elseif ($err = password_error($password)) {
        $error = $err;
    } else {
        $pdo->prepare("INSERT INTO users (email, name, password_hash, role) VALUES (?, ?, ?, 'admin')")
            ->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
        redirect('login.php');
    }
}

page_header('Configuration');
?>
<h1>Créer l’administratrice</h1>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="stack" method="post" autocomplete="off">
  <?= csrf_field() ?>
  <label>Clé de configuration<input type="password" name="setup_key" required></label>
  <label>Nom<input name="name" required maxlength="120"></label>
  <label>E-mail<input type="email" name="email" required maxlength="190"></label>
  <label>Mot de passe (12 caractères minimum)<input type="password" name="password" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <button class="btn" type="submit">Créer le compte</button>
</form>
<?php page_footer();
