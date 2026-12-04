<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();
$offers = db()->query('SELECT title, description, price_label FROM offers ORDER BY sort_order, id')->fetchAll();

page_header('Mes tarifs', $user);
?>
<h1>Bonjour <?= e($user['name']) ?></h1>
<p class="lead">Voici les tarifs indicatifs réservés aux clients. Chaque devis final est ajusté à votre projet.</p>
<?php foreach ($offers as $offer): ?>
  <article class="card">
    <h3><?= e($offer['title']) ?></h3>
    <?php if ($offer['description'] !== ''): ?><p><?= e($offer['description']) ?></p><?php endif; ?>
    <p class="price"><?= e($offer['price_label']) ?></p>
  </article>
<?php endforeach; ?>
<?php if (!$offers): ?><p>Les tarifs seront bientôt disponibles. <a href="messages.php">Écrivez-moi pour un devis personnalisé</a>.</p><?php endif; ?>
<?php page_footer();
