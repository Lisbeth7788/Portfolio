<?php
declare(strict_types=1);

function completed_stripe_receipts(array $projectIds): array
{
    $key = (string) ($GLOBALS['config']['stripe_secret'] ?? '');
    if ((!str_starts_with($key, 'sk_live_') && !str_starts_with($key, 'rk_live_')) || !function_exists('curl_init')) {
        return ['status' => 'unconfigured'];
    }
    if (!$projectIds) {
        return ['status' => 'ok', 'cents' => 0];
    }

    $projects = array_fill_keys(array_map('strval', $projectIds), true);
    $successUrls = [];
    foreach (array_keys($projects) as $projectId) {
        $successUrls[BASE_URL . '/dashboard.php?projet=' . $projectId . '&paiement=retour'] = (string) $projectId;
    }
    $charges = [];
    $cents = 0;
    $cursor = null;
    $deadline = microtime(true) + 25;
    for ($page = 0; $page < 25; $page++) {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            error_log('Vérification Stripe des encaissements expirée.');
            return ['status' => 'unavailable'];
        }
        $params = ['limit' => 100, 'status' => 'complete', 'expand' => ['data.payment_intent.latest_charge']];
        if ($cursor !== null) {
            $params['starting_after'] = $cursor;
        }
        $result = stripe_request('GET', 'checkout/sessions', $params, min(15, (int) ceil($remaining)));
        if (!is_array($result) || !isset($result['data'], $result['has_more'])
            || !is_array($result['data']) || !is_bool($result['has_more'])) {
            error_log('Vérification Stripe des encaissements indisponible.');
            return ['status' => 'unavailable'];
        }
        foreach ($result['data'] as $session) {
            if (!is_array($session) || !is_string($session['id'] ?? null)) {
                error_log('Réponse Stripe de paiement invalide.');
                return ['status' => 'unavailable'];
            }
            $projectId = (string) ($session['client_reference_id'] ?? '');
            $successUrl = $session['success_url'] ?? null;
            if ($successUrl === null && isset($projects[$projectId])) {
                error_log('URL de retour Stripe manquante.');
                return ['status' => 'unavailable'];
            }
            if (!is_string($successUrl) || !isset($successUrls[$successUrl])) {
                continue;
            }
            if ($successUrls[$successUrl] !== $projectId) {
                error_log('Référence de projet Stripe incohérente.');
                return ['status' => 'unavailable'];
            }
            if (($session['livemode'] ?? false) !== true || ($session['mode'] ?? '') !== 'payment'
                || ($session['currency'] ?? '') !== 'eur') {
                error_log('Session Stripe associée au projet invalide.');
                return ['status' => 'unavailable'];
            }
            if (($session['payment_status'] ?? '') === 'unpaid') {
                continue;
            }
            $intent = $session['payment_intent'] ?? null;
            $charge = is_array($intent) ? ($intent['latest_charge'] ?? null) : null;
            if (($session['payment_status'] ?? '') !== 'paid' || !is_array($charge)
                || ($intent['status'] ?? '') !== 'succeeded' || ($charge['status'] ?? '') !== 'succeeded'
                || ($charge['paid'] ?? false) !== true || ($charge['captured'] ?? false) !== true
                || ($charge['livemode'] ?? false) !== true || ($charge['currency'] ?? '') !== 'eur'
                || ($charge['disputed'] ?? null) !== false || !is_string($charge['id'] ?? null)
                || !is_int($charge['amount_captured'] ?? null) || !is_int($charge['amount_refunded'] ?? null)
                || $charge['amount_captured'] < 0 || $charge['amount_refunded'] < 0
                || $charge['amount_refunded'] > $charge['amount_captured']) {
                error_log('Encaissement Stripe impossible à confirmer.');
                return ['status' => 'unavailable'];
            }
            if (!isset($charges[$charge['id']])) {
                $charges[$charge['id']] = true;
                $cents += $charge['amount_captured'] - $charge['amount_refunded'];
            }
        }
        if (!$result['has_more']) {
            return ['status' => 'ok', 'cents' => $cents];
        }
        $last = end($result['data']);
        if (!is_array($last) || !is_string($last['id'] ?? null) || $last['id'] === $cursor) {
            error_log('Pagination Stripe des encaissements invalide.');
            return ['status' => 'unavailable'];
        }
        $cursor = $last['id'];
    }
    error_log('Vérification Stripe des encaissements incomplète : limite de pages atteinte.');
    return ['status' => 'unavailable'];
}
