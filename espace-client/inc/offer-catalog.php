<?php
declare(strict_types=1);

function migrate_offer_catalog(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $flag = $pdo->prepare('INSERT IGNORE INTO app_flags (name) VALUES (?)');
        $flag->execute(['offers_packages_2026']);
        if ($flag->rowCount() === 1) {
            $pdo->exec('UPDATE offers SET is_active = 0');
            $insert = $pdo->prepare('INSERT INTO offers (title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
            $insert->execute([
                'Site vitrine sur mesure',
                'Une présence en ligne claire et moderne pour présenter votre activité et favoriser la prise de contact.',
                '500 €',
                '',
                "Accompagnement stratégique dès le cadrage\nAnalyse de vos objectifs et de votre cible\nArborescence et design sur mesure\nSite responsive, de 3 à 5 pages\nContenus, formulaire, SEO technique et sécurité\nMise en ligne et formation",
                10,
                'vitrine',
                500,
            ]);
            $insert->execute([
                'Site vitrine et application sur mesure',
                'Un site vitrine et une application adaptés à vos besoins pour développer votre visibilité et digitaliser votre activité.',
                '1 200 €',
                '',
                "Accompagnement stratégique tout au long du projet\nSite vitrine responsive de 3 à 5 pages\nApplication web simple : jusqu’à 3 écrans et 1 fonctionnalité métier\nConnexion sécurisée si nécessaire\nTests, mise en ligne et formation",
                20,
                'application',
                1200,
            ]);
        }
        $flag->execute(['offers_price_ranges_2026']);
        if ($flag->rowCount() === 1) {
            $update = $pdo->prepare('UPDATE offers SET price_label = ? WHERE is_active = 1 AND service = ? AND title = ? AND price_label = ?');
            $update->execute(['De 1 199 € à 1 499 €', 'vitrine', 'Site vitrine sur mesure', 'De 1 200 € à 1 500,01 €']);
            $update->execute(['De 2 499 € à 2 999 €', 'application', 'Site vitrine et application sur mesure', 'De 2 500 € à 3 000 €']);
        }
        $flag->execute(['offers_round_price_ranges_2026']);
        if ($flag->rowCount() === 1) {
            $update = $pdo->prepare('UPDATE offers SET price_label = ? WHERE is_active = 1 AND service = ? AND title = ? AND price_label = ?');
            $update->execute(['De 1 200 € à 1 500 €', 'vitrine', 'Site vitrine sur mesure', 'De 1 199 € à 1 499 €']);
            $update->execute(['De 2 500 € à 3 000 €', 'application', 'Site vitrine et application sur mesure', 'De 2 499 € à 2 999 €']);
        }
        $flag->execute(['offers_fixed_prices_2026']);
        if ($flag->rowCount() === 1) {
            $update = $pdo->prepare('UPDATE offers SET price_label = ?, price_amount = ? WHERE is_active = 1 AND service = ? AND title = ? AND price_label = ? AND price_amount IS NULL');
            $update->execute(['1 500 €', 1500, 'vitrine', 'Site vitrine sur mesure', 'De 1 200 € à 1 500 €']);
            $update->execute(['3 000 €', 3000, 'application', 'Site vitrine et application sur mesure', 'De 2 500 € à 3 000 €']);
            $features = $pdo->prepare('UPDATE offers SET features = ? WHERE is_active = 1 AND service = ? AND title = ? AND features = ?');
            $features->execute([
                "Accompagnement stratégique tout au long du projet\nSite vitrine responsive de 3 à 5 pages\nApplication web simple : jusqu’à 3 écrans et 1 fonctionnalité métier\nConnexion sécurisée si nécessaire\nTests, mise en ligne et formation",
                'application',
                'Site vitrine et application sur mesure',
                "Accompagnement stratégique tout au long du projet\nSite vitrine sur mesure\nCadrage fonctionnel et maquettes\nFonctionnalités adaptées à vos processus\nTests, mise en ligne et formation",
            ]);
        }
        $flag->execute(['offers_prices_2026_v2']);
        if ($flag->rowCount() === 1) {
            $deactivate = $pdo->prepare('UPDATE offers SET is_active = 0 WHERE title = ? AND service = ? AND price_amount = 500');
            $deactivate->execute(['Application express', 'application']);

            $updateVitrine = $pdo->prepare('UPDATE offers SET price_label = ?, price_amount = ? WHERE is_active = 1 AND service = ? AND title = ? AND price_label <> ? AND (price_amount IS NULL OR price_amount IN (500, 1200, 1500, 3000))');
            $updateVitrine->execute(['500 €', 500, 'vitrine', 'Site vitrine sur mesure', 'Prix personnalisé']);
            $updateApplication = $pdo->prepare('UPDATE offers SET price_label = ?, price_amount = ? WHERE is_active = 1 AND service = ? AND title = ? AND price_label <> ? AND (price_amount IS NULL OR price_amount IN (500, 1200, 1500, 3000))');
            $updateApplication->execute(['1 200 €', 1200, 'application', 'Site vitrine et application sur mesure', 'Prix personnalisé']);
        }
        $flag->execute(['offers_prices_500_1200_2026']);
        if ($flag->rowCount() === 1) {
            $update = $pdo->prepare('UPDATE offers SET price_label = ?, price_amount = ? WHERE is_active = 1 AND service = ? AND title = ? AND price_label = ? AND price_amount = ?');
            $update->execute(['500 €', 500, 'vitrine', 'Site vitrine sur mesure', '1 900 €', 1900]);
            $update->execute(['1 200 €', 1200, 'application', 'Site vitrine et application sur mesure', '3 900 €', 3900]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
