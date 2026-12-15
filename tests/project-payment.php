<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

const PROJECT_STATUSES = ['paye' => 'Payé', 'encours' => 'En cours'];
const ONLINE_PAYMENTS_ENABLED = false;
require __DIR__ . '/../espace-client/inc/project-payment.php';

$config = ['stripe_secret' => ''];
$stripeResponse = null;
$stripeCalls = 0;
function stripe_request(string $method, string $path, array $params = [], int $timeout = 15): ?array
{
    global $stripeResponse, $stripeCalls;
    $stripeCalls++;
    return $stripeResponse;
}
function check(string $name, $actual, $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($name . ': ' . var_export($actual, true));
    }
}
$project = [
    'id' => 1, 'user_id' => 3, 'price' => '100.00', 'status' => 'apayer', 'stripe_session' => null,
    'confirmed_payment_session' => null, 'confirmed_payment_amount' => null, 'confirmed_payment_user_id' => null,
];
check('unpaid project is blocked', project_status_error($project, 'encours') !== '', true);
check('pending payment is presented as a quote while payments are disabled', project_status_label($project), 'Devis transmis');
check('unpaid cannot be marked paid', project_status_error($project, 'paye') !== '', true);
check('unpaid cannot be completed', project_status_error($project, 'termine') !== '', true);
check('payment requires price', project_status_error(['user_id' => 3, 'price' => null], 'apayer') !== '', true);
check('payment requires a client', project_status_error(['user_id' => null, 'price' => 100], 'apayer') !== '', true);
check('existing status is preserved', project_status_error(array_merge($project, ['status' => 'encours']), 'encours'), '');

$demo = array_merge($project, [
    'status' => 'paye', 'stripe_session' => 'demo', 'confirmed_payment_session' => 'demo',
    'confirmed_payment_amount' => '100.00', 'confirmed_payment_user_id' => 3,
]);
check('simulated payment permits testing', project_status_error($demo, 'encours'), '');
check('simulation is listed as recorded test', project_recorded_payment_mode($demo), 'demo');
check('simulation is clearly labelled', project_status_label($demo), 'Payé (test, sans paiement réel)');
check('different price invalidates payment', project_status_error(array_merge($demo, ['price' => '101.00']), 'encours') !== '', true);
check('different client invalidates payment', project_status_error(array_merge($demo, ['user_id' => 4]), 'encours') !== '', true);
$config['stripe_secret'] = 'sk_live_fixture';
check('simulation cannot validate live use', project_status_error($demo, 'encours') !== '', true);

$session = [
    'livemode' => true, 'mode' => 'payment', 'status' => 'complete', 'payment_status' => 'paid',
    'client_reference_id' => '1', 'currency' => 'eur', 'amount_total' => 10000,
    'payment_intent' => [
        'status' => 'succeeded',
        'latest_charge' => [
            'livemode' => true, 'status' => 'succeeded', 'paid' => true, 'captured' => true,
            'disputed' => false, 'currency' => 'eur', 'amount_captured' => 10000, 'amount_refunded' => 0,
        ],
    ],
];
check('full confirmed payment', checkout_payment_confirmed($session, $project, true), true);
foreach (['reference', 'amount', 'refund', 'dispute', 'unpaid', 'test_mode'] as $case) {
    $invalid = $session;
    if ($case === 'reference') $invalid['client_reference_id'] = '2';
    if ($case === 'amount') $invalid['amount_total'] = 9999;
    if ($case === 'refund') $invalid['payment_intent']['latest_charge']['amount_refunded'] = 1;
    if ($case === 'dispute') $invalid['payment_intent']['latest_charge']['disputed'] = true;
    if ($case === 'unpaid') $invalid['payment_status'] = 'unpaid';
    if ($case === 'test_mode') $invalid['livemode'] = false;
    check($case . ' cannot validate payment', checkout_payment_confirmed($invalid, $project, true), false);
}
$paid = array_merge($project, [
    'status' => 'paye', 'confirmed_payment_session' => 'cs_live_fixture',
    'confirmed_payment_amount' => '100.00', 'confirmed_payment_user_id' => 3,
]);
$before = $stripeCalls;
check('dashboard identifies recorded live payment', project_recorded_payment_mode($paid), 'live');
check('dashboard classification does not call Stripe', $stripeCalls, $before);
check('legacy paid status has no recorded payment', project_recorded_payment_mode(array_merge($project, ['status' => 'paye'])), 'unconfirmed');
$config['stripe_secret'] = 'sk_test_fixture';
$testPaid = array_merge($paid, ['confirmed_payment_session' => 'cs_test_fixture']);
check('test payment is distinguished from live', project_recorded_payment_mode($testPaid), 'test');
check('live payment is not inferred with test key', project_recorded_payment_mode($paid), 'unconfirmed');
$config['stripe_secret'] = 'sk_live_fixture';
$stripeResponse = $session;
check('live payment is rechecked', project_status_error($paid, 'encours'), '');
$stripeResponse = null;
check('Stripe failure does not allow work', project_status_error($paid, 'encours') !== '', true);

$pending = array_merge($project, ['stripe_session' => 'cs_live_pending']);
$stripeResponse = ['status' => 'open'];
check('open checkout prevents changing price', active_checkout_change_error($pending, array_merge($pending, ['price' => '200.00'])) !== '', true);
check('open checkout prevents deletion', active_checkout_change_error($pending, ['status' => 'deleted']) !== '', true);
check('same price and status can be saved', active_checkout_change_error($pending, $pending), '');
$stripeResponse = ['status' => 'expired'];
check('expired checkout allows deletion', active_checkout_change_error($pending, ['status' => 'deleted']), '');
echo "Project payment tests passed.\n";
