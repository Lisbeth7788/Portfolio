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

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['role'] === 'client') {
    require_post();
    $stmt = $pdo->prepare('SELECT title, service FROM offers WHERE id = ?');
    $stmt->execute([(int) ($_POST['offer_id'] ?? 0)]);
    $offer = $stmt->fetch();
    $picked = posted_options();
    if (!$offer && $picked !== '') { $offer = ['title' => 'Devis à la carte', 'service' => '']; }
    $drafts = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE user_id = ? AND status = 'brouillon'");
    $drafts->execute([$user['id']]);
    if (!$offer) {
        $error = 'Choisissez une offre ou au moins une option.';
    } elseif ((int) $drafts->fetchColumn() >= 5) {
        $error = 'Vous avez déjà 5 commandes à finaliser. Terminez-en une ou supprimez-en une dans votre espace.';
    } else {
        $service = isset(SERVICES[$offer['service']]) ? $offer['service'] : '';
        $pdo->prepare("INSERT INTO projects (user_id, title, service, options, status, admin_seen) VALUES (?, ?, ?, ?, 'brouillon', 1)")
            ->execute([$user['id'], $offer['title'], $service, $picked]);
        header('Location: dashboard.php?projet=' . (int) $pdo->lastInsertId());
        exit;
    }
}

$offers = $pdo->query('SELECT id, title, description, price_label, delay_label, features FROM offers ORDER BY sort_order, id')->fetchAll();

page_header('Composer ma commande', $user);
?>
<div class="msg-head centered"><div><h1>Tarifs détaillés</h1>
<p class="small">Composez votre projet : choisissez une offre et vos options, puis finalisez votre commande dans votre espace.</p></div></div>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($user['role'] === 'client'): ?><form method="post"><?= csrf_field() ?>
<h2 class="steps-title">1. Choisissez une offre (facultatif)</h2>
<?php else: ?><h2 class="steps-title">Offres</h2><?php endif; ?>
<div class="offer-grid">
<?php if ($user['role'] === 'client'): ?><label class="pick"><input type="radio" name="offer_id" value="0" checked><h3>À la carte</h3><p>Sans offre de base : composez votre devis uniquement avec les options ci-dessous.</p></label><?php endif; ?>
<?php foreach ($offers as $i => $o): ?>
  <?php $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $o['features']))); ?>
  <?php if ($user['role'] === 'client'): ?><label class="pick"><input type="radio" name="offer_id" value="<?= (int) $o['id'] ?>"><?php else: ?><div class="pick"><?php endif; ?>
    <h3><?= e($o['title']) ?></h3>
    <?php if ($o['description'] !== ''): ?><p><?= e($o['description']) ?></p><?php endif; ?>
    <p class="offer-price"><?= e($o['price_label']) ?></p>
    <?php if ($o['delay_label'] !== ''): ?><p class="small">Délai indicatif : <?= e($o['delay_label']) ?></p><?php endif; ?>
    <?php if ($lines): ?><ul class="offer-features"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <?php if ($user['role'] === 'client'): ?></label><?php else: ?></div><?php endif; ?>
<?php endforeach; ?>
</div>
<?php if (!$offers): ?><p class="empty-box">Les tarifs seront bientôt disponibles.</p><?php endif; ?>

<?php if ($user['role'] === 'client' && $offers): ?>
<h2 class="steps-title">2. Composez votre menu à la carte</h2>
<div class="palette">
<?php foreach (PROJECT_OPTIONS as $key => $label): ?>
  <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>"> <?= e($label) ?></label>
<?php endforeach; ?>
</div>
<p class="small">Les options sont chiffrées dans votre devis. Vous pourrez tout modifier ensuite.</p>
<p><button class="btn" type="submit">Continuer vers mon espace</button></p>
</form>
<p class="small">Un projet particulier ? <a href="dashboard.php#devis">Demandez un devis personnalisé</a>.</p>
<?php endif; ?>
<?php page_footer();
