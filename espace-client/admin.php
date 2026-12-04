<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$admin = require_login('admin');
$pdo = db();
ensure_crm_columns();

if (($_GET['export'] ?? '') === 'projets') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="projets-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Projet', 'Client', 'E-mail', 'Statut', 'Prix', 'Délai', 'Date'], ';');
    $safe = static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    foreach ($pdo->query('SELECT p.title, p.status, p.price, p.delay_label, p.created_at, u.name, u.email FROM projects p LEFT JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC') as $r) {
        fputcsv($out, [$safe($r['title']), $safe((string) $r['name']), $safe((string) $r['email']), PROJECT_STATUSES[$r['status']] ?? $r['status'],
            $r['price'] ?? '', $safe($r['delay_label']), substr((string) $r['created_at'], 0, 10)], ';');
    }
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save_project') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000);
        $delay = trim((string) ($_POST['delay_label'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'demande');
        $userId = (int) ($_POST['user_id'] ?? 0);
        $priceRaw = str_replace([' ', ','], ['', '.'], trim((string) ($_POST['price'] ?? '')));
        $price = $priceRaw === '' ? null : $priceRaw;
        if ($title === '' || mb_strlen($title) > 150 || mb_strlen($delay) > 80 || !isset(PROJECT_STATUSES[$status])) {
            $error = 'Titre obligatoire (150 caractères max.), délai limité à 80 caractères.';
        } elseif ($price !== null && (!is_numeric($price) || (float) $price < 0 || (float) $price > 9999999)) {
            $error = 'Prix invalide.';
        } else {
            $uid = $userId > 0 ? $userId : null;
            if ($id > 0) {
                $pdo->prepare('UPDATE projects SET user_id = ?, title = ?, description = ?, price = ?, delay_label = ?, status = ? WHERE id = ?')
                    ->execute([$uid, $title, $description, $price, $delay, $status, $id]);
                $message = 'Projet enregistré.';
            } else {
                $pdo->prepare('INSERT INTO projects (user_id, title, description, price, delay_label, status) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$uid, $title, $description, $price, $delay, $status]);
                $message = 'Projet ajouté.';
            }
        }
    } elseif ($action === 'set_status') {
        $status = (string) ($_POST['status'] ?? '');
        if (isset(PROJECT_STATUSES[$status])) {
            $pdo->prepare('UPDATE projects SET status = ? WHERE id = ?')->execute([$status, $id]);
            $message = 'Statut mis à jour : ' . PROJECT_STATUSES[$status] . '.';
        }
    } elseif ($action === 'delete_project') {
        $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
        $message = 'Projet supprimé.';
    } elseif ($action === 'save_client_notes') {
        $pdo->prepare("UPDATE users SET admin_notes = ? WHERE id = ? AND role = 'client'")
            ->execute([mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 5000), $id]);
        $message = 'Notes enregistrées.';
    } elseif ($action === 'toggle_client') {
        $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = 'client'")->execute([$id]);
        $message = 'Compte mis à jour.';
    } elseif ($action === 'delete_client') {
        $pdo->prepare('DELETE FROM projects WHERE user_id = ?')->execute([$id]);
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'client'")->execute([$id]);
        $message = 'Client supprimé.';
    } elseif ($action === 'save_offer') {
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
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([$id]);
        $message = 'Tarif supprimé.';
    }
}

$tab = in_array($_GET['tab'] ?? '', ['projets', 'projet', 'clients', 'client', 'tarifs'], true) ? $_GET['tab'] : 'accueil';
$itemId = (int) ($_GET['id'] ?? 0);

$clients = $pdo->query("SELECT id, name, email, is_active, created_at FROM users WHERE role = 'client' ORDER BY name")->fetchAll();
$clientNames = array_column($clients, 'name', 'id');
$projects = $pdo->query('SELECT p.*, u.name AS client_name, u.email AS client_email FROM projects p LEFT JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC')->fetchAll();
$offers = $pdo->query('SELECT id, title, description, price_label, sort_order FROM offers ORDER BY sort_order, id')->fetchAll();
$unread = unread_count($admin);

