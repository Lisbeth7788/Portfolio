<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$admin = require_login('admin');
$pdo = db();
ensure_crm_columns();

if (($_GET['export'] ?? '') === 'clients') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="clients-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Nom', 'E-mail', 'Statut du projet', 'Compte', 'Créé le'], ';');
    $csvSafe = static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    foreach ($pdo->query("SELECT name, email, project_status, is_active, password_hash IS NOT NULL AS activated, created_at FROM users WHERE role = 'client' ORDER BY created_at DESC") as $r) {
        fputcsv($out, [$csvSafe($r['name']), $csvSafe($r['email']), PROJECT_STATUSES[$r['project_status']] ?? $r['project_status'],
            !$r['activated'] ? 'Invitation' : ($r['is_active'] ? 'Actif' : 'Désactivé'), $r['created_at']], ';');
    }
    exit;
}
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'toggle_client') {
        $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = 'client'")->execute([(int) ($_POST['id'] ?? 0)]);
        $message = 'Statut du client mis à jour.';
    } elseif ($action === 'save_client') {
        $status = (string) ($_POST['project_status'] ?? '');
        $notes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 5000);
        if (isset(PROJECT_STATUSES[$status])) {
            $pdo->prepare("UPDATE users SET project_status = ?, admin_notes = ? WHERE id = ? AND role = 'client'")
                ->execute([$status, $notes, (int) ($_POST['id'] ?? 0)]);
            $message = 'Fiche client enregistrée.';
        } else {
            $error = 'Statut invalide.';
        }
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

$tab = in_array($_GET['tab'] ?? '', ['clients', 'client', 'tarifs'], true) ? $_GET['tab'] : 'accueil';
$clientId = (int) ($_GET['id'] ?? 0);
$detail = null;
if ($tab === 'client') {
    $stmt = $pdo->prepare("SELECT id, name, email, is_active, project_status, admin_notes, created_at, password_hash IS NOT NULL AS activated FROM users WHERE id = ? AND role = 'client'");
    $stmt->execute([$clientId]);
    $detail = $stmt->fetch() ?: null;
    if (!$detail) {
        $tab = 'clients';
    }
}

$clients = $pdo->query("SELECT id, name, email, is_active, project_status, created_at, password_hash IS NOT NULL AS activated FROM users WHERE role = 'client' ORDER BY created_at DESC")->fetchAll();
$offers = $pdo->query('SELECT id, title, description, price_label, sort_order FROM offers ORDER BY sort_order, id')->fetchAll();
$byStatus = array_fill_keys(array_keys(PROJECT_STATUSES), 0);
foreach ($clients as $c) {
    $byStatus[$c['project_status']] = ($byStatus[$c['project_status']] ?? 0) + 1;
}
$unread = unread_count($admin);

$q = trim((string) ($_GET['q'] ?? ''));
$filter = (string) ($_GET['status'] ?? '');
$shown = array_values(array_filter($clients, static function ($c) use ($q, $filter) {
    return ($filter === '' || $c['project_status'] === $filter)
        && ($q === '' || mb_stripos($c['name'] . ' ' . $c['email'], $q) !== false);
}));

$action = 'admin.php' . ($tab === 'accueil' ? '' : '?tab=' . $tab . ($detail ? '&id=' . (int) $detail['id'] : ''));

function status_pill(string $s): string
{
    return '<span class="pill st-' . e($s) . '">' . e(PROJECT_STATUSES[$s] ?? $s) . '</span>';
}

page_header('Administration', $admin);
?>
<nav class="tabs" aria-label="Sections de l’administration">
  <a href="admin.php"<?= $tab === 'accueil' ? ' class="on" aria-current="page"' : '' ?>>Tableau de bord</a>
  <a href="admin.php?tab=clients"<?= in_array($tab, ['clients', 'client'], true) ? ' class="on" aria-current="page"' : '' ?>>Clients</a>
  <a href="admin.php?tab=tarifs"<?= $tab === 'tarifs' ? ' class="on" aria-current="page"' : '' ?>>Tarifs</a>
  <a href="messages.php">Messages<?= $unread > 0 ? ' <span class="badge">' . (int) $unread . '</span>' : '' ?></a>
</nav>
<?php if ($message): ?><div class="alert ok" role="status"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($tab === 'accueil'): ?>
<h1>Tableau de bord</h1>
<p class="lead">Bienvenue <?= e($admin['name']) ?>. Voici l’essentiel en un coup d’œil.</p>
<div class="stats">
  <a class="stat" href="admin.php?tab=clients"><b><?= count($clients) ?></b><span>Clients</span></a>
  <a class="stat" href="admin.php?tab=clients&amp;status=nouvelle"><b><?= (int) $byStatus['nouvelle'] ?></b><span>Nouvelles demandes</span></a>
  <a class="stat" href="messages.php"><b><?= (int) $unread ?></b><span>Messages non lus</span></a>
  <a class="stat" href="admin.php?tab=tarifs"><b><?= count($offers) ?></b><span>Tarifs publiés</span></a>
</div>
<h2>Avancement des projets</h2>
<div class="stats">
<?php foreach (PROJECT_STATUSES as $key => $label): ?>
  <a class="stat" href="admin.php?tab=clients&amp;status=<?= e($key) ?>"><b><?= (int) $byStatus[$key] ?></b><span><?= e($label) ?></span></a>
