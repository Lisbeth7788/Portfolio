<?php
declare(strict_types=1);

function admin_price(string $input): float|false|null
{
    $raw = str_replace(',', '.', trim($input));
    if ($raw === '') {
        return null;
    }
    if (!is_numeric($raw) || !is_finite((float) $raw) || (float) $raw < 0 || (float) $raw > 99999999.99) {
        return false;
    }
    return round((float) $raw, 2);
}
