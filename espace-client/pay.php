<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$user = require_login('client');
$id = (int) ($_GET['projet'] ?? 0);
$stmt = db()->prepare("SELECT id, title, price FROM projects WHERE id = ? AND user_id = ? AND status = 'apayer' AND price > 0");
$stmt->execute([$id, $user['id']]);
$project = $stmt->fetch();
if (!$project) {
    redirect('dashboard.php');
}

$session = stripe_request('POST', 'checkout/sessions', [
    'mode' => 'payment',
    'customer_email' => $user['email'],
    'client_reference_id' => (string) $project['id'],
    'success_url' => BASE_URL . '/dashboard.php?projet=' . $project['id'] . '&paiement=retour',
    'cancel_url' => BASE_URL . '/dashboard.php?projet=' . $project['id'],
    'line_items' => [[
        'quantity' => 1,
        'price_data' => [
            'currency' => 'eur',
            'unit_amount' => (int) round((float) $project['price'] * 100),
            'product_data' => ['name' => mb_substr((string) $project['title'], 0, 120)],
        ],
    ]],
]);

if (!$session || empty($session['url']) || empty($session['id'])) {
    redirect('dashboard.php?projet=' . $project['id'] . '&paiement=indisponible');
}
db()->prepare('UPDATE projects SET stripe_session = ? WHERE id = ? AND user_id = ?')->execute([$session['id'], $project['id'], $user['id']]);
header('Location: ' . $session['url']);
exit;
