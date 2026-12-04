<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

// Permet au compte administrateur de basculer entre le mode administrateur et le mode client (aperçu).
$user = current_user();
if (!$user || $user['real_role'] !== 'admin') {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $_SESSION['mode'] = ($_POST['mode'] ?? '') === 'client' ? 'client' : 'admin';
    redirect('index.php');
}

$toClient = $user['role'] === 'admin';
page_header('Changer de mode', $user);
?>
<div class="auth">
<p class="auth-tag"><?= $toClient ? 'Mode administrateur' : 'Mode client' ?></p>
<h1><?= $toClient ? 'Passer en mode client ?' : 'Passer en mode administrateur ?' ?></h1>
<p class="small"><?= $toClient ? 'Vous verrez l’espace tel que vos clients le voient, pour le tester.' : 'Vous retrouverez la gestion des clients, des projets, des messages et des offres.' ?></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="mode" value="<?= $toClient ? 'client' : 'admin' ?>">
<button class="btn" type="submit"><?= $toClient ? 'Ouvrir l’espace client' : 'Retourner à l’administration' ?></button></form>
</div>
<?php page_footer();
