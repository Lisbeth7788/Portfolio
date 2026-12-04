<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin.php');
}
$pdo = db();
ensure_crm_columns();
ensure_offers_schema();

$isClient = $user['role'] === 'client';
$error = '';
$notice = '';
$editId = (int) ($_GET['projet'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isClient) {
    require_post();
    $action = (string) ($_POST['action'] ?? 'devis');
    $pending = (int) $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'demande'")->fetchColumn();

    if ($action === 'devis') {
        $title = trim((string) ($_POST['title'] ?? ''));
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
        } elseif ($pending >= MAX_PENDING_REQUESTS) {
            $error = 'Les demandes sont momentanément suspendues. Merci de réessayer plus tard.';
        } else {
            $title = $title !== '' ? mb_substr($title, 0, 150) : SERVICES[$service];
            $pdo->prepare("INSERT INTO projects (user_id, title, description, service, options, budget, wanted_delay, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'demande')")
                ->execute([$user['id'], $title, $description, $service, $options, $budget, $wantedDelay]);
            log_activity((int) $user['id'], 'demande', $title);
            notify_admin('Nouvelle demande de projet', $user['name'] . ' (' . $user['email'] . ") :\n" . SERVICES[$service] . ' — ' . $title
                . "\nOptions : " . option_labels($options) . "\nBudget : " . BUDGETS[$budget] . "\nDélai souhaité : " . WANTED_DELAYS[$wantedDelay]
                . "\n\n" . mb_substr($description, 0, 500));
            $notice = 'Votre demande a bien été envoyée. Vous recevrez une réponse dans votre espace.';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $q = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ? AND status IN ('brouillon', 'demande', 'apayer')");
        $q->execute([$id, $user['id']]);
        $project = $q->fetch();
        if (!$project) {
            $error = 'Projet introuvable ou déjà en cours de traitement.';
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM projects WHERE id = ? AND user_id = ?')->execute([$id, $user['id']]);
            $notice = 'Projet supprimé.';
            $editId = 0;
        } elseif ($action === 'reopen' && $project['status'] === 'apayer') {
            $pdo->prepare("UPDATE projects SET status = 'brouillon' WHERE id = ? AND user_id = ?")->execute([$id, $user['id']]);
            $editId = $id;
        } elseif ($action === 'accept' && in_array($project['status'], ['brouillon', 'demande'], true)) {
            $est = quote($project['offer_id'] ? (int) $project['offer_id'] : null, (string) $project['options']);
            if (!$est['complete']) {
                $error = 'Ce projet nécessite un devis : envoyez-le et vous recevrez un prix dans votre espace.';
                $editId = $id;
            } else {
                $pdo->prepare("UPDATE projects SET status = 'apayer', price = ?, admin_seen = 0 WHERE id = ? AND user_id = ?")->execute([$est['total'], $id, $user['id']]);
                log_activity((int) $user['id'], 'demande', (string) $project['title']);
                notify_admin('Estimation acceptée par un client', $user['name'] . ' (' . $user['email'] . ') a accepté : ' . $project['title'] . ' — ' . money((string) $est['total']));
                $editId = $id;
            }
        } elseif ($action === 'save' || $action === 'submit') {
            $budget = (string) ($_POST['budget'] ?? '');
            $wantedDelay = (string) ($_POST['wanted_delay'] ?? '');
            $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000);
            $options = posted_options();
            $editId = $id;
            if (!isset(BUDGETS[$budget]) || !isset(WANTED_DELAYS[$wantedDelay])) {
                $error = 'Vérifiez le budget et le délai.';
            } elseif ($action === 'submit' && $project['status'] === 'brouillon' && $pending >= MAX_PENDING_REQUESTS) {
                $error = 'Les demandes sont momentanément suspendues. Merci de réessayer plus tard.';
            } else {
                $send = $action === 'submit' && $project['status'] === 'brouillon';
                $pdo->prepare('UPDATE projects SET options = ?, budget = ?, wanted_delay = ?, description = ?, status = ?, admin_seen = ? WHERE id = ? AND user_id = ?')
                    ->execute([$options, $budget, $wantedDelay, $description, $send ? 'demande' : $project['status'], $send ? 0 : (int) $project['admin_seen'], $id, $user['id']]);
                if ($send) {
                    log_activity((int) $user['id'], 'demande', (string) $project['title']);
                    notify_admin('Nouvelle commande', $user['name'] . ' (' . $user['email'] . ") :\n" . $project['title']
                        . "\nOptions : " . option_labels($options) . "\nBudget : " . BUDGETS[$budget] . "\nDélai souhaité : " . WANTED_DELAYS[$wantedDelay]
                        . "\n\n" . mb_substr($description, 0, 500));
                    $notice = 'Votre commande a bien été envoyée. Vous recevrez une réponse dans votre espace.';
                    $editId = 0;
                } else {
                    $notice = 'Modifications enregistrées.';
                }
            }
        }
    }
}

