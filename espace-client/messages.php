<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';
if (!$isAdmin && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $projectId = (int) ($_GET['projet'] ?? 0);
    redirect($projectId > 0 ? 'dashboard.php?projet=' . $projectId . '#messages' : 'dashboard.php?conversation=general');
}
ensure_messages_table();
ensure_reviews_table();
ensure_crm_columns();
$pdo = db();
$error = '';
$reviewPayment = 'unpaid';
if (!$isAdmin && $user['real_role'] === 'client') {
    ensure_offers_schema();
    $reviewPayment = review_payment_status((int) $user['id']);
}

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
    if (!$isAdmin && $action === 'review') {
        $rv = (int) ($_POST['rating'] ?? 0);
        $rb = trim((string) ($_POST['body'] ?? ''));
        if ($reviewPayment !== 'paid') {
            $error = $reviewPayment === 'unavailable'
                ? 'La vérification de votre paiement est momentanément indisponible. Réessayez plus tard.'
                : 'Un paiement réel confirmé est nécessaire pour laisser un avis.';
        } elseif ($rv < 1 || $rv > 5 || $rb === '' || mb_strlen($rb) > 1000) {
            $error = 'Merci de choisir une note de 1 à 5 et d’écrire un commentaire (1000 caractères maximum).';
        } elseif ((int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE user_id = ' . (int) $user['id'] . " AND status = 'attente'")->fetchColumn() >= 3) {
            $error = 'Vous avez déjà plusieurs avis en attente de validation.';
        } else {
            $pdo->prepare('INSERT INTO reviews (user_id, rating, body) VALUES (?, ?, ?)')->execute([$user['id'], $rv, $rb]);
            log_activity((int) $user['id'], 'message', 'Avis');
            notify_admin('Nouvel avis à valider', $user['name'] . ' a laissé un avis (' . $rv . "/5) :\n\n" . mb_substr($rb, 0, 500));
            redirect('messages.php?avis_envoye=1#avis');
        }
    }
    $body = trim((string) ($_POST['body'] ?? ''));
    if ($action === 'review') {
        // l'erreur de l'avis est déjà définie
    } elseif ($clientId <= 0) {
        $error = 'Client introuvable.';
    } elseif ($body === '' || mb_strlen($body) > 3000) {
        $error = 'Le message doit contenir entre 1 et 3000 caractères.';
    } else {
        if ($project) {
            $pdo->beginTransaction();
            $locked = $pdo->prepare('SELECT id FROM projects WHERE id = ? AND user_id = ? FOR UPDATE');
            $locked->execute([$projectId, $clientId]);
            if (!$locked->fetch()) {
                $pdo->rollBack();
                http_response_code(404);
                exit('Projet introuvable.');
            }
        }
        $pdo->prepare('INSERT INTO messages (user_id, project_id, sender, body, rating) VALUES (?, ?, ?, ?, ?)')
            ->execute([$clientId, $project ? $projectId : null, $isAdmin ? 'admin' : 'client', $body, null]);
        if ($project) {
            $pdo->commit();
        }
        if (!$isAdmin) {
            log_activity((int) $user['id'], 'message');
            notify_admin('Nouveau message de ' . $user['name'], $user['name'] . ' (' . $user['email'] . ') vous a écrit'
                . ($project ? ' au sujet du projet « ' . $project['title'] . ' »' : '') . " :\n\n" . mb_substr($body, 0, 500));
        } elseif (!notify_client($clientId, 'message', $project ? 'dashboard.php?projet=' . $projectId . '#messages' : 'dashboard.php?conversation=general#messages')) {
            $_SESSION['message_mail_warning'] = true;
        }
        $params = [];
        if ($isAdmin) {
            $params['client'] = $clientId;
        }
        if ($project) {
            $params['projet'] = $projectId;
        }
        redirect('messages.php' . ($params ? '?' . http_build_query($params) : '') . '#bas');
    }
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
    <div class="msg-head"><div><h1>Messages et avis</h1><p class="small">Répondez à vos clients et choisissez quels avis sont publiés sur le site public.</p></div></div>

    <section class="panel" aria-labelledby="h-conv">
      <h2 id="h-conv">Conversations <?php if ($totalUnread > 0): ?><span class="badge"><?= $totalUnread ?> non lu(s)</span><?php endif; ?></h2>
      <div class="convos">
      <?php foreach ($rows as $r): ?>
        <a class="card convo" href="messages.php?client=<?= (int) $r['id'] ?>">
          <span class="row"><strong><?= e($r['name']) ?></strong>
            <?php if ((int) $r['unread'] > 0): ?><span class="badge"><?= (int) $r['unread'] ?> nouveau(x)</span><?php endif; ?></span>
          <span class="small"><?= e($r['email']) ?> · <?= $r['last_at'] ? 'dernier message : ' . e($r['last_at']) : 'aucun message' ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><p class="empty-box">Aucune conversation pour le moment. Les messages de vos clients apparaîtront ici, avec la possibilité de leur répondre.</p><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="avis" aria-labelledby="h-avis">
      <h2 id="h-avis">Avis des clients <?php if (($counts['attente'] ?? 0) > 0): ?><span class="badge"><?= (int) $counts['attente'] ?> à valider</span><?php endif; ?></h2>
      <p class="small">Un avis publié apparaît dans la section « Avis » du site public, signé du prénom du client uniquement.</p>
      <nav class="filters" aria-label="Filtrer les avis">
        <?php foreach (REVIEW_STATUSES + ['tous' => 'Tous'] as $k => $label): ?>
          <a href="messages.php?avis=<?= e($k) ?>#avis"<?= $filter === $k ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?><?= $k !== 'tous' ? ' (' . (int) ($counts[$k] ?? 0) . ')' : '' ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="convos">
      <?php foreach ($reviews as $v): ?>
        <div class="card review">
          <span class="row"><strong><?= e($v['name']) ?></strong><span class="stars"><?= str_repeat('★', (int) $v['rating']) . str_repeat('☆', 5 - (int) $v['rating']) ?></span></span>
          <p><?= nl2br(e($v['body'])) ?></p>
          <span class="small"><span class="pill rv-<?= e($v['status']) ?>"><?= e(REVIEW_STATUSES[$v['status']]) ?></span> · <?= e($v['created_at']) ?> · <a href="messages.php?client=<?= (int) $v['user_id'] ?>">Répondre au client</a></span>
          <form method="post" class="row actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><input type="hidden" name="filter" value="<?= e($filter) ?>">
            <?php if ($v['status'] !== 'publie'): ?><button class="btn" name="action" value="review_publie">Valider et publier</button><?php endif; ?>
            <?php if ($v['status'] !== 'refuse'): ?><button class="btn ghost-dark" name="action" value="review_refuse">Ne pas publier</button><?php endif; ?>
            <details class="confirm"><summary class="btn danger">Supprimer</summary><button class="btn danger" name="action" value="review_delete">Confirmer la suppression</button></details>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><p class="empty-box">Aucun avis dans cette catégorie. Les avis laissés par vos clients arriveront ici pour que vous les validiez avant publication.</p><?php endif; ?>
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

if (!$isAdmin && !$project) {
    $myReviews = $pdo->prepare('SELECT rating, body, status, created_at FROM reviews WHERE user_id = ? ORDER BY created_at DESC');
    $myReviews->execute([$clientId]);
    $myReviews = $myReviews->fetchAll();
}
?>
<?php if ($isAdmin): ?>
  <div class="msg-head"><div><h1><?= e($client['name']) ?></h1><p class="small"><?= e($client['email']) ?></p></div>
    <span><a class="btn ghost" href="messages.php">← Tous les messages</a> <a class="btn ghost" href="admin.php?tab=client&amp;id=<?= (int) $clientId ?>">Fiche client</a></span></div>
<?php else: ?>
  <div class="msg-head" data-i18n><div><h1>Messages et avis</h1><p class="small">Échangez avec DUC DEV au sujet de chacun de vos projets.</p></div></div>
<?php endif; ?>

<section class="panel" aria-labelledby="h-list">
  <h2 id="h-list" data-i18n>Vos conversations</h2>
  <div class="convos">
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
<?php if ($error && ($_POST['action'] ?? '') !== 'review'): ?><div class="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
<form method="post" class="stack wide reply">
  <?= csrf_field() ?>
  <label data-i18n><?= $isAdmin ? 'Votre réponse' : 'Votre message' ?>
    <textarea name="body" rows="4" maxlength="3000" required><?= $error && ($_POST['action'] ?? '') !== 'review' ? e((string) ($_POST['body'] ?? '')) : '' ?></textarea></label>
  <button class="btn" type="submit" data-i18n><?= $isAdmin ? 'Répondre' : 'Envoyer' ?></button>
</form>
</section>

<?php if (!$isAdmin && !$project): ?>
<section class="panel" id="avis" aria-labelledby="h-avis">
  <h2 id="h-avis" data-i18n>Laisser un avis</h2>
  <p class="small" data-i18n>Après validation, votre avis pourra être publié sur le site, signé de votre prénom uniquement.</p>
  <?php if (isset($_GET['avis_envoye'])): ?><div class="alert ok" role="status" data-i18n>Merci ! Votre avis a été envoyé. Il sera publié après validation.</div><?php endif; ?>
  <?php if ($error && ($_POST['action'] ?? '') === 'review'): ?><div class="alert" role="alert" data-i18n><?= e($error) ?></div><?php endif; ?>
  <?php if ($reviewPayment === 'paid'): ?>
  <form method="post" class="stack wide">
    <?= csrf_field() ?><input type="hidden" name="action" value="review">
    <fieldset class="rating-field">
      <legend data-i18n>Votre note (obligatoire)</legend>
      <div class="rating-stars">
        <?php for ($rating = 5; $rating >= 1; $rating--): ?>
          <input type="radio" id="rating-<?= $rating ?>" name="rating" value="<?= $rating ?>" required<?= (int) ($_POST['rating'] ?? 0) === $rating && ($_POST['action'] ?? '') === 'review' ? ' checked' : '' ?>>
          <label for="rating-<?= $rating ?>" aria-label="<?= $rating ?> étoile<?= $rating > 1 ? 's' : '' ?> sur 5" data-i18n-rating="<?= $rating ?>">★</label>
        <?php endfor; ?>
      </div>
    </fieldset>
    <label data-i18n>Votre avis<textarea name="body" rows="4" maxlength="1000" required><?= ($_POST['action'] ?? '') === 'review' ? e((string) ($_POST['body'] ?? '')) : '' ?></textarea></label>
    <button class="btn" type="submit" data-i18n>Envoyer mon avis</button>
  </form>
  <?php elseif (!$error || ($_POST['action'] ?? '') !== 'review'): ?>
    <p class="small" data-i18n><?= $reviewPayment === 'unavailable' ? 'La vérification de votre paiement est momentanément indisponible. Réessayez plus tard.' : 'Vous pourrez laisser un avis après un paiement réel confirmé.' ?></p>
  <?php endif; ?>
  <?php foreach ($myReviews as $v): ?>
    <div class="card review">
      <span class="row"><span class="stars"><?= str_repeat('★', (int) $v['rating']) . str_repeat('☆', 5 - (int) $v['rating']) ?></span><span class="pill rv-<?= e($v['status']) ?>" data-i18n><?= e(REVIEW_STATUSES[$v['status']]) ?></span></span>
      <p><?= nl2br(e($v['body'])) ?></p><span class="small"><?= e($v['created_at']) ?></span>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<?php page_footer();