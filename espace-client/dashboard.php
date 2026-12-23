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
ensure_messages_table();
ensure_reviews_table();

$isClient = $user['role'] === 'client';
$error = '';
$notice = '';
$editId = (int) ($_GET['projet'] ?? 0);
$generalConversation = ($_GET['conversation'] ?? '') === 'general';
$reviewPayment = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isClient) {
    require_post();
    $action = (string) ($_POST['action'] ?? 'devis');

    if ($action === 'preferences') {
        $marketing = $_POST['marketing'] ?? null;
        if ($marketing !== null && $marketing !== 'yes') {
            $error = 'Vérifiez vos préférences.';
        } else {
            ensure_client_preferences_table($pdo);
            $pdo->prepare('INSERT INTO client_preferences (user_id, marketing_consent_at) VALUES (?, IF(? = 1, NOW(), NULL))
                ON DUPLICATE KEY UPDATE marketing_consent_at = IF(? = 1, COALESCE(marketing_consent_at, NOW()), NULL)')
                ->execute([$user['id'], (int) ($marketing === 'yes'), (int) ($marketing === 'yes')]);
            $notice = 'Préférences enregistrées.';
        }
    } elseif ($action === 'devis' || $action === 'submit') {
        $error = 'Pour toute demande concernant votre projet, utilisez le formulaire de contact.';
        $editId = (int) ($_POST['id'] ?? 0);
    } elseif ($action === 'send_message') {
        http_response_code(410);
        $error = 'La messagerie n’est plus disponible. Rechargez votre espace client.';
    } elseif ($action === 'review') {
        $generalConversation = true;
        $editId = 0;
        $reviewPayment = $user['real_role'] === 'client' ? review_payment_status((int) $user['id']) : 'unpaid';
        $rv = (int) ($_POST['rating'] ?? 0);
        $rb = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
        if ($reviewPayment !== 'paid') {
            $error = $reviewPayment === 'unavailable'
                ? 'La vérification de votre paiement est momentanément indisponible. Réessayez plus tard.'
                : 'Un paiement réel confirmé est nécessaire pour laisser un avis.';
        } elseif ($rv < 1 || $rv > 5 || $rb === '' || mb_strlen($rb) > 1000) {
            $error = 'Merci de choisir une note de 1 à 5 et d’écrire un commentaire (1000 caractères maximum).';
        } elseif ((int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE user_id = ' . (int) $user['id'] . " AND status = 'attente'")->fetchColumn() >= 3) {
            $error = 'Vous avez déjà plusieurs avis en attente de validation.';
        } else {
            $pdo->prepare('INSERT INTO reviews (user_id, rating, body) VALUES (?, ?, ?)')->execute([$user['id'], $rv, $rb]);
            log_activity((int) $user['id'], 'message', 'Avis');
            notify_admin('Nouvel avis à valider', $user['name'] . ' a laissé un avis (' . $rv . "/5) :\n\n" . mb_substr($rb, 0, 500));
            redirect('dashboard.php?conversation=general&avis_envoye=1#avis');
        }
    } elseif ($action === 'send_estimate') {
        $id = (int) ($_POST['id'] ?? 0);
        $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
        $editId = $id;
        if (!is_string($_POST['description'] ?? null) || mb_strlen($description) > 3000) {
            $error = 'Les précisions sont limitées à 3000 caractères.';
        } else {
            ensure_messages_table();
            $pdo->beginTransaction();
            $q = $pdo->prepare("SELECT id, title, estimate_snapshot FROM projects WHERE id = ? AND user_id = ? AND status = 'brouillon' AND stripe_session IS NULL AND confirmed_payment_session IS NULL FOR UPDATE");
            $q->execute([$id, $user['id']]);
            $project = $q->fetch();
            if ($project && $project['estimate_snapshot'] !== null) {
                try {
                    decode_estimate_snapshot((string) $project['estimate_snapshot']);
                } catch (JsonException | UnexpectedValueException $exception) {
                    error_log('Envoi de l’estimation impossible : ' . $exception->getMessage());
                    $project = false;
                }
            }
            if (!$project) {
                $pdo->rollBack();
                $error = 'Cette estimation ne peut pas être envoyée. Vérifiez son statut.';
            } else {
                $pdo->prepare("UPDATE projects SET description = ?, status = 'demande', admin_seen = 0 WHERE id = ? AND user_id = ?")->execute([$description, $id, $user['id']]);
                if ($description !== '') {
                    $pdo->prepare("INSERT INTO messages (user_id, project_id, sender, body) VALUES (?, ?, 'client', ?)")
                        ->execute([$user['id'], $id, $description]);
                }
                $pdo->commit();
                log_activity((int) $user['id'], 'demande', (string) $project['title']);
                notify_admin('Nouvelle demande de devis', $user['name'] . ' a envoyé une demande depuis son espace client.');
                $_SESSION['estimate_sent'] = $id;
                redirect('dashboard.php?projet=' . $id);
            }
        }
    } elseif ($action === 'remove_options') {
        $id = (int) ($_POST['id'] ?? 0);
        $editId = $id;
        $selected = $_POST['options'] ?? [];
        if (!is_array($selected) || count($selected) > count(PROJECT_OPTIONS)
            || count(array_filter($selected, static fn ($value) => !is_string($value) || !isset(PROJECT_OPTIONS[$value]))) > 0
            || count($selected) !== count(array_unique($selected))) {
            $error = 'Vérifiez votre sélection et réessayez.';
        } else {
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ? FOR UPDATE');
            $q->execute([$id, $user['id']]);
            $project = $q->fetch();
            $old = $project ? array_values(array_filter(explode(',', (string) $project['options']), 'strlen')) : [];
            if (!$project || !in_array($project['status'], ['brouillon', 'demande'], true)
                || $project['estimate_snapshot'] === null || $project['stripe_session'] !== null || $project['confirmed_payment_session'] !== null
                || !hash_equals(estimate_options_version($project), (string) ($_POST['options_version'] ?? ''))
                || array_diff($selected, $old)) {
                $pdo->rollBack();
                $error = 'Les options ne peuvent pas être modifiées. Rechargez la page et vérifiez le statut du projet.';
            } else {
                try {
                    $previous = decode_estimate_snapshot((string) $project['estimate_snapshot']);
                    $estimate = update_estimate_options((string) $project['estimate_snapshot'], (string) $project['options'], implode(',', $selected));
                    $snapshot = json_encode($estimate, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    $price = $project['price'];
                    $oldPrice = estimate_project_price($previous);
                    if (($price === null && $oldPrice === null) || ($price !== null && $oldPrice !== null && payment_cents($price) === payment_cents($oldPrice))) {
                        $price = estimate_project_price($estimate);
                    }
                    $pdo->prepare('UPDATE projects SET options = ?, estimate_snapshot = ?, price = ?, admin_seen = 0 WHERE id = ? AND user_id = ?')
                        ->execute([implode(',', $selected), $snapshot, $price, $id, $user['id']]);
                    $pdo->commit();
                    notify_admin('Options de projet mises à jour', $user['name'] . " a modifié les options de son projet.\n\nConsultez le récapitulatif dans l’administration :\n" . BASE_URL . '/admin.php?tab=projet&id=' . $id);
                    $notice = 'Options mises à jour.';
                } catch (JsonException | UnexpectedValueException $exception) {
                    $pdo->rollBack();
                    error_log('Modification des options impossible : ' . $exception->getMessage());
                    $error = 'Cette estimation ne peut pas être modifiée. Contactez-nous pour la vérifier.';
                }
            }
        }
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
                notify_admin('Précisions de projet mises à jour', $user['name'] . " a enregistré des précisions sur son projet.\n\nConsultez le récapitulatif et les précisions dans l’administration :\n" . BASE_URL . '/admin.php?tab=projet&id=' . $id);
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
                    $notice = 'Projet supprimé. Les anciens messages ont été conservés.';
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

$mine = $pdo->prepare('SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$mine->execute([$user['id']]);
$mine = $mine->fetchAll();
if ($editId === 0 && !isset($_GET['projet']) && $mine) {
    $editId = (int) $mine[0]['id'];
}

$edit = null;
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
if (ONLINE_PAYMENTS_ENABLED) {
    $mine = $pdo->prepare('SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $mine->execute([$user['id']]);
    $mine = $mine->fetchAll();
}
if ($editId > 0 && $isClient) {
    $q = $pdo->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ?');
    $q->execute([$editId, $user['id']]);
    $edit = $q->fetch() ?: null;
    if (!$edit && isset($_GET['projet'])) {
        http_response_code(404);
        exit('Projet introuvable.');
    }
    if ($edit) {
        if (($_SESSION['estimate_saved'] ?? null) === $editId) {
            $notice = 'Votre estimation a été enregistrée.';
            unset($_SESSION['estimate_saved']);
        }
        if (($_SESSION['estimate_sent'] ?? null) === $editId) {
            $notice = 'Votre demande a été envoyée à DUC DEV.';
            unset($_SESSION['estimate_sent']);
        }
    }
}

$promotionsQuery = $pdo->prepare('SELECT project_id, original_amount, confirmed_at FROM first_order_promotions WHERE user_id = ? AND project_id IS NOT NULL');
$promotionsQuery->execute([$user['id']]);
$promotions = [];
foreach ($promotionsQuery->fetchAll() as $promotion) {
    $promotions[(int) $promotion['project_id']] = $promotion;
}
$myReviews = [];
if ($generalConversation || !$mine) {
    if ($reviewPayment === null) {
        $reviewPayment = $user['real_role'] === 'client' ? review_payment_status((int) $user['id']) : 'unpaid';
    }
    $reviewsQuery = $pdo->prepare('SELECT rating, body, status, created_at FROM reviews WHERE user_id = ? ORDER BY created_at DESC');
    $reviewsQuery->execute([$user['id']]);
    $myReviews = $reviewsQuery->fetchAll();
}

ensure_client_preferences_table($pdo);
$preferencesQuery = $pdo->prepare('SELECT language, marketing_consent_at FROM client_preferences WHERE user_id = ?');
$preferencesQuery->execute([$user['id']]);
$preferences = $preferencesQuery->fetch() ?: ['language' => 'fr', 'marketing_consent_at' => null];

page_header('Mon espace', $user);
?>
<h1 data-i18n>Mon espace</h1>
<?php if ($notice): ?><div class="alert ok" role="status" data-i18n><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
<?php if (!$mine): ?><p class="empty-box" data-i18n>Aucun projet pour le moment.</p><?php endif; ?>
<?php if ($mine): ?><div class="project-grid">
<?php foreach ($mine as $edit): $projectId = (int) $edit['id']; $editPromotion = $promotions[$projectId] ?? null; $isDraft = $edit['status'] === 'brouillon'; $toPay = $edit['status'] === 'apayer'; $canEditOrder = in_array($edit['status'], ['brouillon', 'demande', 'apayer'], true);
    $snapshotError = false;
    if ($edit['estimate_snapshot'] !== null) {
        try {
            $est = decode_estimate_snapshot((string) $edit['estimate_snapshot']);
        } catch (JsonException | UnexpectedValueException $exception) {
            error_log('Lecture de l’estimation impossible : ' . $exception->getMessage());
            $snapshotError = true;
            $est = ['lines' => [], 'total' => 0, 'complete' => false];
        }
    } else {
        $est = quote($edit['offer_id'] ? (int) $edit['offer_id'] : null, (string) $edit['options']);
    } ?>
<details class="project-card" id="projet-<?= $projectId ?>"<?= $editId === $projectId && (isset($_GET['projet']) || $_SERVER['REQUEST_METHOD'] === 'POST') ? ' open' : '' ?>>
  <summary class="project-card-summary">
    <span class="project-card-heading">
      <span class="project-card-title"><?= e($edit['title']) ?></span>
      <span class="project-card-date"><span data-i18n>Date de création :</span> <time datetime="<?= e(substr((string) $edit['created_at'], 0, 10)) ?>"><?= e((new DateTimeImmutable((string) $edit['created_at']))->format('d/m/Y')) ?></time></span>
    </span>
    <span class="pill st-<?= e($edit['status']) ?>" data-i18n><?= e(project_status_label($edit)) ?></span>
    <span class="project-card-toggle"><span data-i18n>Détails du projet</span></span>
  </summary>
  <div class="project-card-content">
  <section aria-labelledby="h-edit-<?= $projectId ?>">
  <h2 id="h-edit-<?= $projectId ?>" data-i18n><?= $canEditOrder ? ($toPay ? 'Proposition tarifaire' : ($isDraft ? 'Récapitulatif de mon devis estimatif' : 'Ma demande')) : 'Mon projet' ?></h2>
  <?php if ($snapshotError): ?><p class="alert" role="alert" data-i18n>Cette estimation est momentanément indisponible. Contactez-nous pour la vérifier.</p><?php endif; ?>
  <?php if ($edit['estimate_snapshot'] !== null && !$snapshotError): ?><p class="small" data-i18n>Estimation enregistrée à titre indicatif ; elle ne constitue ni une commande ni un devis définitif.</p><?php endif; ?>
  <?php if (!empty($est['offer_features'])): ?>
  <h3 data-i18n>Inclus dans l’offre</h3>
  <ul><?php foreach ($est['offer_features'] as $feature): ?><li><?= e($feature) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if ($est['lines']): ?>
  <table class="quote" aria-label="Estimation">
    <?php foreach ($est['lines'] as $line): [$label, $amount] = $line; ?><tr><td<?= ($line[2] ?? '') === 'option' ? ' data-i18n' : '' ?>><?= e($label) ?></td><td><span data-i18n><?= $amount === null ? 'sur devis' : e(money((string) $amount)) ?></span><?= ($line[3] ?? '') === 'monthly' ? ' / <span data-i18n>mois</span>' : '' ?></td></tr><?php endforeach; ?>
    <?php if ($est['complete']): ?><tr class="total"><td data-i18n>Total ponctuel estimé</td><td><?= e(money((string) $est['total'])) ?></td></tr><?php endif; ?>
  </table>
  <?php endif; ?>
  <?php if (in_array($edit['status'], ['brouillon', 'demande'], true) && $edit['estimate_snapshot'] !== null && !$snapshotError && $edit['stripe_session'] === null && $edit['confirmed_payment_session'] === null && $edit['options'] !== ''): ?>
  <form method="post" action="dashboard.php?projet=<?= $projectId ?>#projet-<?= $projectId ?>" class="stack wide" data-options-form>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $projectId ?>"><input type="hidden" name="options_version" value="<?= e(estimate_options_version($edit)) ?>">
    <fieldset><legend data-i18n>Options choisies</legend>
    <?php foreach (explode(',', (string) $edit['options']) as $key): if (!isset(PROJECT_OPTIONS[$key])) continue; ?>
      <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>" checked> <span data-i18n><?= e(PROJECT_OPTIONS[$key]) ?></span></label>
    <?php endforeach; ?>
    </fieldset>
    <p class="small" data-i18n>Décochez les options à retirer, puis enregistrez.</p>
    <span hidden data-unsaved-warning data-i18n>Vos précisions non enregistrées seront perdues. Continuer ?</span>
    <button class="btn ghost-dark" type="submit" name="action" value="remove_options" data-i18n>Mettre à jour les options</button>
  </form>
  <?php endif; ?>
  <?php if ($toPay): ?>
  <?php if ($editPromotion): ?><p><span data-i18n>Première commande : prix avant remise</span> <?= e(money((string) $editPromotion['original_amount'])) ?><span data-i18n>, remise de 20 % incluse dans le montant proposé.</span> <span data-i18n><?= $editPromotion['confirmed_at'] !== null ? 'Commande confirmée ; paiement non confirmé.' : 'Remise réservée à ce devis.' ?></span></p><?php endif; ?>
  <p class="small"><span data-i18n>Montant proposé :</span> <strong><?= e(money((string) $edit['price'])) ?></strong>. <span data-i18n>Aucun paiement n’est proposé sur le site. Nous vous contacterons pour discuter de cette proposition.</span></p>
  <div class="row">
    <form method="post" action="dashboard.php?projet=<?= $projectId ?>#projet-<?= $projectId ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $projectId ?>"><button class="btn ghost-dark" type="submit" name="action" value="reopen" data-i18n>Modifier mon estimation</button></form>
  </div>
  <?php elseif ($canEditOrder): ?>
  <?php if ($isDraft): ?>
  <p class="small" data-i18n>Ajoutez vos précisions ci-dessous, puis envoyez votre demande à DUC DEV.</p>
  <?php else: ?>
  <p class="small" data-i18n>Votre demande est en attente d’une réponse. Nous vous contacterons par e-mail.</p>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ($canEditOrder): ?><details class="confirm" data-i18n><summary class="btn danger">Supprimer ce projet</summary>
    <form method="post" action="dashboard.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $projectId ?>"><button class="btn danger" type="submit" name="action" value="delete">Confirmer la suppression</button></form>
  </details><?php endif; ?>
</section>
<section class="project-card-details" aria-labelledby="h-details-<?= $projectId ?>">
  <h2 id="h-details-<?= $projectId ?>" data-i18n>Précisions sur mon projet</h2>
  <p class="small" data-i18n>Décrivez votre activité, le thème, les couleurs souhaitées et tout autre besoin particulier. Enregistrez vos précisions avant de quitter cette page : elles seront visibles par DUC DEV.</p>
  <?php if ($isDraft): ?><p class="small" data-i18n>Vos précisions sont facultatives et seront transmises avec votre demande.</p><?php endif; ?>
  <form method="post" action="dashboard.php?projet=<?= $projectId ?>#projet-<?= $projectId ?>" class="stack wide">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $projectId ?>">
    <label data-i18n>Vos besoins<textarea name="description" rows="6" maxlength="3000" data-project-description<?= $error && $editId === $projectId && in_array($_POST['action'] ?? '', ['details', 'send_estimate'], true) ? ' data-unsaved' : '' ?>><?= e($error && $editId === $projectId && in_array($_POST['action'] ?? '', ['details', 'send_estimate'], true) && is_string($_POST['description'] ?? null) ? $_POST['description'] : (string) $edit['description']) ?></textarea></label>
    <button class="btn" type="submit" name="action" value="details" data-i18n>Enregistrer mes précisions</button>
    <?php if ($isDraft && !$snapshotError): ?><button class="btn" type="submit" name="action" value="send_estimate" data-i18n>Envoyer ma demande</button><?php endif; ?>
  </form>
</section>
  </div>
</details>
<?php endforeach; ?>
</div><?php endif; ?>

<?php if ($generalConversation || !$mine): ?>
<section class="panel review-panel" id="avis" aria-labelledby="h-avis">
  <h2 id="h-avis" data-i18n>Laisser un avis</h2>
  <p class="small" data-i18n>Après validation, votre avis pourra être publié sur le site, signé de votre prénom uniquement.</p>
  <?php if (isset($_GET['avis_envoye'])): ?><div class="alert ok" role="status" data-i18n>Merci ! Votre avis a été envoyé. Il sera publié après validation.</div><?php endif; ?>
  <?php if ($reviewPayment === 'paid'): ?>
  <form method="post" class="stack review-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="review">
    <fieldset class="rating-field"><legend data-i18n>Votre note (obligatoire)</legend><div class="rating-stars">
      <?php for ($rating = 5; $rating >= 1; $rating--): ?>
      <input type="radio" id="rating-<?= $rating ?>" name="rating" value="<?= $rating ?>" required<?= (int) ($_POST['rating'] ?? 0) === $rating && ($_POST['action'] ?? '') === 'review' ? ' checked' : '' ?>>
      <label for="rating-<?= $rating ?>" aria-label="<?= $rating ?> étoile<?= $rating > 1 ? 's' : '' ?> sur 5" data-i18n-rating="<?= $rating ?>">★</label>
      <?php endfor; ?>
    </div></fieldset>
    <label data-i18n>Votre avis<textarea name="body" rows="4" maxlength="1000" required><?= ($_POST['action'] ?? '') === 'review' && is_string($_POST['body'] ?? null) ? e($_POST['body']) : '' ?></textarea></label>
    <button class="btn" type="submit" data-i18n>Envoyer mon avis</button>
  </form>
  <?php elseif (!$error || ($_POST['action'] ?? '') !== 'review'): ?>
  <p class="small" data-i18n><?= $reviewPayment === 'unavailable' ? 'La vérification de votre paiement est momentanément indisponible. Réessayez plus tard.' : 'Vous pourrez laisser un avis après un paiement réel confirmé.' ?></p>
  <?php endif; ?>
  <?php foreach ($myReviews as $review): ?>
  <div class="card review"><span class="row"><span class="stars"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></span><span class="pill rv-<?= e($review['status']) ?>" data-i18n><?= e(REVIEW_STATUSES[$review['status']]) ?></span></span><p><?= nl2br(e($review['body'])) ?></p><span class="small"><?= e($review['created_at']) ?></span></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<details class="panel" data-i18n>
  <summary>Préférences de communication</summary>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label><input type="checkbox" name="marketing" value="yes"<?= $preferences['marketing_consent_at'] !== null ? ' checked' : '' ?>> Je souhaite recevoir des communications commerciales par e-mail.</label>
    <button class="btn" type="submit" name="action" value="preferences">Enregistrer mes préférences</button>
  </form>
</details>
<script src="dashboard.js?v=20261216-1" defer></script>
<?php page_footer();
