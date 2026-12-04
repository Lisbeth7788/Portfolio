<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';
ensure_messages_table();
$pdo = db();
$error = '';

$clientId = $isAdmin ? (int) ($_GET['client'] ?? 0) : (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    if ($isAdmin) {
        $clientId = (int) ($_POST['client'] ?? 0);
    }
    $body = trim((string) ($_POST['body'] ?? ''));
    $rating = (int) ($_POST['rating'] ?? 0);
    $target = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'client'");
    $target->execute([$clientId]);
    if (!$target->fetch()) {
        $error = 'Client introuvable.';
    } elseif ($body === '' || mb_strlen($body) > 3000) {
        $error = 'Le message doit contenir entre 1 et 3000 caractères.';
    } else {
        $pdo->prepare('INSERT INTO messages (user_id, sender, body, rating) VALUES (?, ?, ?, ?)')
            ->execute([$clientId, $isAdmin ? 'admin' : 'client', $body, (!$isAdmin && $rating >= 1 && $rating <= 5) ? $rating : null]);
        if (!$isAdmin) {
            log_activity((int) $user['id'], 'message');
            notify_admin('Nouveau message de ' . $user['name'], $user['name'] . ' (' . $user['email'] . ") vous a écrit :\n\n" . mb_substr($body, 0, 500));
        }
        redirect('messages.php' . ($isAdmin ? '?client=' . $clientId : '') . '#bas');
    }
}

page_header('Messages', $user);

if ($isAdmin && $clientId === 0) {
    $rows = $pdo->query("SELECT u.id, u.name, u.email,
            (SELECT COUNT(*) FROM messages m WHERE m.user_id = u.id AND m.sender = 'client' AND m.read_at IS NULL) AS unread,
            (SELECT MAX(m.created_at) FROM messages m WHERE m.user_id = u.id) AS last_at,
            (SELECT ROUND(AVG(m.rating), 1) FROM messages m WHERE m.user_id = u.id AND m.rating IS NOT NULL) AS avg_rating
        FROM users u WHERE u.role = 'client' AND u.password_hash IS NOT NULL
        ORDER BY unread DESC, last_at DESC, u.name")->fetchAll();
    ?>
    <?php $reviews = $pdo->query("SELECT m.user_id, m.body, m.rating, m.created_at, u.name FROM messages m JOIN users u ON u.id = m.user_id WHERE m.rating IS NOT NULL ORDER BY m.created_at DESC LIMIT 50")->fetchAll();
    $totalUnread = array_sum(array_map(static fn ($r) => (int) $r['unread'], $rows));
    ?>
    <div class="msg-head"><div><h1>Messages et avis</h1><p class="small">Les échanges avec vos clients et les notes qu’ils vous laissent.</p></div></div>

    <section class="panel" aria-labelledby="h-conv">
      <h2 id="h-conv">Conversations <?php if ($totalUnread > 0): ?><span class="badge"><?= $totalUnread ?> non lu(s)</span><?php endif; ?></h2>
      <div class="convos">
      <?php foreach ($rows as $r): ?>
        <a class="card convo" href="messages.php?client=<?= (int) $r['id'] ?>">
          <span class="row"><strong><?= e($r['name']) ?></strong>
            <span><?php if ($r['avg_rating'] !== null): ?>★ <?= e((string) $r['avg_rating']) ?>/5 <?php endif; ?>
            <?php if ((int) $r['unread'] > 0): ?><span class="badge"><?= (int) $r['unread'] ?> nouveau(x)</span><?php endif; ?></span></span>
          <span class="small"><?= e($r['email']) ?> · <?= $r['last_at'] ? 'dernier message : ' . e($r['last_at']) : 'aucun message' ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$rows): ?><p class="empty-box">Aucune conversation pour le moment. Les messages de vos clients apparaîtront ici, avec la possibilité de leur répondre.</p><?php endif; ?>
      </div>
    </section>

    <section class="panel" aria-labelledby="h-avis">
      <h2 id="h-avis">Avis des clients</h2>
      <div class="convos">
      <?php foreach ($reviews as $v): ?>
        <a class="card convo" href="messages.php?client=<?= (int) $v['user_id'] ?>">
          <span class="row"><strong><?= e($v['name']) ?></strong><span class="stars"><?= str_repeat('★', (int) $v['rating']) . str_repeat('☆', 5 - (int) $v['rating']) ?></span></span>
          <span><?= e(mb_substr($v['body'], 0, 200)) ?></span>
          <span class="small"><?= e($v['created_at']) ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><p class="empty-box">Aucun avis pour le moment. Les notes laissées par vos clients s’afficheront ici.</p><?php endif; ?>
      </div>
    </section>
    <?php
    page_footer();
    exit;
}