$count = array_fill_keys(array_keys(PROJECT_STATUSES), 0);
$revenue = 0.0;
foreach ($projects as $p) {
    $count[$p['status']] = ($count[$p['status']] ?? 0) + 1;
    if (in_array($p['status'], ['accepte', 'encours', 'termine'], true) && $p['price'] !== null) {
        $revenue += (float) $p['price'];
    }
}

$project = null;
$client = null;
if ($tab === 'projet' && $itemId > 0) {
    foreach ($projects as $p) {
        if ((int) $p['id'] === $itemId) {
            $project = $p;
        }
    }
}
if ($tab === 'client') {
    $stmt = $pdo->prepare("SELECT id, name, email, is_active, admin_notes, created_at, password_hash IS NOT NULL AS activated FROM users WHERE id = ? AND role = 'client'");
    $stmt->execute([$itemId]);
    $client = $stmt->fetch() ?: null;
    if (!$client) {
        $tab = 'clients';
    }
}

$filter = (string) ($_GET['status'] ?? '');
$shown = array_values(array_filter($projects, static fn ($p) => $filter === '' || $p['status'] === $filter));

$self = 'admin.php' . ($tab === 'accueil' ? '' : '?tab=' . $tab . ($itemId > 0 && in_array($tab, ['projet', 'client'], true) ? '&id=' . $itemId : ''));

function pill(string $s): string
{
    return '<span class="pill st-' . e($s) . '">' . e(PROJECT_STATUSES[$s] ?? $s) . '</span>';
}

function status_buttons(array $p, string $self): string
{
    $html = '<form method="post" action="' . e($self) . '" class="row quick">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $p['id'] . '"><input type="hidden" name="action" value="set_status">';
    foreach (['accepte' => 'Accepter', 'refuse' => 'Refuser'] as $key => $label) {
        $html .= '<button class="btn' . ($key === 'refuse' ? ' danger' : '') . '" name="status" value="' . $key . '">' . $label . '</button>';
    }
    return $html . '</form>';
}

function confirm_delete(string $action, int $id, string $self, string $label = 'Supprimer'): string
{
    return '<form method="post" action="' . e($self) . '" class="row">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">'
        . '<details class="confirm"><summary class="btn danger">' . e($label) . '</summary><button class="btn danger" name="action" value="' . e($action) . '">Confirmer la suppression</button></details></form>';
}

page_header('Administration', $admin);
$on = static fn (array $tabs): string => in_array($tab, $tabs, true) ? ' class="on" aria-current="page"' : '';
?>
<nav class="tabs" aria-label="Sections de l’administration">
  <a href="admin.php"<?= $on(['accueil']) ?>>Tableau de bord</a>
  <a href="admin.php?tab=projets"<?= $on(['projets', 'projet']) ?>>Projets</a>
  <a href="admin.php?tab=clients"<?= $on(['clients', 'client']) ?>>Clients</a>
  <a href="admin.php?tab=tarifs"<?= $on(['tarifs']) ?>>Tarifs</a>
  <a href="messages.php">Messages<?= $unread > 0 ? ' <span class="badge">' . (int) $unread . '</span>' : '' ?></a>
</nav>
<?php if ($message): ?><div class="alert ok" role="status"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($tab === 'accueil'): ?>
<h1>Tableau de bord</h1>
<div class="stats">
  <a class="stat" href="admin.php?tab=projets&amp;status=demande"><b><?= (int) $count['demande'] ?></b><span>À traiter</span></a>
  <a class="stat" href="admin.php?tab=projets&amp;status=accepte"><b><?= (int) $count['accepte'] + (int) $count['encours'] ?></b><span>Acceptés / en cours</span></a>
  <a class="stat" href="admin.php?tab=projets&amp;status=termine"><b><?= (int) $count['termine'] ?></b><span>Terminés</span></a>
  <a class="stat" href="admin.php?tab=projets&amp;status=refuse"><b><?= (int) $count['refuse'] ?></b><span>Refusés</span></a>
  <div class="stat"><b><?= e(money((string) $revenue)) ?></b><span>Total des projets acceptés</span></div>
