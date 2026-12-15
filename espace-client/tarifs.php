<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = current_user();
if (!$user) {
    redirect('login.php?next=tarifs');
}
if ($user['role'] === 'admin') {
    redirect('admin.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(405);
    exit('Pour toute demande, utilisez le formulaire de contact.');
}

$pdo = db();
ensure_crm_columns();
ensure_offers_schema();
$offers = $pdo->query('SELECT id, title, description, price_label, price_amount, delay_label, features FROM offers ORDER BY sort_order, id')->fetchAll();
$optPrices = option_prices();

page_header('Tarifs détaillés', $user);
?>
<div class="msg-head centered" data-i18n><div><h1>Tarifs détaillés</h1>
<p class="small">Ces tarifs indicatifs sont réservés aux personnes connectées. Les montants et estimations permettent de discuter de votre projet et ne constituent pas un devis. Pour toute question, utilisez le formulaire de contact. Aucun paiement ni commande ne peut être effectué en ligne.</p></div></div>

<div id="composer">
<h2 class="steps-title" data-i18n>1. Choisissez une offre (facultatif)</h2>
<div class="offer-grid">
  <label class="pick" data-i18n><input type="radio" name="offer_id" value="0" data-price="0" checked><h3>À la carte</h3><p>Sans offre de base : calculez une estimation avec les options ci-dessous.</p></label>
<?php foreach ($offers as $o): ?>
  <?php $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $o['features']))); ?>
  <label class="pick"><input type="radio" name="offer_id" value="<?= (int) $o['id'] ?>" data-price="<?= e((string) ($o['price_amount'] ?? '')) ?>">
    <h3><?= e($o['title']) ?></h3>
    <?php if ($o['description'] !== ''): ?><p><?= e($o['description']) ?></p><?php endif; ?>
    <p class="offer-price"><?php if ($o['price_amount'] !== null): ?><span data-i18n>À partir de</span> <?= e(money($o['price_amount'])) ?><?php else: ?><?= e($o['price_label']) ?><?php endif; ?></p>
    <?php if ($o['delay_label'] !== ''): ?><p class="small"><span data-i18n>Délai indicatif :</span> <?= e($o['delay_label']) ?></p><?php endif; ?>
    <?php if ($lines): ?><ul class="offer-features"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </label>
<?php endforeach; ?>
</div>

<h2 class="steps-title" data-i18n>2. Choisissez des options complémentaires</h2>
<div class="palette">
<?php foreach (PROJECT_OPTIONS as $key => $label): ?>
  <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>" data-price="<?= e(isset($optPrices[$key]) ? (string) $optPrices[$key] : '') ?>"> <span data-i18n><?= e($label) ?></span><?php if (isset($optPrices[$key])): ?> <strong>+ <?= e(money((string) $optPrices[$key])) ?></strong><?php else: ?> <strong data-i18n>Sur devis</strong><?php endif; ?></label>
<?php endforeach; ?>
</div>
<p class="small" data-i18n>L’option « Paiement en ligne » concerne une fonctionnalité à intégrer au site du client ; elle ne permet pas de régler une prestation DUC DEV.</p>
<p><span class="live-total" aria-live="polite"><span data-i18n>Votre estimation :</span> <strong id="total" data-i18n data-i18n-status>à calculer</strong></span></p>
</div>
<p><a class="btn" href="https://ducdev.fr/contact.html#formulaire-contact" data-i18n>Me contacter via le formulaire</a></p>
<script src="tarifs.js" defer></script>
<?php page_footer();
