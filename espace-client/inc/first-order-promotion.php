<?php
declare(strict_types=1);

function ensure_first_order_promotions_table(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS first_order_promotions (
        user_id INT UNSIGNED PRIMARY KEY,
        project_id INT UNSIGNED NULL,
        original_amount DECIMAL(10,2) NULL,
        confirmed_at DATETIME NULL,
        UNIQUE KEY idx_first_order_project (project_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function promotion_amount(string $amount): string
{
    $cents = payment_cents($amount);
    $discounted = intdiv($cents * 80 + 50, 100);
    return sprintf('%d.%02d', intdiv($discounted, 100), $discounted % 100);
}

function first_order_version(array $project, array $promotion): string
{
    return hash('sha256', implode('|', [
        $project['id'], $project['user_id'], $project['status'], $project['price'],
        $promotion['original_amount'], $promotion['confirmed_at'] ?? '',
    ]));
}

// The caller locks the project and owns the transaction.
function prepare_first_order_promotion(PDO $pdo, int $projectId, ?int $userId, ?string $basePrice, string $status, ?int $previousUserId = null): array
{
    $ids = array_values(array_unique(array_filter([$previousUserId, $userId], static fn ($id) => $id !== null)));
    sort($ids);
    $promotions = [];
    foreach ($ids as $id) {
        $stmt = $pdo->prepare('SELECT user_id FROM first_order_promotions WHERE user_id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            continue;
        }
        $stmt = $pdo->prepare('SELECT * FROM first_order_promotions WHERE user_id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $promotions[$id] = $stmt->fetch() ?: null;
    }
    $reserved = $promotions[$previousUserId ?? $userId] ?? null;
    if ($reserved && (int) $reserved['project_id'] !== $projectId) {
        $reserved = null;
    }
    if ($reserved) {
        if ((int) $reserved['user_id'] !== (int) $userId) {
            return [null, 'Ce projet bénéficie d’une remise réservée. Refusez d’abord le devis avant de changer de client.'];
        }
        if ($reserved['confirmed_at'] !== null) {
            if ($basePrice === null || payment_cents($basePrice) !== payment_cents($reserved['original_amount'])) {
                return [null, 'Le prix du devis confirmé ne peut pas être modifié.'];
            }
            return [promotion_amount((string) $reserved['original_amount']), ''];
        }
        if ($status === 'refuse') {
            $pdo->prepare('UPDATE first_order_promotions SET project_id = NULL, original_amount = NULL WHERE user_id = ?')
                ->execute([$userId]);
            return [$basePrice, ''];
        }
        if ($basePrice === null || payment_cents($basePrice) <= 0) {
            return [null, 'Le devis bénéficiant de la remise doit conserver un prix positif.'];
        }
        $pdo->prepare('UPDATE first_order_promotions SET original_amount = ? WHERE user_id = ?')->execute([$basePrice, $userId]);
        return [promotion_amount($basePrice), ''];
    }

    if ($userId === null || $status !== 'apayer' || $basePrice === null || payment_cents($basePrice) <= 0) {
        return [$basePrice, ''];
    }
    $promotion = $promotions[$userId] ?? null;
    if (!$promotion || $promotion['confirmed_at'] !== null) {
        return [$basePrice, ''];
    }
    if ($promotion['project_id'] !== null) {
        return [null, 'Une remise est déjà réservée sur un autre devis pour ce client. Confirmez ou refusez ce devis avant de transmettre une autre proposition.'];
    }
    $pdo->prepare('UPDATE first_order_promotions SET project_id = ?, original_amount = ? WHERE user_id = ?')
        ->execute([$projectId, $basePrice, $userId]);
    return [promotion_amount($basePrice), ''];
}

function release_unconfirmed_promotion(PDO $pdo, int $projectId): void
{
    $pdo->prepare('UPDATE first_order_promotions SET project_id = NULL, original_amount = NULL WHERE project_id = ? AND confirmed_at IS NULL')
        ->execute([$projectId]);
}
