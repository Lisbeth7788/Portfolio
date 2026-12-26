<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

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
            $estimate = quote($offerId, '');
            $estimate['offer_features'] = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $offer['features'])), 'strlen'));
            foreach ($estimate['lines'] as $index => &$line) {
                $line[] = $index > 0 ? 'option' : 'offer';
            }
            unset($line);
            if (in_array('maintenance', $selectedOptions, true)) {
                $estimate['lines'][] = [PROJECT_OPTIONS['maintenance'], MONTHLY_MAINTENANCE_PRICE, 'option', 'monthly'];
            }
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
<p class="small">Choisissez votre forfait et, si vous le souhaitez, la maintenance mensuelle. Aucun paiement ni commande ne peut être effectué en ligne.</p></div></div>

<?php if ($error): ?><div class="alert" role="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
<form id="composer" method="post">
<?= csrf_field() ?>
<h2 class="steps-title" data-i18n>1. Choisissez votre forfait</h2>
<div class="offer-grid">
<?php foreach ($offers as $o): ?>
  <?php $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $o['features']))); ?>
  <article class="pick" data-i18n>
    <input id="offer-<?= (int) $o['id'] ?>" type="radio" name="offer_id" value="<?= (int) $o['id'] ?>" required<?= (int) $selectedOffer === (int) $o['id'] ? ' checked' : '' ?>>
    <h3><label for="offer-<?= (int) $o['id'] ?>"><?= e($o['title']) ?></label></h3>
    <?php if ($o['description'] !== ''): ?><p><?= e($o['description']) ?></p><?php endif; ?>
    <p class="offer-price"><?= e($o['price_label']) ?></p>
    <?php if ($o['delay_label'] !== ''): ?><p class="small"><span data-i18n>Délai indicatif :</span> <?= e($o['delay_label']) ?></p><?php endif; ?>
    <?php if ($lines): ?><details class="offer-details"><summary>Voir les prestations</summary><ul class="offer-features"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
  </article>
<?php endforeach; ?>
</div>

<section class="pricing-extra" aria-labelledby="titre-maintenance">
  <h2 id="titre-maintenance" data-i18n>2. Maintenance mensuelle (facultative)</h2>
  <div class="palette">
    <label class="check"><input type="checkbox" name="options[]" value="maintenance"<?= in_array('maintenance', $selectedOptions, true) ? ' checked' : '' ?>> <span data-i18n>Maintenance et suivi mensuel</span> · <strong data-i18n>100 € / mois</strong></label>
  </div>
  <details class="offer-details" data-i18n>
    <summary>Voir les prestations</summary>
    <p class="small">Jusqu’à 1 heure par mois : mises à jour techniques, vérification du fonctionnement et des sauvegardes disponibles, petites corrections de contenu. Temps non reportable ; pas de surveillance permanente.</p>
    <p class="small">Les nouvelles fonctionnalités ne sont pas incluses.</p>
  </details>
</section>
<p><button class="btn" type="submit" data-i18n>Continuer vers mon espace</button></p>
</form>
<section class="panel pricing-extra pricing-extra-intervention" aria-labelledby="titre-intervention" data-i18n>
  <h2 id="titre-intervention">Intervention ponctuelle</h2>
  <p>Pour une correction, une amélioration ou une nouvelle fonctionnalité.</p>
  <p><strong>400 € par journée de 7 heures</strong></p>
  <p>Accessible sans forfait ni maintenance mensuelle, après accord préalable.</p>
  <a class="btn" href="../contact.html#formulaire-contact">Demander une intervention</a>
</section>
<?php page_footer();