$edit = null;
if (($_GET['paiement'] ?? '') === 'retour' && $editId > 0 && $isClient) {
    $q = $pdo->prepare("SELECT id, title, stripe_session, price FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer'");
    $q->execute([$editId, $user['id']]);
    if (($pp = $q->fetch()) && $pp['stripe_session']) {
        $session = stripe_request('GET', 'checkout/sessions/' . rawurlencode((string) $pp['stripe_session']));
        if ($session && ($session['payment_status'] ?? '') === 'paid') {
            $pdo->prepare("UPDATE projects SET status = 'paye', admin_seen = 0 WHERE id = ? AND user_id = ?")->execute([$editId, $user['id']]);
            log_activity((int) $user['id'], 'demande', (string) $pp['title']);
            notify_admin('Paiement reçu', $user['name'] . ' (' . $user['email'] . ') a payé : ' . $pp['title'] . ' — ' . money((string) $pp['price']));
            $notice = 'Paiement reçu, merci ! Nous revenons vers vous très vite dans votre espace.';
            $editId = 0;
        } else {
            $error = 'Le paiement n’a pas été confirmé. Vous pouvez réessayer.';
        }
    }
}
if (($_GET['paiement'] ?? '') === 'indisponible') {
    $error = 'Le paiement en ligne n’est pas encore activé. Nous vous contactons par message pour finaliser.';
}
if ($editId > 0 && $isClient) {
    $q = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ? AND status IN ('brouillon', 'demande', 'apayer')");
    $q->execute([$editId, $user['id']]);
    $edit = $q->fetch() ?: null;
}

$mine = $pdo->prepare('SELECT id, title, status, price, delay_label, created_at FROM projects WHERE user_id = ? ORDER BY created_at DESC');
$mine->execute([$user['id']]);
$mine = $mine->fetchAll();

page_header('Mon espace', $user);
?>
<h1>Mon espace</h1>
<?php if ($notice): ?><div class="alert ok" role="status"><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($edit): $chosen = array_filter(explode(',', (string) $edit['options'])); $isDraft = $edit['status'] === 'brouillon'; $toPay = $edit['status'] === 'apayer';
    $est = quote($edit['offer_id'] ? (int) $edit['offer_id'] : null, (string) $edit['options']); ?>
