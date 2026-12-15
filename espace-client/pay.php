<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login('client');
if (!ONLINE_PAYMENTS_ENABLED) {
    redirect('dashboard.php');
}
ensure_crm_columns();
ensure_offers_schema();
ensure_first_order_promotions_table(db());
$id = (int) ($_GET['projet'] ?? 0);
$stmt = db()->prepare("SELECT id, title, price, stripe_session FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer' AND price > 0");
$stmt->execute([$id, $user['id']]);
$project = $stmt->fetch();
if (!$project) {
    redirect('dashboard.php');
}
$promotion = db()->prepare('SELECT confirmed_at FROM first_order_promotions WHERE project_id = ?');
$promotion->execute([$id]);
$promotionState = $promotion->fetch();
if ($promotionState && $promotionState['confirmed_at'] === null) {
    redirect('dashboard.php?projet=' . $id . '&paiement=indisponible');
}

if (empty($GLOBALS['config']['stripe_secret'])) {
    // Mode démonstration : aucune vraie banque, aucune donnée de carte envoyée ni enregistrée.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_post();
        $update = db()->prepare("UPDATE projects SET status = 'paye', stripe_session = 'demo', confirmed_payment_session = 'demo', confirmed_payment_amount = price, confirmed_payment_user_id = user_id, admin_seen = 0 WHERE id = ? AND user_id = ? AND status = 'apayer' AND price = ?");
        $update->execute([$project['id'], $user['id'], $project['price']]);
        if ($update->rowCount() !== 1) {
            redirect('dashboard.php?projet=' . $id . '&paiement=indisponible');
        }
        log_activity((int) $user['id'], 'demande', (string) $project['title']);
        notify_admin('Paiement simulé reçu', $user['name'] . ' (' . $user['email'] . ') a payé en mode démonstration : ' . $project['title'] . ' — ' . money((string) $project['price']));
        redirect('dashboard.php?paiement=demo');
    }
    page_header('Paiement', $user);
    ?>
<h1>Paiement simulé — test</h1>
<p class="alert" role="alert">Ceci est une simulation : aucun paiement réel ne sera effectué. Ne saisissez pas de coordonnées bancaires.</p>
<form class="card stack" method="post" action="pay.php?projet=<?= (int) $project['id'] ?>">
  <?= csrf_field() ?>
  <p><?= e($project['title']) ?> — <strong><?= e(money((string) $project['price'])) ?></strong></p>
  <div class="row">
    <button class="btn" type="submit">Simuler le paiement de <?= e(money((string) $project['price'])) ?></button>
    <a class="btn ghost-dark" href="dashboard.php?projet=<?= (int) $project['id'] ?>">Annuler</a>
  </div>
</form>
<?php
    page_footer();
    exit;
}

$pdo = db();
$pdo->beginTransaction();
$stmt = $pdo->prepare("SELECT id, title, price, stripe_session FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer' AND price > 0 FOR UPDATE");
$stmt->execute([$id, $user['id']]);
$project = $stmt->fetch();
if (!$project) {
    $pdo->rollBack();
    redirect('dashboard.php?paiement=indisponible');
}
if (str_starts_with((string) $project['stripe_session'], 'cs_')) {
    $existing = stripe_request('GET', 'checkout/sessions/' . rawurlencode((string) $project['stripe_session']));
    if (!$existing || !isset($existing['status'])) {
        error_log('Vérification de la session de paiement impossible.');
        $pdo->rollBack();
        redirect('dashboard.php?projet=' . $id . '&paiement=indisponible');
    }
    if ($existing['status'] === 'complete') {
        $pdo->commit();
        redirect('dashboard.php?projet=' . $id . '&paiement=retour');
    }
    if ($existing['status'] === 'open' && !empty($existing['url'])
        && (string) ($existing['client_reference_id'] ?? '') === (string) $id
        && ($existing['amount_total'] ?? null) === payment_cents($project['price'])
        && ($existing['currency'] ?? '') === 'eur') {
        $pdo->commit();
        header('Location: ' . $existing['url']);
        exit;
    }
    if ($existing['status'] !== 'expired') {
        $pdo->rollBack();
        redirect('dashboard.php?projet=' . $id . '&paiement=indisponible');
    }
}

$session = stripe_request('POST', 'checkout/sessions', [
    'mode' => 'payment',
    'customer_email' => $user['email'],
    'client_reference_id' => (string) $project['id'],
    'success_url' => BASE_URL . '/dashboard.php?projet=' . $project['id'] . '&paiement=retour',
    'cancel_url' => BASE_URL . '/dashboard.php?projet=' . $project['id'],
    'line_items' => [[
        'quantity' => 1,
        'price_data' => [
            'currency' => 'eur',
            'unit_amount' => (int) round((float) $project['price'] * 100),
            'product_data' => ['name' => mb_substr((string) $project['title'], 0, 120)],
        ],
    ]],
]);

if (!$session || empty($session['url']) || empty($session['id'])) {
    error_log('Création de la session de paiement impossible.');
    $pdo->rollBack();
    redirect('dashboard.php?projet=' . $project['id'] . '&paiement=indisponible');
}
$pdo->prepare('UPDATE projects SET stripe_session = ? WHERE id = ? AND user_id = ?')->execute([$session['id'], $project['id'], $user['id']]);
$pdo->commit();
header('Location: ' . $session['url']);
exit;
