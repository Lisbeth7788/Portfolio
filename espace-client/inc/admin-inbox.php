<?php
declare(strict_types=1);

function admin_inbox_counts(PDO $pdo): array
{
    $contacts = $pdo->query('SELECT COUNT(*) AS total, COALESCE(MAX(id), 0) AS latest
        FROM public_contacts WHERE handled_at IS NULL')->fetch(PDO::FETCH_ASSOC);
    $messages = $pdo->query("SELECT COUNT(*) AS total, COALESCE(MAX(m.id), 0) AS latest
        FROM messages m JOIN users u ON u.id = m.user_id
        WHERE m.sender = 'client' AND m.read_at IS NULL
        AND ((u.role = 'client' AND u.password_hash IS NOT NULL) OR u.role = 'admin')")->fetch(PDO::FETCH_ASSOC);

    return [
        'contacts' => ['count' => (int) $contacts['total'], 'latest' => (int) $contacts['latest']],
        'messages' => ['count' => (int) $messages['total'], 'latest' => (int) $messages['latest']],
    ];
}
