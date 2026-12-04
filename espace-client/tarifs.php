<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$user = current_user();
if (!$user) {
    redirect('login.php?next=tarifs');
}
if ($user['role'] === 'admin') {
    redirect('admin.php');
}
$justConnected = !empty($_SESSION['just_connected']);
unset($_SESSION['just_connected']);
$pdo = db();
ensure_crm_columns();
ensure_offers_schema();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, title, service FROM offers WHERE id = ?');
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch();
    $picked = posted_options();
    if (!$offer && $picked !== '') {
        $offer = ['id' => null, 'title' => 'Devis à la carte', 'service' => ''];
    }
    $drafts = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ? AND status = 'brouillon'");
    $drafts->execute([$user['id']]);
    if (!$offer) {
        $error = 'Choisissez une offre ou au moins une option.';
    } elseif ((int) $drafts->fetchColumn() >= 5) {
        $error = 'Vous avez déjà 5 commandes à finaliser. Terminez-en une ou supprimez-en une dans votre espace.';
    } else {
        $service = isset(SERVICES[$offer['service']]) ? $offer['service'] : '';
        $est = quote($offer['id'] ? (int) $offer['id'] : null, $picked);
        $pdo->prepare("INSERT INTO projects (user_id, title, service, options, offer_id, price, status, admin_seen) VALUES (?, ?, ?, ?, ?, ?, 'brouillon', 1)")
            ->execute([$user['id'], $offer['title'], $service, $picked, $offer['id'], $est['complete'] ? $est['total'] : null]);
        header('Location: dashboard.php?projet=' . (int) $pdo->lastInsertId());
        exit;
    }
}

$offers = $pdo->query('SELECT id, title, description, price_label, price_amount, delay_label, features FROM offers ORDER BY sort_order, id')->fetchAll();
$optPrices = option_prices();

page_header('Tarifs détaillés', $user);
?>
<?php if ($justConnected): ?><div class="alert ok login-notice" role="status">Vous êtes connecté(e), <?= e($user['name']) ?>. <button type="button">Fermer</button></div><?php endif; ?>
<div class="msg-head centered"><div><h1>Tarifs détaillés</h1>
<p class="small">Composez votre projet : choisissez une offre et vos options, puis finalisez votre commande dans votre espace.</p></div></div>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="post" id="composer"><?= csrf_field() ?>
<h2 class="steps-title">1. Choisissez une offre (facultatif)</h2>
<div class="offer-grid">
  <label class="pick"><input type="radio" name="offer_id" value="0" data-price="0" checked><h3>À la carte</h3><p>Sans offre de base : composez votre devis uniquement avec les options ci-dessous.</p></label>
<?php foreach ($offers as $o): ?>
  <?php $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $o['features']))); ?>
  <label class="pick"><input type="radio" name="offer_id" value="<?= (int) $o['id'] ?>" data-price="<?= e((string) ($o['price_amount'] ?? 0)) ?>">
    <h3><?= e($o['title']) ?></h3>
    <?php if ($o['description'] !== ''): ?><p><?= e($o['description']) ?></p><?php endif; ?>
    <p class="offer-price"><?= $o['price_amount'] !== null ? 'À partir de ' . e(money($o['price_amount'])) : e($o['price_label']) ?></p>
    <?php if ($o['delay_label'] !== ''): ?><p class="small">Délai indicatif : <?= e($o['delay_label']) ?></p><?php endif; ?>
    <?php if ($lines): ?><ul class="offer-features"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </label>
<?php endforeach; ?>
</div>

<h2 class="steps-title">2. Composez votre menu à la carte</h2>
<div class="palette">
<?php foreach (PROJECT_OPTIONS as $key => $label): ?>
  <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>" data-price="<?= e((string) ($optPrices[$key] ?? 0)) ?>"> <?= e($label) ?><?php if (isset($optPrices[$key])): ?> <strong>+ <?= e(money((string) $optPrices[$key])) ?></strong><?php endif; ?></label>
<?php endforeach; ?>
</div>
<p><button class="btn live-total" type="submit" aria-live="polite">Votre estimation : <strong id="total">0 €</strong></button></p>
</form>
<script src="tarifs.js" defer></script>
<?php page_footer();