$client = $user;
if ($isAdmin) {
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ? AND role = 'client'");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    if (!$client) {
        redirect('messages.php');
    }
}

$mark = $pdo->prepare('UPDATE messages SET read_at = NOW() WHERE user_id = ? AND sender = ? AND read_at IS NULL');
$mark->execute([$clientId, $isAdmin ? 'client' : 'admin']);

$stmt = $pdo->prepare('SELECT sender, body, rating, created_at FROM messages WHERE user_id = ? ORDER BY created_at, id');
$stmt->execute([$clientId]);
$thread = $stmt->fetchAll();
?>
<?php if ($isAdmin): ?>
  <div class="msg-head"><div><h1><?= e($client['name']) ?></h1><p class="small"><?= e($client['email']) ?></p></div>
    <span><a class="btn ghost" href="messages.php">← Tous les messages</a> <a class="btn ghost" href="admin.php?tab=client&amp;id=<?= (int) $clientId ?>">Fiche client</a></span></div>
<?php else: ?>
  <div class="msg-head"><div><h1>Messages</h1><p class="small">Une question, un devis ou un avis ? Écrivez-nous ici, nous vous répondons dans cet espace.</p></div></div>
<?php endif; ?>

<div class="thread">
<?php foreach ($thread as $m): $mine = ($m['sender'] === 'admin') === $isAdmin; ?>
  <div class="bubble <?= $mine ? 'mine' : 'theirs' ?>">
    <?php if ($m['rating'] !== null): ?><div class="stars" aria-label="Note <?= (int) $m['rating'] ?> sur 5"><?= str_repeat('★', (int) $m['rating']) . str_repeat('☆', 5 - (int) $m['rating']) ?></div><?php endif; ?>
    <p><?= nl2br(e($m['body'])) ?></p>
    <span class="small"><?= $m['sender'] === 'admin' ? 'Lisbeth' : e($client['name']) ?> · <?= e($m['created_at']) ?></span>
  </div>
<?php endforeach; ?>
<?php if (!$thread): ?><p class="empty">Aucun message pour l’instant.</p><?php endif; ?>
</div>

<span id="bas"></span>
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="stack wide reply">
  <?= csrf_field() ?>
  <input type="hidden" name="client" value="<?= (int) $clientId ?>">
  <label><?= $isAdmin ? 'Ta réponse' : 'Ton message' ?>
    <textarea name="body" rows="4" maxlength="3000" required></textarea></label>
  <?php if (!$isAdmin): ?>
    <label>Note (facultatif)
      <select name="rating">
        <option value="0">Pas de note</option>
        <option value="5">★★★★★ — Excellent</option>
        <option value="4">★★★★☆ — Très bien</option>
        <option value="3">★★★☆☆ — Bien</option>
        <option value="2">★★☆☆☆ — Moyen</option>
        <option value="1">★☆☆☆☆ — Décevant</option>
      </select></label>
  <?php endif; ?>
  <button class="btn" type="submit"><?= $isAdmin ? 'Répondre' : 'Envoyer' ?></button>
</form>
<?php page_footer();
