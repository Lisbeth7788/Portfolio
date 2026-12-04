<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login('client');
$id = (int) ($_GET['projet'] ?? 0);
$stmt = db()->prepare("SELECT id, title, price FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer' AND price > 0");
$stmt->execute([$id, $user['id']]);
$project = $stmt->fetch();
if (!$project) {
    redirect('dashboard.php');
}

if (empty($GLOBALS['config']['stripe_secret'])) {
    // Mode démonstration : aucune vraie banque, aucune donnée de carte envoyée ni enregistrée.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_post();
        db()->prepare("UPDATE projects SET status = 'paye', stripe_session = 'demo', admin_seen = 0 WHERE id = ? AND user_id = ? AND status = 'apayer'")->execute([$project['id'], $user['id']]);
        log_activity((int) $user['id'], 'demande', (string) $project['title']);
        notify_admin('Paiement simulé reçu', $user['name'] . ' (' . $user['email'] . ') a payé en mode démonstration : ' . $project['title'] . ' — ' . money((string) $project['price']));
        redirect('dashboard.php?paiement=demo');
    }
    page_header('Paiement', $user);
    ?>
<h1>Paiement</h1>
<form class="card stack" method="post" action="pay.php?projet=<?= (int) $project['id'] ?>">
  <?= csrf_field() ?>
  <p><?= e($project['title']) ?> — <strong><?= e(money((string) $project['price'])) ?></strong></p>
  <label>Nom du titulaire de la carte<input autocomplete="cc-name" placeholder="Prénom Nom"></label>
  <label>Numéro de carte<input inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456"></label>
  <label>Expiration<input autocomplete="cc-exp" placeholder="MM/AA"></label>
  <label>Cryptogramme<input inputmode="numeric" autocomplete="cc-csc" placeholder="123"></label>
  <div class="row">
    <button class="btn" type="submit">Payer <?= e(money((string) $project['price'])) ?></button>
    <a class="btn ghost-dark" href="dashboard.php?projet=<?= (int) $project['id'] ?>">Annuler</a>
  </div>
</form>
<?php
    page_footer();
    exit;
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
    redirect('dashboard.php?projet=' . $project['id'] . '&paiement=indisponible');
}
db()->prepare('UPDATE projects SET stripe_session = ? WHERE id = ? AND user_id = ?')->execute([$session['id'], $project['id'], $user['id']]);
header('Location: ' . $session['url']);
exit;