</div>
<?php $todo = array_values(array_filter($projects, static fn ($p) => $p['status'] === 'demande')); ?>
<?php if ($todo): ?>
<h2>Demandes à traiter (<?= count($todo) ?>)</h2>
<?php $pg = paginate($todo, 'page'); ?>
<div class="cards">
<?php foreach ($pg['items'] as $p): ?>
  <div class="card client">
    <h3><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a></h3>
    <p class="small"><?= e($p['client_name'] ?? 'Client non renseigné') ?> · <?= e(substr((string) $p['created_at'], 0, 10)) ?></p>
    <?php if ($p['description']): ?><p><?= e(mb_substr($p['description'], 0, 160)) ?></p><?php endif; ?>
    <p class="small">Prix : <?= e(money($p['price'])) ?> · Délai : <?= e($p['delay_label'] ?: '—') ?></p>
    <?= status_buttons($p, $self . ($pg['page'] > 1 ? '?page=' . $pg['page'] : '')) ?>
  </div>
<?php endforeach; ?>
</div>
<?= pager($pg, 'admin.php?') ?>
<?php endif; ?>

<?php elseif ($tab === 'projets'): ?>
<h1>Projets</h1>
<form class="filters" method="get">
  <input type="hidden" name="tab" value="projets">
  <select name="status" aria-label="Filtrer par statut">
    <option value="">Tous les statuts</option>
    <?php foreach (PROJECT_STATUSES as $key => $label): ?><option value="<?= e($key) ?>"<?= $filter === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn ghost-dark" href="admin.php?export=projets">Exporter (CSV)</a>
  <a class="btn" href="admin.php?tab=projet">Ajouter un projet</a>
</form>
<?php if (!$shown): ?><p class="small">Aucun projet.</p><?php else: ?>
<?php $pg = paginate($shown, 'page'); ?>
<div class="card"><table class="projects">
  <tr><th>Projet</th><th>Client</th><th>Statut</th><th>Prix</th><th>Délai</th></tr>
  <?php foreach ($pg['items'] as $p): ?>
  <tr>
    <td><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a></td>
    <td><?= e($p['client_name'] ?? '—') ?></td>
    <td><?= pill($p['status']) ?></td>
    <td><?= e(money($p['price'])) ?></td>
    <td><?= e($p['delay_label'] ?: '—') ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?= pager($pg, 'admin.php?tab=projets&status=' . urlencode($filter) . '&') ?>
<?php endif; ?>

