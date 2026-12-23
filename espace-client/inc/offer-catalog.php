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
            $insert = $pdo->prepare('INSERT INTO offers (title, description, price_label, delay_label, features, sort_order, service, price_amount, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, 1)');
            $insert->execute([
                'Site vitrine sur mesure',
                'Une présence en ligne claire et moderne pour présenter votre activité et favoriser la prise de contact.',
                'De 1 200 € à 1 500 €',
                '',
                "Accompagnement stratégique dès le cadrage\nAnalyse de vos objectifs et de votre cible\nArborescence et design sur mesure\nSite responsive, de 3 à 5 pages\nContenus, formulaire, SEO technique et sécurité\nMise en ligne et formation",
                10,
                'vitrine',
            ]);
            $insert->execute([
                'Site vitrine et application sur mesure',
                'Un site vitrine et une application adaptés à vos besoins pour développer votre visibilité et digitaliser votre activité.',
                'De 2 500 € à 3 000 €',
                '',
                "Accompagnement stratégique tout au long du projet\nSite vitrine sur mesure\nCadrage fonctionnel et maquettes\nFonctionnalités adaptées à vos processus\nTests, mise en ligne et formation",
                20,
                'application',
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
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