<section class="panel" aria-labelledby="h-edit">
  <h2 id="h-edit"><?= $toPay ? 'Paiement' : ($isDraft ? 'Finaliser ma commande' : 'Modifier ma demande') ?> : <?= e($edit['title']) ?></h2>
  <?php if ($est['lines']): ?>
  <table class="quote" aria-label="Estimation">
    <?php foreach ($est['lines'] as [$label, $amount]): ?><tr><td><?= e($label) ?></td><td><?= $amount === null ? 'sur devis' : e(money((string) $amount)) ?></td></tr><?php endforeach; ?>
    <?php if ($est['complete']): ?><tr class="total"><td>Total estimé</td><td><?= e(money((string) $est['total'])) ?></td></tr><?php endif; ?>
  </table>
  <?php endif; ?>
  <?php if ($toPay): ?>
  <p class="small">Vous avez accepté cette estimation. Le paiement par carte est sécurisé.</p>
  <div class="row">
    <a class="btn" href="pay.php?projet=<?= (int) $edit['id'] ?>">Payer <?= e(money((string) $edit['price'])) ?></a>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><button class="btn ghost-dark" type="submit" name="action" value="reopen">Modifier ma commande</button></form>
  </div>
  <?php else: ?>
  <?php if ($est['complete']): ?>
  <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <button class="btn" type="submit" name="action" value="accept">Je suis d’accord, passer au paiement</button>
  </form>
  <p class="small">Estimation à titre indicatif, calculée avec vos options actuelles. Modifiez-les ci-dessous puis enregistrez pour la mettre à jour.</p>
  <?php else: ?>
  <p class="small">Certains éléments sont sur devis : envoyez votre commande, vous recevrez un prix dans votre espace.</p>
  <?php endif; ?>
  <form class="stack" method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <fieldset>
      <legend>Options souhaitées</legend>
      <div class="palette">
      <?php foreach (PROJECT_OPTIONS as $key => $label): ?>
        <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>"<?= in_array($key, $chosen, true) ? ' checked' : '' ?>> <?= e($label) ?></label>
      <?php endforeach; ?>
      </div>
    </fieldset>
    <label>Budget envisagé
      <select name="budget"><?php foreach (BUDGETS as $key => $label): ?><option value="<?= e($key) ?>"<?= $edit['budget'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
    </label>
    <label>Délai souhaité
      <select name="wanted_delay"><?php foreach (WANTED_DELAYS as $key => $label): ?><option value="<?= e($key) ?>"<?= $edit['wanted_delay'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
    </label>
    <label>Précisions<textarea name="description" rows="5" maxlength="3000"><?= e((string) $edit['description']) ?></textarea></label>
    <div class="row">
      <?php if ($isDraft): ?>
      <button class="btn" type="submit" name="action" value="submit">Envoyer ma commande</button>
      <button class="btn ghost-dark" type="submit" name="action" value="save">Enregistrer</button>
      <?php else: ?>
      <button class="btn" type="submit" name="action" value="save">Mettre à jour</button>
      <?php endif; ?>
    </div>
  </form>
  <?php endif; ?>
  <details class="confirm" id="supprimer"><summary>Supprimer ce projet</summary>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><button class="btn danger" type="submit" name="action" value="delete">Confirmer la suppression</button></form>
  </details>
</section>
<?php endif; ?>

<h2>Mes projets</h2>
<?php if (!$mine): ?><p class="empty-box">Aucun projet pour le moment. <?php if ($isClient): ?><a href="tarifs.php">Composer ma commande</a><?php endif; ?></p><?php else: ?>
<div class="card"><table class="projects">
  <tr><th>Projet</th><th>Statut</th><th>Prix</th><th>Délai</th><th></th></tr>
  <?php foreach ($mine as $p): ?>
  <tr><td><?= e($p['title']) ?></td><td><span class="pill st-<?= e($p['status']) ?>"><?= e(PROJECT_STATUSES[$p['status']] ?? $p['status']) ?></span></td><td><?= e(money($p['price'])) ?></td><td><?= e($p['delay_label'] ?: '—') ?></td>
  <td><?php if ($isClient && in_array($p['status'], ['brouillon', 'demande', 'apayer'], true)): ?><a href="dashboard.php?projet=<?= (int) $p['id'] ?>">Modifier</a> · <a href="dashboard.php?projet=<?= (int) $p['id'] ?>#supprimer">Supprimer</a><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php if ($isClient): ?>
<p><a class="btn" href="tarifs.php">Voir les tarifs et composer une commande</a></p>

<h2 id="devis">Demande de devis personnalisée</h2>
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
<?php page_footer();
