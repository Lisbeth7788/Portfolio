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
ensure_first_order_promotions_table($pdo);

$isClient = $user['role'] === 'client';
$error = '';
$notice = '';
$editId = (int) ($_GET['projet'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isClient) {
    require_post();
    $action = (string) ($_POST['action'] ?? 'devis');

    if ($action === 'preferences') {
        $language = $_POST['language'] ?? '';
        $marketing = $_POST['marketing'] ?? null;
        if (!is_string($language) || !in_array($language, ['fr', 'en', 'es'], true)
            || ($marketing !== null && $marketing !== 'yes')) {
            $error = 'Vérifiez vos préférences.';
        } else {
            ensure_client_preferences_table($pdo);
            $pdo->prepare('INSERT INTO client_preferences (user_id, language, marketing_consent_at) VALUES (?, ?, IF(? = 1, NOW(), NULL))
                ON DUPLICATE KEY UPDATE language = VALUES(language), marketing_consent_at = IF(? = 1, COALESCE(marketing_consent_at, NOW()), NULL)')
                ->execute([$user['id'], $language, (int) ($marketing === 'yes'), (int) ($marketing === 'yes')]);
            $notice = 'Préférences enregistrées.';
        }
    } elseif ($action === 'devis' || $action === 'submit') {
        $error = 'Pour toute demande concernant votre projet, utilisez le formulaire de contact.';
        $editId = (int) ($_POST['id'] ?? 0);
    } elseif ($action === 'details') {
        $id = (int) ($_POST['id'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        $editId = $id;
        if (mb_strlen($description) > 3000) {
            $error = 'Les précisions sont limitées à 3000 caractères.';
        } else {
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT id FROM projects WHERE id = ? AND user_id = ? FOR UPDATE');
            $q->execute([$id, $user['id']]);
            if (!$q->fetch()) {
                $pdo->rollBack();
                $error = 'Projet introuvable.';
            } else {
                $pdo->prepare('UPDATE projects SET description = ?, admin_seen = 0 WHERE id = ? AND user_id = ?')->execute([$description, $id, $user['id']]);
                $pdo->commit();
                $notice = 'Vos précisions ont bien été enregistrées.';
            }
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $q = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ? AND status IN ('brouillon', 'demande', 'apayer')");
        $q->execute([$id, $user['id']]);
        $project = $q->fetch();
        if (!$project) {
            $error = 'Projet introuvable ou déjà en cours de traitement.';
        } elseif ($action === 'delete') {
            ensure_messages_table();
            $pdo->beginTransaction();
            $lock = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ? AND status IN ('brouillon', 'demande', 'apayer') FOR UPDATE");
            $lock->execute([$id, $user['id']]);
            $current = $lock->fetch();
            if (!$current) {
                $pdo->rollBack();
                $error = 'Projet introuvable ou déjà en cours de traitement.';
            } else {
                $error = active_checkout_change_error($current, ['status' => 'deleted']);
                if ($error !== '') {
                    $pdo->rollBack();
                } else {
                    release_unconfirmed_promotion($pdo, $id);
                    $pdo->prepare('UPDATE messages SET project_id = NULL WHERE project_id = ? AND user_id = ?')->execute([$id, $user['id']]);
                    $pdo->prepare('DELETE FROM projects WHERE id = ? AND user_id = ?')->execute([$id, $user['id']]);
                    $pdo->commit();
                    $notice = 'Projet supprimé. Les messages restent dans la conversation générale.';
                }
            }
            $editId = 0;
        } elseif ($action === 'reopen' && $project['status'] === 'apayer') {
            $pdo->beginTransaction();
            $lock = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer' FOR UPDATE");
            $lock->execute([$id, $user['id']]);
            $current = $lock->fetch();
            $error = $current ? active_checkout_change_error($current, ['status' => 'brouillon']) : 'Projet introuvable ou déjà modifié.';
            if ($error !== '') {
                $pdo->rollBack();
            } else {
                $pdo->prepare("UPDATE projects SET status = 'brouillon', stripe_session = NULL WHERE id = ? AND user_id = ?")->execute([$id, $user['id']]);
                $pdo->commit();
            }
            $editId = $id;
        } elseif ($action === 'accept' && in_array($project['status'], ['brouillon', 'demande'], true)) {
            $error = 'Une estimation ne remplace pas un devis. Envoyez votre demande pour recevoir un devis séparément.';
            $editId = $id;
        } elseif ($action === 'save') {
            $budget = (string) ($_POST['budget'] ?? $project['budget']);
            $wantedDelay = (string) ($_POST['wanted_delay'] ?? $project['wanted_delay']);
            $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000);
            $options = (string) $project['options'];
            $editId = $id;
            if (!isset(BUDGETS[$budget]) || !isset(WANTED_DELAYS[$wantedDelay])) {
                $error = 'Vérifiez le budget et le délai.';
            } else {
                $pdo->prepare('UPDATE projects SET options = ?, budget = ?, wanted_delay = ?, description = ?, status = ?, admin_seen = ? WHERE id = ? AND user_id = ?')
                    ->execute([$options, $budget, $wantedDelay, $description, $project['status'], (int) $project['admin_seen'], $id, $user['id']]);
                $notice = 'Modifications enregistrées.';
            }
        }
    }
}

$edit = null;
$editPromotion = null;
if (ONLINE_PAYMENTS_ENABLED && ($_GET['paiement'] ?? '') === 'retour' && $editId > 0 && $isClient) {
    $q = $pdo->prepare("SELECT id, title, user_id, stripe_session, price FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer'");
    $q->execute([$editId, $user['id']]);
    if (($pp = $q->fetch()) && $pp['stripe_session']) {
        $key = (string) ($GLOBALS['config']['stripe_secret'] ?? '');
        $live = str_starts_with($key, 'sk_live_') || str_starts_with($key, 'rk_live_');
        $test = str_starts_with($key, 'sk_test_') || str_starts_with($key, 'rk_test_');
        $sessionId = (string) $pp['stripe_session'];
        $session = stripe_request('GET', 'checkout/sessions/' . rawurlencode($sessionId), ['expand' => ['payment_intent.latest_charge']]);
        if (($live && str_starts_with($sessionId, 'cs_live_') || $test && str_starts_with($sessionId, 'cs_test_'))
            && $session && checkout_payment_confirmed($session, $pp, $live)) {
            $update = $pdo->prepare("UPDATE projects SET status = 'paye', confirmed_payment_session = ?, confirmed_payment_amount = price, confirmed_payment_user_id = user_id, admin_seen = 0 WHERE id = ? AND user_id = ? AND status = 'apayer' AND stripe_session = ? AND price = ?");
            $update->execute([$sessionId, $editId, $user['id'], $sessionId, $pp['price']]);
            if ($update->rowCount() === 1) {
                log_activity((int) $user['id'], 'demande', (string) $pp['title']);
                notify_admin($live ? 'Paiement reçu' : 'Paiement Stripe de test', $user['name'] . ' (' . $user['email'] . ') : ' . $pp['title'] . ' — ' . money((string) $pp['price']));
                $notice = $live ? 'Paiement reçu, merci ! Nous revenons vers vous très vite dans votre espace.' : 'Paiement Stripe de test confirmé : aucun argent réel n’a été débité.';
                $editId = 0;
            } else {
                $error = 'Le projet a changé pendant le paiement. Contactez-nous pour vérifier votre règlement.';
            }
        } else {
            $error = 'Le paiement n’a pas été confirmé. Vous pouvez réessayer.';
        }
    }
}
if (ONLINE_PAYMENTS_ENABLED && ($_GET['paiement'] ?? '') === 'demo') {
    $notice = 'Paiement simulé confirmé pour le test : aucun argent réel n’a été débité.';
}
if (ONLINE_PAYMENTS_ENABLED && ($_GET['paiement'] ?? '') === 'indisponible') {
    $error = 'Le paiement ne peut pas être lancé ou vérifié pour le moment. Réessayez plus tard ou contactez-nous.';
}
if ($editId > 0 && $isClient) {
    $q = $pdo->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ?');
    $q->execute([$editId, $user['id']]);
    $edit = $q->fetch() ?: null;
    if ($edit) {
        $q = $pdo->prepare('SELECT original_amount, confirmed_at FROM first_order_promotions WHERE project_id = ? AND user_id = ?');
        $q->execute([$editId, $user['id']]);
        $editPromotion = $q->fetch() ?: null;
    }
}

$mine = $pdo->prepare('SELECT id, title, status, price, delay_label, created_at, stripe_session, confirmed_payment_session FROM projects WHERE user_id = ? ORDER BY created_at DESC');
$mine->execute([$user['id']]);
$mine = $mine->fetchAll();
ensure_client_preferences_table($pdo);
$preferencesQuery = $pdo->prepare('SELECT language, marketing_consent_at FROM client_preferences WHERE user_id = ?');
$preferencesQuery->execute([$user['id']]);
$preferences = $preferencesQuery->fetch() ?: ['language' => 'fr', 'marketing_consent_at' => null];

page_header('Mon espace', $user);
?>
<h1 data-i18n>Mon espace</h1>
<?php if ($notice): ?><div class="alert ok" role="status" data-i18n><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
<details class="panel" data-i18n>
  <summary>Préférences de communication</summary>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Langue des e-mails <select name="language">
      <?php foreach (['fr' => 'Français', 'en' => 'English', 'es' => 'Español'] as $code => $label): ?>
      <option value="<?= e($code) ?>"<?= $preferences['language'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select></label>
    <label><input type="checkbox" name="marketing" value="yes"<?= $preferences['marketing_consent_at'] !== null ? ' checked' : '' ?>> Je souhaite recevoir des communications commerciales par e-mail.</label>
    <button class="btn" type="submit" name="action" value="preferences">Enregistrer mes préférences</button>
  </form>
</details>

<?php if ($edit): $chosen = array_filter(explode(',', (string) $edit['options'])); $isDraft = $edit['status'] === 'brouillon'; $toPay = $edit['status'] === 'apayer'; $canEditOrder = in_array($edit['status'], ['brouillon', 'demande', 'apayer'], true);
    $est = quote($edit['offer_id'] ? (int) $edit['offer_id'] : null, (string) $edit['options']); ?>
<section class="panel" aria-labelledby="h-edit">
  <h2 id="h-edit"><span data-i18n><?= $canEditOrder ? ($toPay ? 'Proposition tarifaire' : ($isDraft ? 'Mon estimation' : 'Ma demande')) : 'Mon projet' ?></span> : <?= e($edit['title']) ?></h2>
  <p><span data-i18n>Statut :</span> <span class="pill st-<?= e($edit['status']) ?>" data-i18n><?= e(project_status_label($edit)) ?></span></p>
  <?php if ($est['lines']): ?>
  <table class="quote" aria-label="Estimation">
    <?php foreach ($est['lines'] as [$label, $amount]): ?><tr><td><?= e($label) ?></td><td><span data-i18n><?= $amount === null ? 'sur devis' : e(money((string) $amount)) ?></span></td></tr><?php endforeach; ?>
    <?php if ($est['complete']): ?><tr class="total"><td data-i18n>Total estimé</td><td><?= e(money((string) $est['total'])) ?></td></tr><?php endif; ?>
  </table>
  <?php endif; ?>
  <?php if ($toPay): ?>
  <?php if ($editPromotion): ?><p><span data-i18n>Première commande : prix avant remise</span> <?= e(money((string) $editPromotion['original_amount'])) ?><span data-i18n>, remise de 20 % incluse dans le montant proposé.</span> <span data-i18n><?= $editPromotion['confirmed_at'] !== null ? 'Commande confirmée ; paiement non confirmé.' : 'Remise réservée à ce devis.' ?></span></p><?php endif; ?>
  <p class="small" data-i18n>Montant proposé : <strong><?= e(money((string) $edit['price'])) ?></strong>. Aucun paiement n’est proposé sur le site. Pour discuter de cette proposition, utilisez le formulaire de contact.</p>
  <div class="row">
    <a class="btn" href="https://ducdev.fr/contact.html#formulaire-contact" data-i18n>Me contacter via le formulaire</a>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><button class="btn ghost-dark" type="submit" name="action" value="reopen" data-i18n>Modifier mon estimation</button></form>
  </div>
  <?php elseif ($canEditOrder): ?>
  <?php if ($isDraft): ?>
  <p class="small" data-i18n>Cette estimation est indicative. Pour discuter de votre besoin ou demander un devis, utilisez le formulaire de contact.</p>
  <p><a class="btn" href="https://ducdev.fr/contact.html#formulaire-contact" data-i18n>Me contacter via le formulaire</a></p>
  <?php else: ?>
  <p class="small" data-i18n>Votre demande est en attente d’une réponse. Pour ajouter une question, utilisez le formulaire de contact.</p>
  <p><a class="btn" href="https://ducdev.fr/contact.html#formulaire-contact" data-i18n>Me contacter via le formulaire</a></p>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ($canEditOrder): ?><details class="confirm" id="supprimer" data-i18n><summary>Supprimer ce projet</summary>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><button class="btn danger" type="submit" name="action" value="delete">Confirmer la suppression</button></form>
  </details><?php endif; ?>
</section>
<section class="panel" aria-labelledby="h-details">
  <h2 id="h-details" data-i18n>Précisions sur mon projet</h2>
  <p class="small" data-i18n>Décrivez votre activité, le thème, les couleurs souhaitées et tout autre besoin particulier. Enregistrez vos précisions avant de quitter cette page : elles seront visibles par DUC DEV.</p>
  <form method="post" class="stack wide">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <label data-i18n>Vos besoins<textarea name="description" rows="6" maxlength="3000"><?= e($error && ($_POST['action'] ?? '') === 'details' ? (string) ($_POST['description'] ?? '') : (string) $edit['description']) ?></textarea></label>
    <button class="btn" type="submit" name="action" value="details" data-i18n>Enregistrer mes précisions</button>
  </form>
  <p><a class="btn ghost-dark" href="messages.php?projet=<?= (int) $edit['id'] ?>" data-i18n>Conversation de ce projet</a></p>
</section>
<?php endif; ?>

<h2 data-i18n>Mes projets</h2>
<?php if (!$mine): ?><p class="empty-box" data-i18n>Aucun projet pour le moment. <?php if ($isClient): ?><a href="tarifs.php">Voir les tarifs</a><?php endif; ?></p><?php else: ?>
<div class="card"><table class="projects">
  <tr data-i18n><th>Projet</th><th>Statut</th><th>Prix</th><th>Délai</th><th></th></tr>
  <?php foreach ($mine as $p): ?>
  <tr><td><?= e($p['title']) ?></td><td><span class="pill st-<?= e($p['status']) ?>" data-i18n><?= e(project_status_label($p)) ?></span></td><td><?= e(money($p['price'])) ?></td><td><?= e($p['delay_label'] ?: '—') ?></td>
  <td data-i18n><a href="dashboard.php?projet=<?= (int) $p['id'] ?>">Précisions</a> · <a href="messages.php?projet=<?= (int) $p['id'] ?>">Messages</a><?php if ($isClient && in_array($p['status'], ['brouillon', 'demande', 'apayer'], true)): ?> · <a href="dashboard.php?projet=<?= (int) $p['id'] ?>#supprimer">Supprimer</a><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php if ($isClient): ?>
<p><a class="btn" href="tarifs.php" data-i18n>Voir les tarifs</a></p>
<?php endif; ?>
<?php page_footer();
