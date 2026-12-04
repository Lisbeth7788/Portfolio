<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

const BASE_URL = 'https://example.test/espace-client';
require __DIR__ . '/../espace-client/inc/stripe-receipts.php';

$config = ['stripe_secret' => 'sk_live_fixture'];
$pages = [];
$requests = [];
function stripe_request(string $method, string $path, array $params = [], int $timeout = 15): ?array
{
    global $pages, $requests;
    $requests[] = [$method, $path, $params];
    return array_shift($pages);
}
function check(string $name, $actual, $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($name . ': ' . var_export($actual, true));
    }
}
function session_fixture(string $id, string $project, string $chargeId, int $refunded = 0): array
{
    return [
        'id' => $id,
        'client_reference_id' => $project,
        'success_url' => BASE_URL . '/dashboard.php?projet=' . $project . '&paiement=retour',
        'livemode' => true,
        'mode' => 'payment',
        'currency' => 'eur',
        'payment_status' => 'paid',
        'payment_intent' => [
            'status' => 'succeeded',
            'latest_charge' => [
                'id' => $chargeId, 'status' => 'succeeded', 'paid' => true, 'captured' => true,
                'livemode' => true, 'currency' => 'eur', 'disputed' => false,
                'amount_captured' => 10000, 'amount_refunded' => $refunded,
            ],
        ],
    ];
}
function page(array $data, bool $more = false): array
{
    return ['data' => $data, 'has_more' => $more];
}

$config['stripe_secret'] = '';
check('missing key', completed_stripe_receipts([1]), ['status' => 'unconfigured']);
$config['stripe_secret'] = 'sk_test_fixture';
check('test key', completed_stripe_receipts([1]), ['status' => 'unconfigured']);
$config['stripe_secret'] = 'sk_live_fixture';
check('no completed projects', completed_stripe_receipts([]), ['status' => 'ok', 'cents' => 0]);

$paid = session_fixture('cs_live_1', '1', 'ch_1');
$partial = session_fixture('cs_live_2', '1', 'ch_2', 2500);
$full = session_fixture('cs_live_3', '1', 'ch_3', 10000);
$unpaid = session_fixture('cs_live_4', '1', 'ch_4');
$unpaid['payment_status'] = 'unpaid';
$otherProject = session_fixture('cs_live_5', '2', 'ch_5');
$otherSite = session_fixture('cs_live_6', '1', 'ch_6');
$otherSite['success_url'] = 'https://other.test/';
$duplicate = $paid;
$duplicate['id'] = 'cs_live_7';
$pages = [page([$paid, $partial, $otherProject, $otherSite], true), page([$full, $unpaid, $duplicate])];
$requests = [];
check('confirmed live receipts and refunds', completed_stripe_receipts([1]), ['status' => 'ok', 'cents' => 17500]);
check('pagination cursor', $requests[1][2]['starting_after'], 'cs_live_6');
check('complete sessions only', $requests[0][2]['status'], 'complete');

foreach (['disputed', 'currency', 'incomplete', 'test_mode', 'invalid_refund', 'wrong_reference', 'missing_url'] as $case) {
    $invalid = $paid;
    if ($case === 'disputed') $invalid['payment_intent']['latest_charge']['disputed'] = true;
    if ($case === 'currency') $invalid['currency'] = 'usd';
    if ($case === 'incomplete') unset($invalid['payment_intent']['latest_charge']['amount_refunded']);
    if ($case === 'test_mode') $invalid['livemode'] = false;
    if ($case === 'invalid_refund') $invalid['payment_intent']['latest_charge']['amount_refunded'] = 10001;
    if ($case === 'wrong_reference') $invalid['client_reference_id'] = '2';
    if ($case === 'missing_url') unset($invalid['success_url']);
    $pages = [page([$paid], true), page([$invalid])];
    check($case . ' must not return a partial total', completed_stripe_receipts([1]), ['status' => 'unavailable']);
}
$pages = [page([$paid], true), null];
check('API failure after a successful page', completed_stripe_receipts([1]), ['status' => 'unavailable']);
$pages = [page([], true)];
check('invalid pagination', completed_stripe_receipts([1]), ['status' => 'unavailable']);
echo "Stripe receipt tests passed.\n";