<?php elseif ($tab === 'projet'): ?>
<p class="small"><a href="admin.php?tab=projets">← Retour aux projets</a></p>
<h1><?= $project ? 'Modifier le projet' : 'Nouveau projet' ?></h1>
<form class="card stack" method="post" action="<?= e($self) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($project['id'] ?? 0) ?>">
  <label>Titre<input name="title" required maxlength="150" value="<?= e($project['title'] ?? '') ?>"></label>
  <label>Client
    <select name="user_id">
      <option value="0">Non renseigné</option>
      <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) ($project['user_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['email']) ?>)</option><?php endforeach; ?>
    </select>
  </label>
  <label>Demande / description<textarea name="description" rows="5" maxlength="3000"><?= e($project['description'] ?? '') ?></textarea></label>
  <label>Prix (€)<input name="price" inputmode="decimal" maxlength="12" value="<?= e($project['price'] ?? '') ?>" placeholder="ex. 1200"></label>
  <label>Délai<input name="delay_label" maxlength="80" value="<?= e($project['delay_label'] ?? '') ?>" placeholder="ex. 3 semaines"></label>
  <label>Statut
    <select name="status">
      <?php foreach (PROJECT_STATUSES as $key => $label): ?><option value="<?= e($key) ?>"<?= ($project['status'] ?? 'demande') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <button class="btn" name="action" value="save_project">Enregistrer</button>
</form>
<?php if ($project): ?><div class="actions"><?= confirm_delete('delete_project', (int) $project['id'], 'admin.php?tab=projets', 'Supprimer ce projet') ?></div><?php endif; ?>

<?php elseif ($tab === 'clients'): ?>
<h1>Clients</h1>
<?php if (!$clients): ?><p class="small">Aucun client.</p><?php else: ?>
<div class="card"><table>
  <tr><th>Nom</th><th>E-mail</th><th>Projets</th></tr>
  <?php foreach ($clients as $c): ?>
  <tr>
    <td><a href="admin.php?tab=client&amp;id=<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a><?= $c['is_active'] ? '' : ' <span class="pill off">Désactivé</span>' ?></td>
    <td class="small"><?= e($c['email']) ?></td>
    <td><?= count(array_filter($projects, static fn ($p) => (int) $p['user_id'] === (int) $c['id'])) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>

<?php elseif ($tab === 'client'): ?>
<p class="small"><a href="admin.php?tab=clients">← Retour aux clients</a></p>
<h1><?= e($client['name']) ?></h1>
<p class="lead"><?= e($client['email']) ?> · inscrit le <?= e(substr((string) $client['created_at'], 0, 10)) ?></p>
<h2>Projets</h2>
<?php $mine = array_filter($projects, static fn ($p) => (int) $p['user_id'] === (int) $client['id']); ?>
<?php if (!$mine): ?><p class="small">Aucun projet.</p><?php else: ?>
<div class="card"><table class="projects">
  <?php foreach ($mine as $p): ?>
  <tr><td><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a></td><td><?= pill($p['status']) ?></td><td><?= e(money($p['price'])) ?></td><td><?= e($p['delay_label'] ?: '—') ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<form class="card stack" method="post" action="<?= e($self) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $client['id'] ?>">
  <label>Notes internes (non visibles par le client)<textarea name="admin_notes" rows="5" maxlength="5000"><?= e($client['admin_notes']) ?></textarea></label>
  <button class="btn" name="action" value="save_client_notes">Enregistrer</button>
</form>
<div class="row actions">
  <a class="btn" href="messages.php?client=<?= (int) $client['id'] ?>">Ouvrir la conversation</a>
  <form method="post" action="<?= e($self) ?>" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $client['id'] ?>">
    <?php if ($client['activated']): ?><button class="btn" name="action" value="toggle_client"><?= $client['is_active'] ? 'Désactiver le compte' : 'Réactiver le compte' ?></button><?php endif; ?>
  </form>
  <?= confirm_delete('delete_client', (int) $client['id'], $self, 'Supprimer le client') ?>
</div>

<?php else: ?>
<h1>Tarifs</h1>
<p class="lead">Tarifs visibles uniquement par les clients connectés.</p>
<div class="cards">
<?php foreach ($offers as $o): ?>
<div class="card">
  <form class="stack" method="post" action="<?= e($self) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
    <label>Titre<input name="title" required maxlength="120" value="<?= e($o['title']) ?>"></label>
    <label>Description<textarea name="description" maxlength="500" rows="2"><?= e($o['description']) ?></textarea></label>
    <label>Prix affiché<input name="price_label" required maxlength="80" value="<?= e($o['price_label']) ?>"></label>
    <label>Ordre<input type="number" name="sort_order" value="<?= (int) $o['sort_order'] ?>"></label>
    <button class="btn" name="action" value="save_offer">Enregistrer</button>
  </form>
  <?= confirm_delete('delete_offer', (int) $o['id'], $self) ?>
</div>
<?php endforeach; ?>
</div>
<details class="card" <?= $offers ? '' : 'open' ?>>
  <summary>Ajouter un tarif</summary>
  <form class="stack" method="post" action="<?= e($self) ?>">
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
