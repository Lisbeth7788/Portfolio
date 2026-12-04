<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../espace-client/inc/admin-prices.php';

$cases = [
    ['', null],
    ['  ', null],
    ['0', 0.0],
    ['12,50', 12.5],
    ['12.567', 12.57],
    ['99999999,99', 99999999.99],
    ['-1', false],
    ['abc', false],
    ['12 €', false],
    ['100000000', false],
    ['1e999', false],
];
foreach ($cases as [$input, $expected]) {
    $result = admin_price($input);
    if ($result !== $expected) {
        throw new RuntimeException('Unexpected price for ' . var_export($input, true) . ': ' . var_export($result, true));
    }
}
echo "Admin price tests passed.\n";
