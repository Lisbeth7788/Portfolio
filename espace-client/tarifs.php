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
$offers = $pdo->query('SELECT id, title, description, price_label, price_amount, delay_label, features FROM offers WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$error = '';
$selectedOffer = '0';
$selectedOptions = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $selectedOffer = is_string($_POST['offer_id'] ?? null) ? $_POST['offer_id'] : '';
    $selectedOptions = $_POST['options'] ?? [];
    if (!ctype_digit($selectedOffer) || strlen($selectedOffer) > 10 || (int) $selectedOffer === 0 || !is_array($selectedOptions)
        || count($selectedOptions) > 1
        || count(array_filter($selectedOptions, static fn ($value) => $value !== 'maintenance')) > 0) {
        $error = 'Vérifiez votre sélection et réessayez.';
        $selectedOffer = '0';
        $selectedOptions = [];
    } else {
        $selectedOptions = array_values(array_unique($selectedOptions));
        $offerId = (int) $selectedOffer;
        $pdo->beginTransaction();
        $query = $pdo->prepare('SELECT id, title, service, features FROM offers WHERE id = ? AND is_active = 1 FOR UPDATE');
        $query->execute([$offerId]);
        $offer = $query->fetch();
        if (!$offer) {
            $pdo->rollBack();
            $error = 'Cette offre n’est plus disponible. Choisissez une autre offre.';
        } else {
            $estimate = quote($offerId, implode(',', $selectedOptions), ['maintenance' => null]);
            $estimate['offer_features'] = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $offer['features'])), 'strlen'));
            foreach ($estimate['lines'] as $index => &$line) {
                $line[] = $index > 0 ? 'option' : 'offer';
            }
            unset($line);
            $snapshot = json_encode($estimate, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $pdo->prepare("INSERT INTO projects (user_id, title, price, status, service, options, offer_id, estimate_snapshot, admin_seen)
                VALUES (?, ?, ?, 'brouillon', ?, ?, ?, ?, 0)")
                ->execute([$user['id'], $offer['title'],
                    $estimate['complete'] ? $estimate['total'] : null, $offer['service'],
                    implode(',', $selectedOptions), $offerId, $snapshot]);
            $projectId = (int) $pdo->lastInsertId();
            $pdo->commit();
            $_SESSION['estimate_saved'] = $projectId;
            redirect('dashboard.php?projet=' . $projectId);
        }
    }
}

page_header('Tarifs détaillés', $user);
?>
<div class="msg-head centered" data-i18n><div><h1>Tarifs détaillés</h1>
<p class="small">Choisissez le forfait adapté à votre projet. Les prix sont indicatifs : le montant définitif sera précisé dans votre devis. Aucun paiement ni commande ne peut être effectué en ligne.</p></div></div>

<?php if ($error): ?><div class="alert" role="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
<form id="composer" method="post">
<?= csrf_field() ?>
<h2 class="steps-title" data-i18n>1. Choisissez votre forfait</h2>
<div class="offer-grid">
<?php foreach ($offers as $o): ?>
  <?php $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $o['features']))); ?>
  <article class="pick" data-i18n>
    <input id="offer-<?= (int) $o['id'] ?>" type="radio" name="offer_id" value="<?= (int) $o['id'] ?>" data-price="<?= e((string) ($o['price_amount'] ?? '')) ?>" required<?= (int) $selectedOffer === (int) $o['id'] ? ' checked' : '' ?>>
    <h3><label for="offer-<?= (int) $o['id'] ?>"><?= e($o['title']) ?></label></h3>
    <?php if ($o['description'] !== ''): ?><p><?= e($o['description']) ?></p><?php endif; ?>
    <p class="offer-price"><?= e($o['price_label']) ?></p>
    <?php if ($o['delay_label'] !== ''): ?><p class="small"><span data-i18n>Délai indicatif :</span> <?= e($o['delay_label']) ?></p><?php endif; ?>
    <?php if ($lines): ?><details class="offer-details"><summary>Voir les prestations</summary><ul class="offer-features"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
  </article>
<?php endforeach; ?>
</div>

<h2 class="steps-title" data-i18n>2. Maintenance mensuelle (facultative)</h2>
<div class="palette">
  <label class="check"><input type="checkbox" name="options[]" value="maintenance" data-price=""<?= in_array('maintenance', $selectedOptions, true) ? ' checked' : '' ?>> <span data-i18n>Maintenance et suivi mensuel</span> · <strong data-i18n>Sur devis</strong></label>
</div>
<p class="small" data-i18n>Organisation sur Trello, mises à jour et suivi selon les besoins de votre projet.</p>
<p><span class="live-total" aria-live="polite"><span data-i18n>Votre estimation :</span> <strong id="total" data-i18n data-i18n-status>à calculer</strong></span></p>
<p data-i18n>Enregistrer cette estimation ne constitue ni une commande ni une demande de devis.</p>
<p data-i18n>Vous pourrez ensuite ajouter vos précisions et envoyer votre demande depuis votre espace client.</p>
<p><button class="btn" type="submit" data-i18n>Continuer vers mon espace</button></p>
</form>
<script src="tarifs.js" defer></script>
<?php page_footer();
