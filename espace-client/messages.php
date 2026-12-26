<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/bootstrap.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';
if (!$isAdmin && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $projectId = (int) ($_GET['projet'] ?? 0);
    redirect($projectId > 0 ? 'dashboard.php?projet=' . $projectId . '#projet-' . $projectId : 'dashboard.php?conversation=general');
}
ensure_messages_table();
ensure_reviews_table();
ensure_crm_columns();
$pdo = db();
$clientId = $isAdmin ? (int) ($_GET['client'] ?? 0) : (int) $user['id'];
$projectId = (int) ($_GET['projet'] ?? 0);
$client = $user;
if ($isAdmin && $clientId > 0) {
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ? AND role IN ('client', 'admin')");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    if (!$client) {
        http_response_code(404);
        exit('Client introuvable.');
    }
}
$project = null;
if (isset($_GET['projet'])) {
    $stmt = $pdo->prepare('SELECT id, title FROM projects WHERE id = ? AND user_id = ?');
    $stmt->execute([$projectId, $clientId]);
    $project = $stmt->fetch();
    if (!$project) {
        http_response_code(404);
        exit('Projet introuvable.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = (string) ($_POST['action'] ?? '');
    if ($isAdmin && in_array($action, ['review_publie', 'review_refuse', 'review_attente'], true)) {
        $pdo->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([substr($action, 7), (int) ($_POST['id'] ?? 0)]);
        redirect('messages.php?avis=' . urlencode((string) ($_POST['filter'] ?? 'attente')) . '#avis');
    }
    if ($isAdmin && $action === 'review_delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        redirect('messages.php?avis=' . urlencode((string) ($_POST['filter'] ?? 'attente')) . '#avis');
    }
    http_response_code(410);
    exit('La messagerie client n’est plus disponible. Contactez le client par e-mail.');
}

page_header('Messages', $user);
if ($isAdmin && !empty($_SESSION['message_mail_warning'])) {
    unset($_SESSION['message_mail_warning']);
    echo '<p class="alert" role="alert">Votre réponse est enregistrée, mais la notification e-mail n’a pas pu être envoyée. Prévenez le client autrement.</p>';
}
if ($isAdmin && $clientId === 0) {
    $rows = $pdo->query("SELECT u.id, u.name, u.email,
            (SELECT COUNT(*) FROM messages m WHERE m.user_id = u.id AND m.sender = 'client' AND m.read_at IS NULL) AS unread,
            (SELECT MAX(m.created_at) FROM messages m WHERE m.user_id = u.id) AS last_at
        FROM users u WHERE (u.role = 'client' AND u.password_hash IS NOT NULL)
            OR (u.role = 'admin' AND (EXISTS (SELECT 1 FROM projects p WHERE p.user_id = u.id) OR EXISTS (SELECT 1 FROM messages m WHERE m.user_id = u.id)))
        ORDER BY unread DESC, last_at DESC, u.name")->fetchAll();
    $totalUnread = array_sum(array_map(static fn ($r) => (int) $r['unread'], $rows));
    $counts = $pdo->query('SELECT status, COUNT(*) FROM reviews GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $filter = (string) ($_GET['avis'] ?? 'attente');
    if (!isset(REVIEW_STATUSES[$filter]) && $filter !== 'tous') {
        $filter = 'attente';
    }
    $sql = 'SELECT r.id, r.user_id, r.rating, r.body, r.status, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id'
        . ($filter === 'tous' ? '' : ' WHERE r.status = ' . $pdo->quote($filter)) . ' ORDER BY r.created_at DESC LIMIT 100';
    $reviews = $pdo->query($sql)->fetchAll();
    ?>
    <div class="msg-head"><div><h1>Messages et avis</h1><p class="small">Consultez les messages conservés et choisissez quels avis sont publiés. Pour répondre, contactez le client par e-mail.</p></div></div>

    <section class="panel" aria-labelledby="h-conversations">
      <h2 id="h-conversations">Conversations <?php if ($totalUnread > 0): ?><span class="badge"><?= $totalUnread ?> non lu(s)</span><?php endif; ?></h2>
      <div class="admin-message-grid">
      <?php foreach ($rows as $r): ?>
        <a class="project-card admin-conversation-card" href="messages.php?client=<?= (int) $r['id'] ?>">
          <strong><?= e($r['name']) ?></strong>
          <?php if ((int) $r['unread'] > 0): ?><span class="badge"><?= (int) $r['unread'] ?> nouveau(x)</span><?php endif; ?>
          <span class="small"><?= e($r['email']) ?> · <?= $r['last_at'] ? 'dernier message : ' . e($r['last_at']) : 'aucun message' ?></span>
          <span class="project-card-toggle">Voir les conversations</span>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><p class="empty-box">Aucune conversation pour le moment. Les précisions envoyées par vos clients apparaîtront ici.</p><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="avis" aria-labelledby="h-avis">
      <h2 id="h-avis">Avis des clients <?php if (($counts['attente'] ?? 0) > 0): ?><span class="badge"><?= (int) $counts['attente'] ?> à valider</span><?php endif; ?></h2>
      <p class="small">Les avis validés sont accessibles dans le flux public, signés du prénom du client uniquement. Ils ne sont pas affichés sur la page d’accueil.</p>
      <nav class="filters admin-review-filters" aria-label="Filtrer les avis">
        <?php foreach (REVIEW_STATUSES + ['tous' => 'Tous'] as $k => $label): ?>
          <a href="messages.php?avis=<?= e($k) ?>#avis"<?= $filter === $k ? ' class="on" aria-current="page"' : '' ?>><span><?= e($label) ?></span><?php if ($k !== 'tous'): ?><span class="admin-review-filter-count"><?= (int) ($counts[$k] ?? 0) ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="admin-message-grid">
      <?php foreach ($reviews as $v): ?>
        <details class="project-card admin-review-card">
          <summary class="project-card-summary">
            <strong class="project-card-title"><?= e($v['name']) ?></strong>
            <span class="stars" aria-label="Note <?= (int) $v['rating'] ?> sur 5"><?= str_repeat('★', (int) $v['rating']) . str_repeat('☆', 5 - (int) $v['rating']) ?></span>
            <span class="pill rv-<?= e($v['status']) ?>"><?= e(REVIEW_STATUSES[$v['status']]) ?></span>
            <span class="project-card-date">Le <time datetime="<?= e(substr((string) $v['created_at'], 0, 10)) ?>"><?= e((new DateTimeImmutable((string) $v['created_at']))->format('d/m/Y')) ?></time></span>
            <span class="project-card-toggle">Lire l’avis</span>
          </summary>
          <div class="project-card-content review">
          <p><?= nl2br(e($v['body'])) ?></p>
          <p class="small"><a href="messages.php?client=<?= (int) $v['user_id'] ?>">Voir la conversation</a></p>
          <form method="post" class="row actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><input type="hidden" name="filter" value="<?= e($filter) ?>">
            <?php if ($v['status'] !== 'publie'): ?><button class="btn" name="action" value="review_publie">Valider et publier</button><?php endif; ?>
            <?php if ($v['status'] !== 'refuse'): ?><button class="btn ghost-dark" name="action" value="review_refuse">Ne pas publier</button><?php endif; ?>
            <details class="confirm"><summary class="btn danger">Supprimer</summary><button class="btn danger" name="action" value="review_delete">Confirmer la suppression</button></details>
          </form>
          </div>
        </details>
      <?php endforeach; ?>
      <?php if (!$reviews): ?>
        <p class="empty-box admin-review-empty">
          <svg class="admin-review-empty-border" aria-hidden="true" focusable="false">
            <defs><linearGradient id="review-empty-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#f49db4"/><stop offset="25%" stop-color="#f6cf83"/><stop offset="50%" stop-color="#b4deaa"/><stop offset="75%" stop-color="#96cdec"/><stop offset="100%" stop-color="#c0aff2"/>
            </linearGradient></defs>
            <rect x="1" y="1" rx="12" fill="none" stroke="url(#review-empty-gradient)" stroke-width="2" stroke-dasharray="6 4"/>
          </svg>
          Aucun avis dans cette catégorie. Les avis laissés par vos clients arriveront ici pour que vous les validiez avant publication.
        </p>
      <?php endif; ?>
      </div>
    </section>
    <?php
    page_footer();
    exit;
}

$scope = $project ? 'project_id = ?' : 'project_id IS NULL';
$scopeParams = $project ? [$clientId, $projectId] : [$clientId];
$mark = $pdo->prepare('UPDATE messages SET read_at = NOW() WHERE user_id = ? AND ' . $scope . ' AND sender = ? AND read_at IS NULL');
$mark->execute(array_merge($scopeParams, [$isAdmin ? 'client' : 'admin']));

$stmt = $pdo->prepare('SELECT sender, body, rating, created_at FROM messages WHERE user_id = ? AND ' . $scope . ' ORDER BY created_at, id');
$stmt->execute($scopeParams);
$thread = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT p.id, p.title,
    (SELECT COUNT(*) FROM messages m WHERE m.user_id = p.user_id AND m.project_id = p.id AND m.sender = ? AND m.read_at IS NULL) AS unread
    FROM projects p WHERE p.user_id = ? ORDER BY p.created_at DESC, p.id DESC');
$stmt->execute([$isAdmin ? 'client' : 'admin', $clientId]);
$projectConversations = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE user_id = ? AND project_id IS NULL AND sender = ? AND read_at IS NULL');
$stmt->execute([$clientId, $isAdmin ? 'client' : 'admin']);
$generalUnread = (int) $stmt->fetchColumn();
$baseConversation = 'messages.php' . ($isAdmin ? '?client=' . $clientId : '');
$projectSeparator = $isAdmin ? '&' : '?';

?>
<?php if ($isAdmin): ?>
  <div class="msg-head"><div><h1><?= e($client['name']) ?></h1><p class="small"><?= e($client['email']) ?></p></div>
    <span><a class="btn ghost" href="messages.php">← Tous les messages</a> <a class="btn ghost" href="admin.php?tab=client&amp;id=<?= (int) $clientId ?>">Fiche client</a></span></div>
<?php else: ?>
  <div class="msg-head" data-i18n><div><h1>Messages et avis</h1><p class="small">Échangez avec DUC DEV au sujet de chacun de vos projets.</p></div></div>
<?php endif; ?>

<section class="panel" aria-labelledby="h-list">
  <h2 id="h-list" data-i18n>Vos conversations</h2>
  <div class="convos admin-thread-links">
    <a class="card convo" href="<?= e($baseConversation) ?>"><span><span data-i18n>Conversation générale</span><?php if ($generalUnread): ?> · <?= $generalUnread ?> <span data-i18n>non lu(s)</span><?php endif; ?></span></a>
    <?php foreach ($projectConversations as $conversation): ?>
    <a class="card convo" href="<?= e($baseConversation . $projectSeparator . 'projet=' . (int) $conversation['id']) ?>">
      <span><span data-i18n>Projet :</span> <?= e($conversation['title']) ?><?php if ((int) $conversation['unread']): ?> · <?= (int) $conversation['unread'] ?> <span data-i18n>non lu(s)</span><?php endif; ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel" aria-labelledby="h-conv">
<h2 id="h-conv"><?php if ($project): ?><span data-i18n>Projet :</span> <?= e($project['title']) ?><?php else: ?><span data-i18n>Conversation générale</span><?php endif; ?></h2>
<?php if ($project): ?><p class="small"><a href="<?= $isAdmin ? 'admin.php?tab=projet&amp;id=' : 'dashboard.php?projet=' ?><?= $projectId ?>" data-i18n>Voir le projet et ses précisions</a></p><?php endif; ?>
<div class="thread">
<?php foreach ($thread as $m): $mine = ($m['sender'] === 'admin') === $isAdmin; ?>
  <div class="bubble <?= $mine ? 'mine' : 'theirs' ?>">
    <?php if ($m['rating'] !== null): ?><div class="stars" aria-label="Note <?= (int) $m['rating'] ?> sur 5" data-i18n-rating="<?= (int) $m['rating'] ?>" data-i18n-rating-kind="score"><?= str_repeat('★', (int) $m['rating']) . str_repeat('☆', 5 - (int) $m['rating']) ?></div><?php endif; ?>
    <p><?= nl2br(e($m['body'])) ?></p>
    <span class="small"><?= $m['sender'] === 'admin' ? 'DUC DEV' : e($client['name']) ?> · <?= e($m['created_at']) ?></span>
  </div>
<?php endforeach; ?>
<?php if (!$thread): ?><p class="empty" data-i18n>Aucun message pour l’instant.</p><?php endif; ?>
</div>

<span id="bas"></span>
<p class="small">La messagerie n’est plus affichée aux clients. Contactez-les par e-mail.</p>
<p><a class="btn" href="mailto:<?= e($client['email']) ?>">Contacter le client par e-mail</a></p>
</section>

<?php page_footer();
