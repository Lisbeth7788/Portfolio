<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$returnToTarifs = ($_GET['next'] ?? '') === 'tarifs';
$returnToAvis = ($_GET['next'] ?? '') === 'avis';
$returnDestination = $returnToTarifs ? 'tarifs.php' : ($returnToAvis ? 'messages.php#avis' : null);
if (current_user()) {
    redirect($returnDestination ?? 'index.php');
}

const MAX_REGISTRATIONS_PER_IP = 5;

$error = '';
$name = '';
$email = '';
$language = 'fr';
$marketing = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $language = is_string($_POST['language'] ?? null) ? $_POST['language'] : '';
    $marketing = ($_POST['marketing'] ?? '') === 'yes';
    $ip = client_ip();
    $pdo = db();

    $recent = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = '@inscription' AND ip = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)");
    $recent->execute([$ip]);

    if ((int) $recent->fetchColumn() >= MAX_REGISTRATIONS_PER_IP) {
        $error = 'Trop de créations de compte depuis cette connexion. Réessayez plus tard.';
    } elseif (!verify_turnstile($config, $_POST['cf-turnstile-response'] ?? null, 'registration')) {
        $error = 'La vérification de sécurité a échoué. Réessayez.';
    } elseif ($name === '' || mb_strlen($name) > 120) {
        $error = 'Indiquez votre nom (120 caractères maximum).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Adresse e-mail invalide.';
    } elseif (!in_array($language, ['fr', 'en', 'es'], true) || (isset($_POST['marketing']) && !$marketing)) {
        $error = 'Vérifiez vos préférences.';
    } elseif ($password !== (string) ($_POST['confirm'] ?? '')) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif ($err = password_error($password)) {
        $error = $err;
    } else {
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $error = 'Impossible de créer un compte avec ces informations. Si vous en avez déjà un, connectez-vous.';
        } else {
            ensure_client_preferences_table($pdo);
            ensure_first_order_promotions_table($pdo);
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (email, name, password_hash, role) VALUES (?, ?, ?, 'client')")
                ->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO client_preferences (user_id, language, marketing_consent_at) VALUES (?, ?, IF(? = 1, NOW(), NULL))')
                ->execute([$id, $language, (int) $marketing]);
            $pdo->prepare('INSERT INTO first_order_promotions (user_id) VALUES (?)')->execute([$id]);
            $pdo->prepare("INSERT INTO login_attempts (email, ip) VALUES ('@inscription', ?)")->execute([$ip]);
            $pdo->commit();
            notify_admin('Nouveau compte client', "Nouveau compte créé : $name ($email).");
            log_activity($id, 'inscription');
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['just_connected'] = true;
            redirect($returnDestination ?? 'index.php');
        }
    }
}

page_header('Créer un compte');
?>
<div class="auth" data-i18n>
<h1>Créer un compte</h1>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<script src="turnstile.js" defer></script>
<form class="stack" method="post" autocomplete="on" data-turnstile-action="registration">
  <?= csrf_field() ?>
  <label>Nom<input type="text" name="name" required maxlength="120" autocomplete="name" value="<?= e($name) ?>"></label>
  <label>Adresse e-mail<input type="email" name="email" required maxlength="190" autocomplete="username" value="<?= e($email) ?>"></label>
  <label>Langue des e-mails <select name="language" required<?= $_SERVER['REQUEST_METHOD'] === 'GET' ? ' data-language-default' : '' ?>>
    <?php foreach (['fr' => 'Français', 'en' => 'English', 'es' => 'Español'] as $code => $label): ?>
    <option value="<?= e($code) ?>"<?= $language === $code ? ' selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select></label>
  <label><input type="checkbox" name="marketing" value="yes"<?= $marketing ? ' checked' : '' ?>> Je souhaite recevoir des communications commerciales par e-mail. Je peux retirer mon consentement dans mon espace client.</label>
  <label>Mot de passe (12 caractères minimum)<input type="password" name="password" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <label>Confirmer le mot de passe<input type="password" name="confirm" required minlength="12" maxlength="200" autocomplete="new-password"></label>
  <div data-turnstile-widget></div><p role="status" data-turnstile-status></p>
  <button class="btn" type="submit">Créer mon compte</button>
  <p class="small">En créant un compte, vous acceptez les <a href="../cgv.html">conditions générales</a> et la <a href="../confidentialite.html">politique de confidentialité</a>.</p>
</form>
<p class="small">Déjà un compte ? <a href="<?= $returnToTarifs ? 'login.php?next=tarifs' : ($returnToAvis ? 'login.php?next=avis' : 'login.php') ?>">Se connecter</a></p>
</div>
<?php page_footer();
