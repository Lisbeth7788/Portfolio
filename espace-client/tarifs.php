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
$pdo = db();
ensure_crm_columns();
ensure_offers_schema();
$offers = $pdo->query('SELECT id, title, description, price_label, price_amount, delay_label, features FROM offers ORDER BY sort_order, id')->fetchAll();
$optPrices = option_prices();
$error = '';
$selectedOffer = '0';
$selectedOptions = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $selectedOffer = is_string($_POST['offer_id'] ?? null) ? $_POST['offer_id'] : '';
    $selectedOptions = $_POST['options'] ?? [];
    if (!ctype_digit($selectedOffer) || strlen($selectedOffer) > 10 || !is_array($selectedOptions)
        || count($selectedOptions) > count(PROJECT_OPTIONS)
        || count(array_filter($selectedOptions, static fn ($value) => !is_string($value) || !isset(PROJECT_OPTIONS[$value]))) > 0) {
        $error = 'Vérifiez votre sélection et réessayez.';
        $selectedOffer = '0';
        $selectedOptions = [];
    } else {
        $selectedOptions = array_values(array_unique($selectedOptions));
        $offerId = (int) $selectedOffer;
        if ($offerId === 0 && !$selectedOptions) {
            $error = 'Sélectionnez une offre ou au moins une option.';
        } else {
            $pdo->beginTransaction();
            $offer = null;
            if ($offerId > 0) {
                $query = $pdo->prepare('SELECT id, title, service, features FROM offers WHERE id = ?');
                $query->execute([$offerId]);
                $offer = $query->fetch();
            }
            if ($offerId > 0 && !$offer) {
                $pdo->rollBack();
                $error = 'Cette offre n’est plus disponible. Choisissez une autre offre.';
            } else {
                $estimate = quote($offerId ?: null, implode(',', $selectedOptions));
                $estimate['offer_features'] = $offer
                    ? array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $offer['features'])), 'strlen'))
                    : [];
                foreach ($estimate['lines'] as $index => &$line) {
                    $line[] = $offerId === 0 || $index > 0 ? 'option' : 'offer';
                }
                unset($line);
                $snapshot = json_encode($estimate, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $pdo->prepare("INSERT INTO projects (user_id, title, price, status, service, options, offer_id, estimate_snapshot, admin_seen)
                    VALUES (?, ?, ?, 'brouillon', ?, ?, ?, ?, 0)")
                    ->execute([$user['id'], $offer ? $offer['title'] : 'À la carte',
                        $estimate['complete'] ? $estimate['total'] : null, $offer ? $offer['service'] : '',
                        implode(',', $selectedOptions), $offerId ?: null, $snapshot]);
                $projectId = (int) $pdo->lastInsertId();
                $pdo->commit();
                $_SESSION['estimate_saved'] = $projectId;
                redirect('dashboard.php?projet=' . $projectId);
            }
        }
    }
}

page_header('Tarifs détaillés', $user);
?>
<div class="msg-head centered" data-i18n><div><h1>Tarifs détaillés</h1>
<p class="small">Ces tarifs indicatifs sont réservés aux personnes connectées. Les montants et estimations permettent de discuter de votre projet et ne constituent pas un devis définitif. Aucun paiement ni commande ne peut être effectué en ligne.</p></div></div>

<?php if ($error): ?><div class="alert" role="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
<form id="composer" method="post">
<?= csrf_field() ?>
<h2 class="steps-title" data-i18n>1. Choisissez une offre (facultatif)</h2>
<div class="offer-grid">
  <label class="pick" data-i18n><input type="radio" name="offer_id" value="0" data-price="0"<?= (int) $selectedOffer === 0 ? ' checked' : '' ?>><h3>À la carte</h3><p>Sans offre de base : calculez une estimation avec les options ci-dessous.</p></label>
<?php foreach ($offers as $o): ?>
  <?php $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $o['features']))); ?>
  <label class="pick"><input type="radio" name="offer_id" value="<?= (int) $o['id'] ?>" data-price="<?= e((string) ($o['price_amount'] ?? '')) ?>"<?= (int) $selectedOffer === (int) $o['id'] ? ' checked' : '' ?>>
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
  <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>" data-price="<?= e(isset($optPrices[$key]) ? (string) $optPrices[$key] : '') ?>"<?= in_array($key, $selectedOptions, true) ? ' checked' : '' ?>> <span data-i18n><?= e($label) ?></span><?php if (isset($optPrices[$key])): ?> <strong>+ <?= e(money((string) $optPrices[$key])) ?></strong><?php else: ?> <strong data-i18n>Sur devis</strong><?php endif; ?></label>
<?php endforeach; ?>
</div>
<p class="small" data-i18n>L’option « Paiement en ligne » concerne une fonctionnalité à intégrer au site du client ; elle ne permet pas de régler une prestation DUC DEV.</p>
<p><span class="live-total" aria-live="polite"><span data-i18n>Votre estimation :</span> <strong id="total" data-i18n data-i18n-status>à calculer</strong></span></p>
<p data-i18n>Enregistrer cette estimation ne constitue ni une commande ni une demande de devis.</p>
<p data-i18n>Vous pourrez ensuite ajouter vos précisions et envoyer votre demande depuis votre espace client.</p>
<p><button class="btn" type="submit" data-i18n>Continuer vers mon espace</button></p>
</form>
<script src="tarifs.js" defer></script>
<?php page_footer();
