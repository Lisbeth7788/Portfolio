<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();
$pdo = db();
ensure_crm_columns();

$error = '';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['role'] === 'client') {
    require_post();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000);
    $open = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ? AND status = 'demande'");
    $open->execute([$user['id']]);
    if ($title === '' || mb_strlen($title) > 150) {
        $error = 'Indiquez un titre (150 caractères maximum).';
    } elseif ((int) $open->fetchColumn() >= 5) {
        $error = 'Vous avez déjà plusieurs demandes en attente de traitement.';
    } elseif ((int) $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'demande'")->fetchColumn() >= MAX_PENDING_REQUESTS) {
        $error = 'Les demandes sont momentanément suspendues. Merci de réessayer plus tard.';
    } else {
        $pdo->prepare("INSERT INTO projects (user_id, title, description, status) VALUES (?, ?, ?, 'demande')")
            ->execute([$user['id'], $title, $description]);
        notify_admin('Nouvelle demande de projet', $user['name'] . ' (' . $user['email'] . ") :\n" . $title . "\n\n" . mb_substr($description, 0, 500));
        $sent = true;
    }
}

$offers = $pdo->query('SELECT title, description, price_label FROM offers ORDER BY sort_order, id')->fetchAll();
$mine = $pdo->prepare('SELECT title, status, price, delay_label, created_at FROM projects WHERE user_id = ? ORDER BY created_at DESC');
$mine->execute([$user['id']]);
$mine = $mine->fetchAll();

page_header('Mon espace', $user);
?>
<h1>Mon espace</h1>

<h2>Mes projets</h2>
<?php if (!$mine): ?><p class="small">Aucun projet pour le moment.</p><?php else: ?>
<div class="card"><table class="projects">
  <tr><th>Projet</th><th>Statut</th><th>Prix</th><th>Délai</th></tr>
  <?php foreach ($mine as $p): ?>
  <tr><td><?= e($p['title']) ?></td><td><span class="pill st-<?= e($p['status']) ?>"><?= e(PROJECT_STATUSES[$p['status']] ?? $p['status']) ?></span></td><td><?= e(money($p['price'])) ?></td><td><?= e($p['delay_label'] ?: '—') ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>

<?php if ($user['role'] === 'client'): ?>
<h2>Nouvelle demande de devis</h2>
<?php if ($sent): ?><div class="alert ok" role="status">Votre demande a bien été envoyée. Vous recevrez une réponse dans votre espace.</div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="card stack" method="post">
  <?= csrf_field() ?>
  <label>Intitulé du projet<input name="title" required maxlength="150" placeholder="ex. Site vitrine pour mon activité"></label>
  <label>Description de votre besoin<textarea name="description" rows="5" maxlength="3000"></textarea></label>
  <button class="btn" type="submit">Envoyer la demande</button>
</form>
<?php endif; ?>

<h2>Tarifs indicatifs</h2>
<?php foreach ($offers as $offer): ?>
  <article class="card">
    <h3><?= e($offer['title']) ?></h3>
    <?php if ($offer['description'] !== ''): ?><p><?= e($offer['description']) ?></p><?php endif; ?>
    <p class="price"><?= e($offer['price_label']) ?></p>
  </article>
<?php endforeach; ?>
<?php if (!$offers): ?><p class="small">Les tarifs seront bientôt disponibles.</p><?php endif; ?>
<?php page_footer();