<?php endforeach; ?>
</div>
<?php if (!$offers): ?><div class="alert">Aucun tarif n’est encore publié : vos clients connectés ne verront rien. <a href="admin.php?tab=tarifs">Ajouter un tarif →</a></div><?php endif; ?>
<h2>Derniers clients</h2>
<?php if (!$clients): ?><p class="small">Aucun client pour le moment. Ils peuvent créer leur compte depuis la page de connexion.</p><?php else: ?>
<div class="card"><table>
  <?php foreach (array_slice($clients, 0, 5) as $c): ?>
  <tr><td><a href="admin.php?tab=client&amp;id=<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a><br><span class="small"><?= e($c['email']) ?></span></td><td><?= status_pill($c['project_status']) ?></td><td class="small"><?= e(substr((string) $c['created_at'], 0, 10)) ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<p class="small"><a href="dashboard.php">Voir l’espace tel que le voit un client →</a></p>

<?php elseif ($tab === 'clients'): ?>
<h1>Clients</h1>
<p class="lead">Les clients créent leur compte eux-mêmes. Cliquez sur un client pour gérer son projet.</p>
<form class="filters" method="get">
  <input type="hidden" name="tab" value="clients">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un nom ou un e-mail" maxlength="100" aria-label="Rechercher">
  <select name="status" aria-label="Filtrer par statut">
    <option value="">Tous les statuts</option>
    <?php foreach (PROJECT_STATUSES as $key => $label): ?><option value="<?= e($key) ?>"<?= $filter === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn ghost-dark" href="admin.php?export=clients">Exporter (CSV)</a>
</form>
<?php if (!$shown): ?><p class="small">Aucun client ne correspond.</p><?php else: ?>
<div class="cards">
<?php foreach ($shown as $c): ?>
  <a class="card client" href="admin.php?tab=client&amp;id=<?= (int) $c['id'] ?>">
    <h3><?= e($c['name']) ?></h3>
    <p class="small"><?= e($c['email']) ?></p>
    <p><?= status_pill($c['project_status']) ?> <?php if (!$c['is_active']): ?><span class="pill off">Compte désactivé</span><?php endif; ?></p>
    <p class="small">Inscrit le <?= e(substr((string) $c['created_at'], 0, 10)) ?></p>
  </a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php elseif ($tab === 'client'): ?>
<p class="small"><a href="admin.php?tab=clients">← Retour aux clients</a></p>
<h1><?= e($detail['name']) ?></h1>
<p class="lead"><?= e($detail['email']) ?> · inscrit le <?= e(substr((string) $detail['created_at'], 0, 10)) ?> · <?= $detail['is_active'] ? 'compte actif' : 'compte désactivé' ?></p>
<form class="card stack" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
  <label>Statut du projet
    <select name="project_status">
      <?php foreach (PROJECT_STATUSES as $key => $label): ?><option value="<?= e($key) ?>"<?= $detail['project_status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Notes internes (jamais visibles par le client)
    <textarea name="admin_notes" rows="6" maxlength="5000"><?= e($detail['admin_notes']) ?></textarea>
  </label>
  <button class="btn" name="action" value="save_client">Enregistrer</button>
</form>
<div class="row actions">
  <a class="btn" href="messages.php?client=<?= (int) $detail['id'] ?>">Ouvrir la conversation</a>
  <form method="post" action="<?= e($action) ?>" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
    <?php if ($detail['activated']): ?><button class="btn" name="action" value="toggle_client"><?= $detail['is_active'] ? 'Désactiver le compte' : 'Réactiver le compte' ?></button><?php endif; ?>
    <details class="confirm"><summary class="btn danger">Supprimer</summary><button class="btn danger" name="action" value="delete_client">Confirmer la suppression définitive</button></details>
  </form>
</div>

<?php else: ?>
<h1>Tarifs</h1>
<p class="lead">Ces tarifs sont visibles uniquement par les clients connectés.</p>
<div class="cards">
<?php foreach ($offers as $o): ?>
<form class="card stack" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
  <label>Titre<input name="title" required maxlength="120" value="<?= e($o['title']) ?>"></label>
  <label>Description<textarea name="description" maxlength="500" rows="2"><?= e($o['description']) ?></textarea></label>
  <label>Prix affiché<input name="price_label" required maxlength="80" value="<?= e($o['price_label']) ?>"></label>
  <label>Ordre<input type="number" name="sort_order" value="<?= (int) $o['sort_order'] ?>"></label>
  <div class="row"><button class="btn" name="action" value="save_offer">Enregistrer</button><details class="confirm"><summary class="btn danger">Supprimer</summary><button class="btn danger" name="action" value="delete_offer">Confirmer</button></details></div>
</form>
<?php endforeach; ?>
</div>
<details class="card" <?= $offers ? '' : 'open' ?>>
  <summary>Ajouter un tarif</summary>
  <form class="stack" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_offer"><input type="hidden" name="id" value="0">
    <label>Titre<input name="title" required maxlength="120"></label>
    <label>Description<textarea name="description" maxlength="500" rows="2"></textarea></label>
    <label>Prix affiché (ex. « À partir de … € »)<input name="price_label" required maxlength="80"></label>
    <label>Ordre<input type="number" name="sort_order" value="0"></label>
    <button class="btn" type="submit">Ajouter</button>
  </form>
</details>
<?php endif; ?>
<?php page_footer();
