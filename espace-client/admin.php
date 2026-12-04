<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$admin = require_login('admin');
$pdo = db();
$message = '';
$error = '';
$inviteLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'invite') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $error = 'Nom ou adresse e-mail invalide.';
        } else {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $existing = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $existing->execute([$email]);
            $row = $existing->fetch();
            if ($row && $row['password_hash'] !== null) {
                $error = 'Ce client a déjà activé son compte.';
            } elseif ($row) {
                $pdo->prepare('UPDATE users SET name = ?, invite_token_hash = ?, invite_expires_at = (NOW() + INTERVAL 7 DAY), is_active = 1 WHERE id = ?')
                    ->execute([$name, $hash, $row['id']]);
            } else {
                $pdo->prepare("INSERT INTO users (email, name, role, invite_token_hash, invite_expires_at) VALUES (?, ?, 'client', ?, NOW() + INTERVAL 7 DAY)")
                    ->execute([$email, $name, $hash]);
            }
            if (!$error) {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
                $inviteLink = $scheme . '://' . $_SERVER['HTTP_HOST'] . $dir . '/activate.php?token=' . $token;
                $message = 'Invitation créée pour ' . $email . '. Envoyez-lui ce lien (valable 7 jours, usage unique) :';
            }
        }
    } elseif ($action === 'toggle_client') {
        $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = 'client'")->execute([(int) ($_POST['id'] ?? 0)]);
        $message = 'Statut du client mis à jour.';
    } elseif ($action === 'delete_client') {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'client'")->execute([(int) ($_POST['id'] ?? 0)]);
        $message = 'Client supprimé.';
    } elseif ($action === 'save_offer') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = trim((string) ($_POST['price_label'] ?? ''));
        $order = (int) ($_POST['sort_order'] ?? 0);
        if ($title === '' || $price === '' || mb_strlen($title) > 120 || mb_strlen($description) > 500 || mb_strlen($price) > 80) {
            $error = 'Titre et prix sont obligatoires (longueurs limitées).';
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE offers SET title = ?, description = ?, price_label = ?, sort_order = ? WHERE id = ?')->execute([$title, $description, $price, $order, $id]);
            $message = 'Tarif mis à jour.';
        } else {
            $pdo->prepare('INSERT INTO offers (title, description, price_label, sort_order) VALUES (?, ?, ?, ?)')->execute([$title, $description, $price, $order]);
            $message = 'Tarif ajouté.';
        }
    } elseif ($action === 'delete_offer') {
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        $message = 'Tarif supprimé.';
    }
}

$clients = $pdo->query("SELECT id, name, email, is_active, password_hash IS NOT NULL AS activated FROM users WHERE role = 'client' ORDER BY created_at DESC")->fetchAll();
$offers = $pdo->query('SELECT id, title, description, price_label, sort_order FROM offers ORDER BY sort_order, id')->fetchAll();

page_header('Administration', $admin);
?>
<h1>Administration</h1>
<p class="lead">Invitez vos clients et gérez les tarifs qu’ils voient une fois connectés. <a href="dashboard.php">Voir la vue client →</a></p>
<?php if ($message): ?><div class="alert ok" role="status"><?= e($message) ?><?php if ($inviteLink): ?><code class="link"><?= e($inviteLink) ?></code><?php endif; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<h2>Inviter un client</h2>
<form class="stack" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="invite">
  <label>Nom<input name="name" required maxlength="120"></label>
  <label>E-mail<input type="email" name="email" required maxlength="190"></label>
  <button class="btn" type="submit">Créer l’invitation</button>
</form>

<h2>Clients</h2>
<?php if (!$clients): ?><p class="small">Aucun client pour le moment.</p><?php else: ?>
<div class="card"><table>
  <tr><th>Client</th><th>Statut</th><th>Actions</th></tr>
  <?php foreach ($clients as $c): ?>
  <tr>
    <td><?= e($c['name']) ?><br><span class="small"><?= e($c['email']) ?></span></td>
    <td><?= !$c['activated'] ? 'Invitation envoyée' : ($c['is_active'] ? 'Actif' : 'Désactivé') ?></td>
    <td>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <?php if ($c['activated']): ?><button class="btn" name="action" value="toggle_client"><?= $c['is_active'] ? 'Désactiver' : 'Réactiver' ?></button><?php endif; ?>
        <button class="btn danger" name="action" value="delete_client">Supprimer</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<p class="small">Pour renvoyer une invitation non activée, recréez-la avec la même adresse.</p>
<?php endif; ?>

<h2>Tarifs visibles par les clients</h2>
<?php foreach ($offers as $o): ?>
<form class="card stack" method="post" style="max-width:none">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
  <label>Titre<input name="title" required maxlength="120" value="<?= e($o['title']) ?>"></label>
  <label>Description<textarea name="description" maxlength="500" rows="2"><?= e($o['description']) ?></textarea></label>
  <label>Prix affiché<input name="price_label" required maxlength="80" value="<?= e($o['price_label']) ?>"></label>
  <label>Ordre<input type="number" name="sort_order" value="<?= (int) $o['sort_order'] ?>"></label>
  <div class="row"><button class="btn" name="action" value="save_offer">Enregistrer</button><button class="btn danger" name="action" value="delete_offer">Supprimer</button></div>
</form>
<?php endforeach; ?>

<h3>Ajouter un tarif</h3>
<form class="card stack" method="post" style="max-width:none">
  <?= csrf_field() ?><input type="hidden" name="action" value="save_offer"><input type="hidden" name="id" value="0">
  <label>Titre<input name="title" required maxlength="120"></label>
  <label>Description<textarea name="description" maxlength="500" rows="2"></textarea></label>
  <label>Prix affiché (ex. « À partir de … € »)<input name="price_label" required maxlength="80"></label>
  <label>Ordre<input type="number" name="sort_order" value="0"></label>
  <button class="btn" type="submit">Ajouter</button>
</form>
<?php page_footer();
