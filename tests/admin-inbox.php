<?php
declare(strict_types=1);
require __DIR__ . '/../espace-client/inc/admin-inbox.php';

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE public_contacts (id INTEGER PRIMARY KEY, handled_at TEXT NULL)');
$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, role TEXT, password_hash TEXT NULL)');
$pdo->exec('CREATE TABLE messages (id INTEGER PRIMARY KEY, user_id INTEGER, sender TEXT, read_at TEXT NULL)');
$empty = ['contacts' => ['count' => 0, 'latest' => 0], 'messages' => ['count' => 0, 'latest' => 0]];
if (admin_inbox_counts($pdo) !== $empty) {
    throw new RuntimeException('Une boîte vide ne doit pas afficher de notification.');
}
$pdo->exec("INSERT INTO public_contacts VALUES (1, NULL), (2, '2026-01-01'), (3, NULL)");
$pdo->exec("INSERT INTO users VALUES (1, 'client', 'hash'), (2, 'client', NULL), (3, 'admin', 'hash')");
$pdo->exec("INSERT INTO messages VALUES (1, 1, 'client', NULL), (2, 1, 'admin', NULL),
    (3, 1, 'client', '2026-01-01'), (4, 2, 'client', NULL), (5, 3, 'client', NULL)");
$expected = ['contacts' => ['count' => 2, 'latest' => 3], 'messages' => ['count' => 2, 'latest' => 5]];
if (admin_inbox_counts($pdo) !== $expected) {
    throw new RuntimeException('Seules les demandes à traiter et les conversations non lues doivent être comptées.');
}
$pdo->exec("UPDATE public_contacts SET handled_at = '2026-01-01' WHERE id = 3");
$pdo->exec("UPDATE messages SET read_at = '2026-01-01' WHERE id = 5");
$expected = ['contacts' => ['count' => 1, 'latest' => 1], 'messages' => ['count' => 1, 'latest' => 1]];
if (admin_inbox_counts($pdo) !== $expected) {
    throw new RuntimeException('Les messages lus ou traités doivent disparaître des compteurs.');
}
echo "Admin inbox tests passed.\n";
