<?php
declare(strict_types=1);

function payment_cents($amount): int
{
    return (int) round((float) $amount * 100);
}

function checkout_payment_confirmed(array $session, array $project, bool $live): bool
{
    $intent = $session['payment_intent'] ?? null;
    $charge = is_array($intent) ? ($intent['latest_charge'] ?? null) : null;
    $amount = payment_cents($project['price']);
    return $amount > 0
        && ($session['livemode'] ?? null) === $live
        && ($session['mode'] ?? '') === 'payment'
        && ($session['status'] ?? '') === 'complete'
        && ($session['payment_status'] ?? '') === 'paid'
        && (string) ($session['client_reference_id'] ?? '') === (string) $project['id']
        && ($session['currency'] ?? '') === 'eur'
        && ($session['amount_total'] ?? null) === $amount
        && is_array($charge)
        && ($intent['status'] ?? '') === 'succeeded'
        && ($charge['livemode'] ?? null) === $live
        && ($charge['status'] ?? '') === 'succeeded'
        && ($charge['paid'] ?? false) === true
        && ($charge['captured'] ?? false) === true
        && ($charge['disputed'] ?? null) === false
        && ($charge['currency'] ?? '') === 'eur'
        && ($charge['amount_captured'] ?? null) === $amount
        && ($charge['amount_refunded'] ?? null) === 0;
}

function project_recorded_payment_mode(array $project): string
{
    $sessionId = (string) ($project['confirmed_payment_session'] ?? '');
    if ($sessionId === '' || empty($project['user_id']) || empty($project['confirmed_payment_user_id'])
        || (int) $project['user_id'] !== (int) $project['confirmed_payment_user_id']
        || ($project['price'] ?? null) === null || ($project['confirmed_payment_amount'] ?? null) === null
        || payment_cents($project['price']) <= 0
        || payment_cents($project['price']) !== payment_cents($project['confirmed_payment_amount'])) {
        return 'unconfirmed';
    }

    $key = (string) ($GLOBALS['config']['stripe_secret'] ?? '');
    if ($sessionId === 'demo') {
        return $key === '' ? 'demo' : 'unconfirmed';
    }
    $live = str_starts_with($key, 'sk_live_') || str_starts_with($key, 'rk_live_');
    $test = str_starts_with($key, 'sk_test_') || str_starts_with($key, 'rk_test_');
    if ((!$live || !str_starts_with($sessionId, 'cs_live_'))
        && (!$test || !str_starts_with($sessionId, 'cs_test_'))) {
        return 'unconfirmed';
    }
    return $live ? 'live' : 'test';
}

function project_payment_state(array $project): string
{
    $mode = project_recorded_payment_mode($project);
    if ($mode === 'demo' || $mode === 'unconfirmed') {
        return $mode;
    }
    $sessionId = (string) $project['confirmed_payment_session'];
    $session = stripe_request('GET', 'checkout/sessions/' . rawurlencode($sessionId), [
        'expand' => ['payment_intent.latest_charge'],
    ]);
    if ($session === null) {
        error_log('Vérification du paiement du projet indisponible.');
        return 'unavailable';
    }
    return checkout_payment_confirmed($session, $project, $mode === 'live') ? $mode : 'unconfirmed';
}

function project_status_error(array $project, string $status): string
{
    if ($status === 'apayer' && (empty($project['user_id']) || payment_cents($project['price']) <= 0)) {
        return 'Pour demander le paiement, renseignez un client et un prix supérieur à zéro.';
    }
    if ($status === 'apayer' && ($project['status'] ?? '') !== 'apayer'
        && !empty($project['confirmed_payment_session'])) {
        return 'Un paiement est déjà enregistré pour ce projet. Vérifiez-le avant de demander un nouveau paiement.';
    }
    if (!in_array($status, ['accepte', 'paye', 'encours', 'termine'], true)
        || $status === ($project['status'] ?? null)) {
        return '';
    }
    $payment = project_payment_state($project);
    if ($payment === 'unavailable') {
        return 'La vérification du paiement est indisponible. Réessayez avant de changer ce statut.';
    }
    if (!in_array($payment, ['live', 'test', 'demo'], true)) {
        return 'Le paiement intégral doit être confirmé avant de passer ce projet à ce statut.';
    }
    return '';
}

function active_checkout_change_error(array $project, array $changed): string
{
    $sessionId = (string) ($project['stripe_session'] ?? '');
    if (($project['status'] ?? '') !== 'apayer' || !str_starts_with($sessionId, 'cs_')
        || (($changed['status'] ?? '') === 'apayer'
            && (int) ($changed['user_id'] ?? 0) === (int) ($project['user_id'] ?? 0)
            && payment_cents($changed['price'] ?? null) === payment_cents($project['price']))) {
        return '';
    }
    $session = stripe_request('GET', 'checkout/sessions/' . rawurlencode($sessionId));
    if ($session === null || !isset($session['status'])) {
        error_log('Vérification de la session de paiement en attente indisponible.');
        return 'Impossible de vérifier le paiement en attente. Réessayez avant de modifier ce projet.';
    }
    if ($session['status'] !== 'expired') {
        return 'Une session de paiement est en cours ou terminée. Faites vérifier le paiement ou attendez son expiration avant de modifier ce projet.';
    }
    return '';
}

function project_status_label(array $project): string
{
    if (($project['status'] ?? '') === 'apayer' && defined('ONLINE_PAYMENTS_ENABLED') && !ONLINE_PAYMENTS_ENABLED) {
        return 'Devis transmis';
    }
    $label = PROJECT_STATUSES[$project['status']] ?? (string) $project['status'];
    $session = (string) ($project['confirmed_payment_session'] ?? $project['stripe_session'] ?? '');
    if (in_array($project['status'], ['paye', 'accepte', 'encours', 'termine'], true)
        && ($session === 'demo' || str_starts_with($session, 'cs_test_'))) {
        return $label . ' (test, sans paiement réel)';
    }
    if (in_array($project['status'], ['paye', 'accepte', 'encours', 'termine'], true)
        && empty($project['confirmed_payment_session'])) {
        return $label . ' (paiement à vérifier)';
    }
    return $label;
}
