<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../espace-client/inc/project-payment.php';
require __DIR__ . '/../espace-client/inc/first-order-promotion.php';

class PromotionTestDatabase extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(preg_replace('/ FOR UPDATE$/', '', $query), $options);
    }
}

function check_promotion(string $label, $actual, $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': ' . var_export($actual, true));
    }
}

$dsn = getenv('PROMOTION_TEST_DSN');
$pdo = $dsn ? new PDO($dsn, getenv('PROMOTION_TEST_USER') ?: '', getenv('PROMOTION_TEST_PASSWORD') ?: '') : new PromotionTestDatabase('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('CREATE TEMPORARY TABLE first_order_promotions (user_id INTEGER PRIMARY KEY, project_id INTEGER UNIQUE, original_amount VARCHAR(20), confirmed_at VARCHAR(30))');
$pdo->exec('INSERT INTO first_order_promotions (user_id) VALUES (10)');
$pdo->beginTransaction();
check_promotion('existing account unchanged', prepare_first_order_promotion($pdo, 1, 9, '100.00', 'apayer'), ['100.00', '']);
check_promotion('draft does not reserve', prepare_first_order_promotion($pdo, 1, 10, '100.03', 'demande'), ['100.03', '']);
check_promotion('first quote rounded', prepare_first_order_promotion($pdo, 1, 10, '100.03', 'apayer'), ['80.02', '']);
check_promotion('saving again does not compound discount', prepare_first_order_promotion($pdo, 1, 10, '100.03', 'apayer'), ['80.02', '']);
check_promotion('other quote blocked', prepare_first_order_promotion($pdo, 2, 10, '50.00', 'apayer')[1] !== '', true);
check_promotion('reassignment blocked', prepare_first_order_promotion($pdo, 1, 11, '100.03', 'apayer', 10)[1] !== '', true);
check_promotion('refusing releases reservation', prepare_first_order_promotion($pdo, 1, 10, '100.03', 'refuse'), ['100.03', '']);
check_promotion('new quote gets discount', prepare_first_order_promotion($pdo, 2, 10, '50.00', 'apayer'), ['40.00', '']);
release_unconfirmed_promotion($pdo, 2);
check_promotion('deletion releases reservation', prepare_first_order_promotion($pdo, 3, 10, '50.00', 'apayer'), ['40.00', '']);
$pdo->exec("UPDATE first_order_promotions SET confirmed_at = '2026-01-01' WHERE user_id = 10");
check_promotion('confirmed price immutable', prepare_first_order_promotion($pdo, 3, 10, '60.00', 'apayer')[1] !== '', true);
release_unconfirmed_promotion($pdo, 3);
check_promotion('confirmed promotion cannot be reused', prepare_first_order_promotion($pdo, 4, 10, '100.00', 'apayer'), ['100.00', '']);
$pdo->commit();
echo "First order promotion tests passed.\n";
