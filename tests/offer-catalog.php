<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../espace-client/inc/offer-catalog.php';

class CatalogTestDatabase extends PDO
{
    public function __construct()
    {
        parent::__construct('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->exec('CREATE TABLE app_flags (name TEXT PRIMARY KEY)');
        $this->exec('CREATE TABLE offers (
            id INTEGER PRIMARY KEY, title TEXT NOT NULL, description TEXT NOT NULL,
            price_label TEXT NOT NULL, delay_label TEXT NOT NULL, features TEXT NOT NULL,
            sort_order INTEGER NOT NULL, service TEXT NOT NULL, price_amount REAL, is_active INTEGER NOT NULL DEFAULT 1
        )');
        $this->exec('CREATE TABLE projects (id INTEGER PRIMARY KEY, offer_id INTEGER, estimate_snapshot TEXT)');
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(str_replace('INSERT IGNORE INTO', 'INSERT OR IGNORE INTO', $query), $options);
    }
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new CatalogTestDatabase();
$db->exec("INSERT INTO offers VALUES (1, 'Ancienne offre', '', 'Ancien prix', '', '', 1, 'boutique', 490, 1)");
$db->exec("INSERT INTO projects VALUES (1, 1, 'historique')");
migrate_offer_catalog($db);
$offers = $db->query('SELECT * FROM offers ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
expect(count($offers) === 3 && (int) $offers[0]['is_active'] === 0, 'L’ancienne offre doit être archivée.');
expect($offers[0]['title'] === 'Ancienne offre' && (float) $offers[0]['price_amount'] === 490.0, 'L’ancienne offre doit être conservée.');
expect($offers[1]['title'] === 'Site vitrine sur mesure' && $offers[1]['price_label'] === '500 €' && (float) $offers[1]['price_amount'] === 500.0, 'Premier forfait incorrect.');
expect($offers[2]['title'] === 'Site vitrine et application sur mesure' && $offers[2]['price_label'] === '1 200 €' && (float) $offers[2]['price_amount'] === 1200.0, 'Deuxième forfait incorrect.');
expect($db->query('SELECT estimate_snapshot FROM projects WHERE offer_id = 1')->fetchColumn() === 'historique', 'Le projet existant doit être préservé.');
$db->exec("UPDATE offers SET title = 'Offre modifiée' WHERE id = 2");
migrate_offer_catalog($db);
expect((int) $db->query('SELECT COUNT(*) FROM offers')->fetchColumn() === 3, 'La migration ne doit pas créer de doublons.');
expect($db->query('SELECT title FROM offers WHERE id = 2')->fetchColumn() === 'Offre modifiée', 'Les modifications administrateur doivent être conservées.');

$upgrade = new CatalogTestDatabase();
$upgrade->exec("INSERT INTO app_flags VALUES ('offers_packages_2026')");
$insert = $upgrade->prepare('INSERT INTO offers (id, title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insert->execute([1, 'Site vitrine sur mesure', '', 'De 1 200 € à 1 500,01 €', '', '', 10, 'vitrine', null, 1]);
$oldFeatures = "Accompagnement stratégique tout au long du projet\nSite vitrine sur mesure\nCadrage fonctionnel et maquettes\nFonctionnalités adaptées à vos processus\nTests, mise en ligne et formation";
$insert->execute([2, 'Site vitrine et application sur mesure', '', 'De 2 500 € à 3 000 €', '', $oldFeatures, 20, 'application', null, 1]);
$insert->execute([3, 'Site vitrine sur mesure', '', 'De 1 200 € à 1 500,01 €', '', '', 30, 'vitrine', 490, 0]);
$insert->execute([4, 'Offre personnalisée', '', 'De 1 200 € à 1 500,01 €', '', '', 40, 'vitrine', null, 1]);
$upgrade->exec("INSERT INTO projects VALUES (1, 1, 'historique')");
migrate_offer_catalog($upgrade);
$prices = $upgrade->query('SELECT price_label FROM offers ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
expect($prices === ['500 €', '1 200 €', 'De 1 200 € à 1 500,01 €', 'De 1 200 € à 1 500,01 €'], 'La mise à jour doit cibler uniquement les forfaits actifs non personnalisés.');
expect(str_contains($upgrade->query('SELECT features FROM offers WHERE id = 2')->fetchColumn(), 'jusqu’à 3 écrans et 1 fonctionnalité métier'), 'Le périmètre de l’application doit être précisé.');
expect($upgrade->query('SELECT estimate_snapshot FROM projects WHERE id = 1')->fetchColumn() === 'historique', 'Les estimations existantes ne doivent pas changer.');
$upgrade->prepare('UPDATE offers SET price_label = ? WHERE id = 1')->execute(['Prix personnalisé']);
migrate_offer_catalog($upgrade);
expect($upgrade->query('SELECT price_label FROM offers WHERE id = 1')->fetchColumn() === 'Prix personnalisé', 'La migration ne doit pas écraser les changements ultérieurs.');

$previous = new CatalogTestDatabase();
$previous->exec("INSERT INTO app_flags VALUES ('offers_packages_2026'), ('offers_price_ranges_2026')");
$insert = $previous->prepare('INSERT INTO offers (id, title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insert->execute([1, 'Site vitrine sur mesure', '', 'De 1 199 € à 1 499 €', '', '', 10, 'vitrine', null, 1]);
$insert->execute([2, 'Site vitrine et application sur mesure', '', 'De 2 499 € à 2 999 €', '', '', 20, 'application', null, 1]);
$insert->execute([3, 'Site vitrine sur mesure', '', 'De 1 199 € à 1 499 €', '', '', 30, 'vitrine', null, 0]);
$insert->execute([4, 'Site vitrine sur mesure', '', 'Prix personnalisé', '', '', 40, 'vitrine', null, 1]);
migrate_offer_catalog($previous);
$prices = $previous->query('SELECT price_label FROM offers ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
expect($prices === ['500 €', '1 200 €', 'De 1 199 € à 1 499 €', 'Prix personnalisé'], 'Les prix précédents actifs doivent être mis à jour sans modifier les archives ou les prix personnalisés.');

$rounded = new CatalogTestDatabase();
$rounded->exec("INSERT INTO app_flags VALUES ('offers_packages_2026'), ('offers_price_ranges_2026'), ('offers_round_price_ranges_2026')");
$insert = $rounded->prepare('INSERT INTO offers (id, title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insert->execute([1, 'Site vitrine sur mesure', '', 'De 1 200 € à 1 500 €', '', '', 10, 'vitrine', null, 1]);
$insert->execute([2, 'Site vitrine et application sur mesure', '', 'De 2 500 € à 3 000 €', '', '', 20, 'application', null, 1]);
$insert->execute([3, 'Site vitrine sur mesure', '', 'De 1 200 € à 1 500 €', '', '', 30, 'vitrine', 1250, 1]);
migrate_offer_catalog($rounded);
$fixed = $rounded->query('SELECT price_label, price_amount FROM offers ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
expect($fixed[0]['price_label'] === '500 €' && (float) $fixed[0]['price_amount'] === 500.0, 'Le prix fixe du site doit être enregistré.');
expect($fixed[1]['price_label'] === '1 200 €' && (float) $fixed[1]['price_amount'] === 1200.0, 'Le prix fixe de l’application doit être enregistré.');
expect($fixed[2]['price_label'] === 'De 1 200 € à 1 500 €' && (float) $fixed[2]['price_amount'] === 1250.0, 'Un montant personnalisé doit être préservé.');

$failed = new CatalogTestDatabase();
$failed->exec("INSERT INTO offers VALUES (1, 'Ancienne offre', '', 'Prix', '', '', 1, 'boutique', 490, 1)");
$failed->exec("CREATE TRIGGER reject_new_offer BEFORE INSERT ON offers WHEN NEW.title = 'Site vitrine et application sur mesure' BEGIN SELECT RAISE(ABORT, 'Échec simulé'); END");
try {
    migrate_offer_catalog($failed);
    throw new RuntimeException('La migration aurait dû échouer.');
} catch (PDOException $exception) {
    expect((int) $failed->query('SELECT is_active FROM offers WHERE id = 1')->fetchColumn() === 1, 'Une erreur doit annuler l’archivage.');
    expect((int) $failed->query('SELECT COUNT(*) FROM offers')->fetchColumn() === 1, 'Une erreur doit annuler les nouvelles offres.');
    expect((int) $failed->query('SELECT COUNT(*) FROM app_flags')->fetchColumn() === 0, 'Une erreur doit permettre une nouvelle tentative.');
}


$express = new CatalogTestDatabase();
$express->exec("INSERT INTO app_flags VALUES ('offers_packages_2026')");
$insert = $express->prepare('INSERT INTO offers (id, title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insert->execute([1, 'Site vitrine sur mesure', '', '1 500 €', '', '', 10, 'vitrine', 1500, 1]);
$insert->execute([2, 'Site vitrine et application sur mesure', '', '3 000 €', '', '', 20, 'application', 3000, 1]);
$insert->execute([3, 'Application express', '', '500 €', '', '', 15, 'application', 500, 1]);
migrate_offer_catalog($express);
$states = $express->query('SELECT title, price_label, price_amount, is_active FROM offers ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
expect((int) $states[2]['is_active'] === 0, 'L’offre express doit être désactivée.');
expect($states[0]['price_label'] === '500 €' && (float) $states[0]['price_amount'] === 500.0, 'Le prix du site doit être mis à jour à 500 €.');
expect($states[1]['price_label'] === '1 200 €' && (float) $states[1]['price_amount'] === 1200.0, 'Le prix du forfait application doit être mis à jour à 1 200 €.');

$existing = new CatalogTestDatabase();
$existing->exec("INSERT INTO app_flags VALUES ('offers_packages_2026'), ('offers_price_ranges_2026'), ('offers_round_price_ranges_2026'), ('offers_fixed_prices_2026'), ('offers_prices_2026_v2')");
$insert = $existing->prepare('INSERT INTO offers (id, title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insert->execute([1, 'Site vitrine sur mesure', '', '1 900 €', '', '', 10, 'vitrine', 1900, 1]);
$insert->execute([2, 'Site vitrine et application sur mesure', '', '3 900 €', '', '', 20, 'application', 3900, 1]);
$insert->execute([3, 'Site vitrine sur mesure', '', 'Prix personnalisé', '', '', 30, 'vitrine', 1900, 1]);
$insert->execute([4, 'Site vitrine sur mesure', '', '1 900 €', '', '', 40, 'vitrine', 1900, 0]);
$existing->exec("INSERT INTO projects VALUES (1, 1, 'historique')");
migrate_offer_catalog($existing);
$prices = $existing->query('SELECT price_label, price_amount FROM offers ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
expect($prices[0]['price_label'] === '500 €' && (float) $prices[0]['price_amount'] === 500.0, 'Le site existant doit passer à 500 €.');
expect($prices[1]['price_label'] === '1 200 €' && (float) $prices[1]['price_amount'] === 1200.0, 'Le forfait combiné existant doit passer à 1 200 €.');
expect($prices[2]['price_label'] === 'Prix personnalisé' && (float) $prices[2]['price_amount'] === 1900.0, 'Un prix personnalisé doit être préservé.');
expect($prices[3]['price_label'] === '1 900 €' && (float) $prices[3]['price_amount'] === 1900.0, 'Une offre archivée doit être préservée.');
expect($existing->query('SELECT estimate_snapshot FROM projects WHERE id = 1')->fetchColumn() === 'historique', 'Les projets existants doivent être préservés.');
$existing->exec("UPDATE offers SET price_label = 'Prix personnalisé', price_amount = 800 WHERE id = 1");
migrate_offer_catalog($existing);
expect((float) $existing->query('SELECT price_amount FROM offers WHERE id = 1')->fetchColumn() === 800.0, 'Une modification ultérieure doit être conservée.');

echo "Offer catalog migration tests passed.\n";
