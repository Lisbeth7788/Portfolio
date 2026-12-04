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
    if (($_POST['action'] ?? '') === 'interest') {
        $stmt = $pdo->prepare('SELECT title FROM offers WHERE id = ?');
        $stmt->execute([(int) ($_POST['offer_id'] ?? 0)]);
        $offerTitle = $stmt->fetchColumn();
        $dup = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ? AND title = ? AND status = 'demande'");
        $dup->execute([$user['id'], (string) $offerTitle]);
        if ($offerTitle === false) {
            $error = 'Offre introuvable.';
        } elseif ((int) $dup->fetchColumn() > 0) {
            $error = 'Vous avez déjà demandé cette offre. Elle est en cours de traitement.';
        } elseif ((int) $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'demande'")->fetchColumn() >= MAX_PENDING_REQUESTS) {
            $error = 'Les demandes sont momentanément suspendues. Merci de réessayer plus tard.';
        } else {
            $pdo->prepare("INSERT INTO projects (user_id, title, status) VALUES (?, ?, 'demande')")->execute([$user['id'], $offerTitle]);
            log_activity((int) $user['id'], 'demande', (string) $offerTitle);
            notify_admin('Un client est intéressé par une offre', $user['name'] . ' (' . $user['email'] . ') est intéressé(e) par : ' . $offerTitle);
            $sent = true;
        }
    } else {
    $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000);
    $service = (string) ($_POST['service'] ?? '');
    $budget = (string) ($_POST['budget'] ?? '');
    $wantedDelay = (string) ($_POST['wanted_delay'] ?? '');
    $options = posted_options();
    $open = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ? AND status = 'demande'");
    $open->execute([$user['id']]);
    if (!isset(SERVICES[$service]) || !isset(BUDGETS[$budget]) || !isset(WANTED_DELAYS[$wantedDelay])) {
        $error = 'Choisissez le type de projet.';
    } elseif ((int) $open->fetchColumn() >= 5) {
        $error = 'Vous avez déjà plusieurs demandes en attente de traitement.';
    } elseif ((int) $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'demande'")->fetchColumn() >= MAX_PENDING_REQUESTS) {
        $error = 'Les demandes sont momentanément suspendues. Merci de réessayer plus tard.';
    } else {
        $title = $title !== '' ? mb_substr($title, 0, 150) : SERVICES[$service];
        $pdo->prepare("INSERT INTO projects (user_id, title, description, service, options, budget, wanted_delay, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'demande')")
            ->execute([$user['id'], $title, $description, $service, $options, $budget, $wantedDelay]);
        log_activity((int) $user['id'], 'demande', $title);
        notify_admin('Nouvelle demande de projet', $user['name'] . ' (' . $user['email'] . ") :\n" . SERVICES[$service] . ' — ' . $title
            . "\nOptions : " . option_labels($options) . "\nBudget : " . BUDGETS[$budget] . "\nDélai souhaité : " . WANTED_DELAYS[$wantedDelay]
            . "\n\n" . mb_substr($description, 0, 500));
        $sent = true;
    }
    }
}

$offers = $pdo->query('SELECT id, title, description, price_label FROM offers ORDER BY sort_order, id')->fetchAll();
$mine = $pdo->prepare('SELECT title, status, price, delay_label, created_at FROM projects WHERE user_id = ? ORDER BY created_at DESC');
$mine->execute([$user['id']]);
$mine = $mine->fetchAll();

page_header('Mon espace', $user);
?>
<h1>Mon espace</h1>
<?php if ($sent): ?><div class="alert ok" role="status">Votre demande a bien été envoyée. Vous recevrez une réponse dans votre espace.</div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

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
<form class="card stack" method="post">
  <?= csrf_field() ?>
  <label>Type de projet
    <select name="service" required>
      <option value="">Choisir…</option>
      <?php foreach (SERVICES as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <fieldset>
    <legend>Options souhaitées</legend>
    <?php foreach (PROJECT_OPTIONS as $key => $label): ?>
    <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>"> <?= e($label) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <label>Budget envisagé
    <select name="budget"><?php foreach (BUDGETS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
  </label>
  <label>Délai souhaité
    <select name="wanted_delay"><?php foreach (WANTED_DELAYS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
  </label>
  <label>Nom du projet (facultatif)<input name="title" maxlength="150" placeholder="ex. Site de mon restaurant"></label>
  <label>Précisions<textarea name="description" rows="5" maxlength="3000"></textarea></label>
  <button class="btn" type="submit">Envoyer la demande</button>
</form>
<?php endif; ?>

<h2>Tarifs indicatifs</h2>
<?php foreach ($offers as $offer): ?>
  <article class="card">
    <h3><?= e($offer['title']) ?></h3>
    <?php if ($offer['description'] !== ''): ?><p><?= e($offer['description']) ?></p><?php endif; ?>
    <p class="price"><?= e($offer['price_label']) ?></p>
    <?php if ($user['role'] === 'client'): ?>
    <form method="post" class="row quick"><?= csrf_field() ?><input type="hidden" name="action" value="interest"><input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>"><button class="btn" type="submit">Cette offre m’intéresse</button></form>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php if (!$offers): ?><p class="small">Les tarifs seront bientôt disponibles.</p><?php endif; ?>
<?php page_footer();
