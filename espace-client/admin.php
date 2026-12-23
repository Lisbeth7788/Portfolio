<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/admin-prices.php';
require_once __DIR__ . '/inc/project-deadlines.php';
require_once __DIR__ . '/inc/public-contact.php';

$admin = require_login('admin');
$pdo = db();
ensure_crm_columns();
ensure_offers_schema();
ensure_messages_table();
ensure_reviews_table();
ensure_public_contacts_table($pdo);
ensure_first_order_promotions_table($pdo);

$message = '';
$error = '';
$invalidDueDate = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'contact_handled') {
        $stmt = $pdo->prepare('UPDATE public_contacts SET handled_at = NOW() WHERE id = ? AND handled_at IS NULL');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            $message = 'Demande marquée comme traitée.';
        } else {
            $error = 'Cette demande est déjà traitée ou introuvable. Rechargez la page pour vérifier son statut.';
        }
    } elseif ($action === 'contact_reopen') {
        $stmt = $pdo->prepare('UPDATE public_contacts SET handled_at = NULL WHERE id = ? AND handled_at IS NOT NULL');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            $message = 'Demande remise à traiter.';
        } else {
            $error = 'Cette demande est déjà à traiter ou introuvable. Rechargez la page pour vérifier son statut.';
        }
    } elseif ($action === 'contact_delete') {
        $pdo->prepare('DELETE FROM public_contacts WHERE id = ?')->execute([$id]);
        $message = 'Demande supprimée.';
    } elseif ($action === 'completed_receipts') {
        header('Content-Type: application/json; charset=utf-8');
        if (!ONLINE_PAYMENTS_ENABLED) {
            http_response_code(403);
            echo json_encode(['error' => 'Les paiements en ligne sont désactivés.']);
            exit;
        }
        $ids = $pdo->query("SELECT id FROM projects WHERE status = 'termine'")->fetchAll(PDO::FETCH_COLUMN);
        session_write_close();
        echo json_encode(completed_stripe_receipts($ids));
        exit;
    } elseif ($action === 'mark_client_seen') {
        header('Content-Type: application/json; charset=utf-8');
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND (role = 'client' OR
            (role = 'admin' AND EXISTS (SELECT 1 FROM projects p WHERE p.user_id = users.id)))");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Client introuvable.']);
        } else {
            $pdo->prepare('UPDATE projects SET admin_seen = 1 WHERE user_id = ? AND admin_seen = 0')->execute([$id]);
            $remaining = (int) $pdo->query('SELECT COUNT(*) FROM projects WHERE admin_seen = 0')->fetchColumn();
            echo json_encode(['remaining' => $remaining]);
        }
        exit;
    } elseif ($action === 'save_project') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $delay = trim((string) ($_POST['delay_label'] ?? ''));
        $hasDueDate = array_key_exists('due_date', $_POST);
        $dueDate = trim((string) ($_POST['due_date'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'demande');
        $userId = (int) ($_POST['user_id'] ?? 0);
        $service = (string) ($_POST['service'] ?? '');
        $budget = (string) ($_POST['budget'] ?? '');
        $wanted = (string) ($_POST['wanted_delay'] ?? '');
        $options = posted_options();
        $note = mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 3000);
        $priceRaw = str_replace([' ', ','], ['', '.'], trim((string) ($_POST['price'] ?? '')));
        $price = $priceRaw === '' ? null : $priceRaw;
        if ($title === '' || mb_strlen($title) > 150 || mb_strlen($description) > 3000 || mb_strlen($delay) > 80 || !isset(PROJECT_STATUSES[$status])
            || ($service !== '' && !isset(SERVICES[$service])) || !isset(BUDGETS[$budget]) || !isset(WANTED_DELAYS[$wanted])) {
            $error = 'Titre obligatoire (150 caractères max.), précisions limitées à 3000 caractères et délai à 80 caractères.';
        } elseif ($price !== null && (!is_numeric($price) || (float) $price < 0 || (float) $price > 9999999)) {
            $error = 'Prix invalide.';
        } elseif ($dueDate !== '' && !valid_project_deadline($dueDate)) {
            $error = 'Date d’échéance invalide. Choisissez une date valide ou laissez le champ vide.';
            $invalidDueDate = true;
        } else {
            $dueDate = $dueDate === '' ? null : $dueDate;
            $uid = $userId > 0 ? $userId : null;
            if ($id > 0) {
                $pdo->beginTransaction();
                $lock = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
                $lock->execute([$id]);
                $current = $lock->fetch();
                if (!$current) {
                    $pdo->rollBack();
                    $error = 'Projet introuvable.';
                } elseif (!hash_equals(hash('sha256', (string) $current['description']), (string) ($_POST['description_version'] ?? ''))) {
                    $pdo->rollBack();
                    $error = 'Les précisions ont changé depuis l’ouverture de cette page. Vérifiez-les avant de réenregistrer le projet.';
                } elseif ($current['user_id'] !== null && (int) $current['user_id'] !== (int) $uid && trim((string) $current['description']) !== '') {
                    $pdo->rollBack();
                    $error = 'Pour protéger les informations du client, effacez d’abord ses précisions avant de réattribuer le projet.';
                } else {
                    $snapshot = $current['estimate_snapshot'];
                    $oldOptions = array_values(array_filter(explode(',', (string) $current['options']), 'strlen'));
                    $newOptions = array_values(array_filter(explode(',', $options), 'strlen'));
                    $optionsChanged = (bool) (array_diff($oldOptions, $newOptions) || array_diff($newOptions, $oldOptions));
                    if (!$optionsChanged) {
                        $options = (string) $current['options'];
                    }
                    if ($snapshot !== null && (!is_string($_POST['options_version'] ?? null)
                        || !hash_equals(estimate_options_version($current), $_POST['options_version']))) {
                        $error = 'Les options ont changé ou ne peuvent plus être modifiées. Rechargez la fiche et vérifiez le statut.';
                    } elseif ($snapshot !== null && $optionsChanged) {
                        if (!in_array($current['status'], ['brouillon', 'demande'], true)
                            || $current['stripe_session'] !== null || $current['confirmed_payment_session'] !== null) {
                            $error = 'Les options ont changé ou ne peuvent plus être modifiées. Rechargez la fiche et vérifiez le statut.';
                        } else {
                            try {
                                $previous = decode_estimate_snapshot((string) $snapshot);
                                $estimate = update_estimate_options((string) $snapshot, (string) $current['options'], $options);
                                $snapshot = json_encode($estimate, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                                $oldPrice = estimate_project_price($previous);
                                if (($current['price'] === null && $oldPrice === null && $price === null)
                                    || ($current['price'] !== null && $oldPrice !== null && $price !== null
                                        && payment_cents($current['price']) === payment_cents($oldPrice)
                                        && payment_cents($price) === payment_cents($current['price']))) {
                                    $price = estimate_project_price($estimate);
                                }
                            } catch (JsonException | UnexpectedValueException $exception) {
                                error_log('Modification des options impossible : ' . $exception->getMessage());
                                $error = 'Cette estimation ne peut pas être modifiée. Vérifiez le projet avec le client.';
                            }
                        }
                    }
                    if ($error === '') {
                        [$price, $error] = prepare_first_order_promotion($pdo, $id, $uid, $price, $status,
                            $current['user_id'] === null ? null : (int) $current['user_id']);
                    }
                    $candidate = $current;
                    $candidate['user_id'] = $uid;
                    $candidate['price'] = $price;
                    $candidate['status'] = $status;
                    if ($error === '' && in_array($current['status'], ['accepte', 'paye', 'encours', 'termine'], true)
                        && ((int) $current['user_id'] !== (int) $uid || payment_cents($current['price']) !== payment_cents($price))) {
                        $error = 'Le client ou le prix ne peut pas être modifié après le début du projet.';
                    }
                    if ($error === '') {
                        $error = active_checkout_change_error($current, $candidate);
                    }
                    if ($error === '') {
                        $candidate['status'] = $current['status'];
                        $error = project_status_error($candidate, $status);
                    }
                    if ($error !== '') {
                        $pdo->rollBack();
                    } else {
                        if (!$hasDueDate) {
                            $dueDate = $current['due_date'];
                        }
                        $changedPayment = (int) $current['user_id'] !== (int) $uid
                            || payment_cents($current['price']) !== payment_cents($price);
                        $pdo->prepare('UPDATE messages SET project_id = NULL WHERE project_id = ? AND (user_id <> ? OR ? IS NULL)')
                            ->execute([$id, $uid, $uid]);
                        $ownerChanged = (int) $current['user_id'] !== (int) $uid;
                        $pdo->prepare('UPDATE projects SET user_id = ?, title = ?, description = ?, price = ?, delay_label = ?, due_date = ?, status = ?, service = ?, options = ?, budget = ?, wanted_delay = ?, admin_note = ?, stripe_session = ?, confirmed_payment_session = ?, confirmed_payment_amount = ?, confirmed_payment_user_id = ?, offer_id = ?, estimate_snapshot = ? WHERE id = ?')
                            ->execute([$uid, $title, $description, $price, $delay, $dueDate, $status, $service, $options, $budget, $wanted, $note,
                                $changedPayment ? null : $current['stripe_session'],
                                $changedPayment ? null : $current['confirmed_payment_session'],
                                $changedPayment ? null : $current['confirmed_payment_amount'],
                                $changedPayment ? null : $current['confirmed_payment_user_id'],
                                $ownerChanged ? null : $current['offer_id'], $ownerChanged ? null : $snapshot, $id]);
                        $pdo->commit();
                        $message = 'Projet enregistré.';
                        if ($uid && ((int) $current['user_id'] !== $uid
                            || $current['status'] !== $status || payment_cents($current['price']) !== payment_cents($price) || $current['delay_label'] !== $delay || $optionsChanged)
                            && !notify_client($uid, 'project_update', 'dashboard.php?projet=' . $id)) {
                            $error = 'Le projet est enregistré, mais la notification e-mail a échoué. Prévenez le client autrement.';
                        }
                    }
                }
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO projects (user_id, title, description, price, delay_label, due_date, status, service, options, budget, wanted_delay, admin_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$uid, $title, $description, $price, $delay, $dueDate, $status, $service, $options, $budget, $wanted, $note]);
                $newProjectId = (int) $pdo->lastInsertId();
                [$price, $error] = prepare_first_order_promotion($pdo, $newProjectId, $uid, $price, $status);
                if ($error === '') {
                    $error = project_status_error(['user_id' => $uid, 'price' => $price], $status);
                }
                if ($error !== '') {
                    $pdo->rollBack();
                } else {
                    $pdo->prepare('UPDATE projects SET price = ? WHERE id = ?')->execute([$price, $newProjectId]);
                    $pdo->commit();
                    $message = 'Projet ajouté.';
                    if ($uid && !notify_client($uid, 'project_new', 'dashboard.php?projet=' . $newProjectId)) {
                        $error = 'Le projet est enregistré, mais la notification e-mail a échoué. Prévenez le client autrement.';
                    }
                }
            }
        }
    } elseif (in_array($action, ['set_status', 'reopen_quote'], true)) {
        $status = $action === 'reopen_quote' ? 'demande' : (string) ($_POST['status'] ?? '');
        if (!isset(PROJECT_STATUSES[$status])) {
            $error = 'Choisissez un statut valide.';
        } else {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current) {
                $pdo->rollBack();
                $error = 'Projet introuvable.';
            } else {
                if ($action === 'reopen_quote') {
                    $confirmed = $pdo->prepare('SELECT confirmed_at FROM first_order_promotions WHERE project_id = ? FOR UPDATE');
                    $confirmed->execute([$id]);
                    if (!in_array($current['status'], ['apayer', 'refuse'], true)
                        || !empty($current['confirmed_payment_session']) || $confirmed->fetchColumn()
                        || (!empty($current['stripe_session']) && ($current['status'] !== 'apayer'
                            || !str_starts_with((string) $current['stripe_session'], 'cs_')))) {
                        $error = 'Ce devis ne peut pas être remis à préparer. Vérifiez son statut et les éventuelles confirmations.';
                    }
                }
                $promoQuery = $pdo->prepare('SELECT original_amount FROM first_order_promotions WHERE project_id = ?');
                $promoQuery->execute([$id]);
                $basePrice = $promoQuery->fetchColumn();
                $basePrice = $basePrice === false ? $current['price'] : $basePrice;
                $newPrice = $current['price'];
                if ($error === '') {
                    if ($action === 'reopen_quote') {
                        release_unconfirmed_promotion($pdo, $id);
                    }
                    [$newPrice, $error] = prepare_first_order_promotion($pdo, $id, $current['user_id'] === null ? null : (int) $current['user_id'], $basePrice, $status,
                        $current['user_id'] === null ? null : (int) $current['user_id']);
                }
                $candidate = $current;
                $candidate['status'] = $status;
                $candidate['price'] = $newPrice;
                if ($error === '') {
                    $error = active_checkout_change_error($current, $candidate);
                }
                if ($error === '') {
                    $candidate['status'] = $current['status'];
                    $error = project_status_error($candidate, $status);
                }
                if ($error !== '') {
                    $pdo->rollBack();
                } else {
                    $pdo->prepare('UPDATE projects SET status = ?, price = ?, stripe_session = ? WHERE id = ?')
                        ->execute([$status, $newPrice, $action === 'reopen_quote' ? null : $current['stripe_session'], $id]);
                    $pdo->commit();
                    $message = 'Statut mis à jour : ' . PROJECT_STATUSES[$status] . '.';
                    if ($current['user_id'] && $current['status'] !== $status
                        && !notify_client((int) $current['user_id'], 'project_update', 'dashboard.php?projet=' . $id)) {
                        $error = 'Le statut est enregistré, mais la notification e-mail a échoué. Prévenez le client autrement.';
                    }
                }
            }
        }
    } elseif ($action === 'confirm_first_order') {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $current = $stmt->fetch();
        $stmt = $pdo->prepare('SELECT * FROM first_order_promotions WHERE project_id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $promotion = $stmt->fetch();
        if (!$current || !$promotion || $promotion['confirmed_at'] !== null
            || $current['status'] !== 'apayer' || (int) $current['user_id'] !== (int) $promotion['user_id']
            || payment_cents($current['price']) !== payment_cents(promotion_amount((string) $promotion['original_amount']))
            || !is_string($_POST['promotion_version'] ?? null)
            || !hash_equals(first_order_version($current, $promotion), $_POST['promotion_version'])) {
            $pdo->rollBack();
            $error = 'Ce devis ne peut pas être confirmé. Vérifiez son statut et son montant.';
        } else {
            $pdo->prepare('UPDATE first_order_promotions SET confirmed_at = NOW() WHERE user_id = ?')->execute([$promotion['user_id']]);
            $pdo->commit();
            $message = 'Première commande confirmée. La remise est définitivement utilisée ; cela ne confirme aucun paiement.';
            if (!notify_client((int) $promotion['user_id'], 'project_update', 'dashboard.php?projet=' . $id)) {
                $error = 'La commande est confirmée, mais la notification e-mail a échoué. Prévenez le client autrement.';
            }
        }
    } elseif ($action === 'delete_project') {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
        $lock->execute([$id]);
        $current = $lock->fetch();
        if (!$current) {
            $pdo->rollBack();
            $error = 'Projet introuvable.';
        } else {
            $error = active_checkout_change_error($current, ['status' => 'deleted']);
            if ($error !== '') {
                $pdo->rollBack();
            } else {
                release_unconfirmed_promotion($pdo, $id);
                $pdo->prepare('UPDATE messages SET project_id = NULL WHERE project_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
                $pdo->commit();
                $message = 'Projet supprimé. Les messages restent dans la conversation générale.';
            }
        }
    } elseif ($action === 'save_client_notes') {
        $pdo->prepare("UPDATE users SET admin_notes = ? WHERE id = ? AND role = 'client'")
            ->execute([mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 5000), $id]);
        $message = 'Notes enregistrées.';
    } elseif ($action === 'toggle_client') {
        $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = 'client'")->execute([$id]);
        $message = 'Compte mis à jour.';
    } elseif ($action === 'delete_client') {
        ensure_reviews_table();
        ensure_activity_table();
        ensure_client_preferences_table($pdo);
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'client' FOR UPDATE");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            $pdo->rollBack();
            $error = 'Ce compte client est introuvable.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM projects WHERE user_id = ? FOR UPDATE');
            $stmt->execute([$id]);
            foreach ($stmt->fetchAll() as $clientProject) {
                $error = active_checkout_change_error($clientProject, ['status' => 'deleted']);
                if ($error !== '') {
                    break;
                }
            }
            if ($error !== '') {
                $pdo->rollBack();
            } else {
                $pdo->prepare('DELETE FROM messages WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM reviews WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM user_activity WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM client_preferences WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM first_order_promotions WHERE user_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM projects WHERE user_id = ?')->execute([$id]);
                $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'client'")->execute([$id]);
                $pdo->commit();
                $message = 'Client supprimé.';
            }
        }
    } elseif ($action === 'save_offer') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = trim((string) ($_POST['price_label'] ?? ''));
        $order = (int) ($_POST['sort_order'] ?? 0);
        $delay = mb_substr(trim((string) ($_POST['delay_label'] ?? '')), 0, 80);
        $features = mb_substr(trim((string) ($_POST['features'] ?? '')), 0, 1500);
        $amount = admin_price((string) ($_POST['price_amount'] ?? ''));
        $offerService = isset(SERVICES[$_POST['service'] ?? '']) ? (string) $_POST['service'] : '';
        if ($title === '' || $price === '' || mb_strlen($title) > 120 || mb_strlen($description) > 500 || mb_strlen($price) > 80) {
            $error = 'Titre et prix sont obligatoires (longueurs limitées).';
        } elseif ($amount === false) {
            $error = 'Prix de base invalide : indiquez un montant positif ou nul, ou laissez le champ vide pour un devis.';
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE offers SET title = ?, description = ?, price_label = ?, delay_label = ?, features = ?, sort_order = ?, service = ?, price_amount = ? WHERE id = ?')->execute([$title, $description, $price, $delay, $features, $order, $offerService, $amount, $id]);
            $message = 'Tarif mis à jour.';
        } else {
            $pdo->prepare('INSERT INTO offers (title, description, price_label, delay_label, features, sort_order, service, price_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$title, $description, $price, $delay, $features, $order, $offerService, $amount]);
            $message = 'Tarif ajouté.';
        }
    } elseif ($action === 'save_option_prices') {
        $prices = [];
        foreach (PROJECT_OPTIONS as $key => $label) {
            $prices[$key] = admin_price((string) ($_POST['opt'][$key] ?? ''));
            if ($prices[$key] === false) {
                $error = 'Prix invalide pour « ' . $label . ' » : indiquez un montant positif ou nul, ou laissez le champ vide pour un devis. Aucun prix n’a été enregistré.';
                break;
            }
        }
        if ($error === '') {
            $pdo->beginTransaction();
            $save = $pdo->prepare('REPLACE INTO option_prices (opt_key, amount) VALUES (?, ?)');
            $delete = $pdo->prepare('DELETE FROM option_prices WHERE opt_key = ?');
            foreach ($prices as $key => $amount) {
                if ($amount === null) {
                    $delete->execute([$key]);
                } else {
                    $save->execute([$key, $amount]);
                }
            }
            $pdo->commit();
            $message = 'Prix des options enregistrés.';
        }
    } elseif ($action === 'delete_offer') {
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([$id]);
        $message = 'Tarif supprimé.';
    }
}

$tab = in_array($_GET['tab'] ?? '', ['projet', 'clients', 'client', 'tarifs', 'contacts'], true) ? $_GET['tab'] : (($_GET['tab'] ?? '') === 'projets' ? 'clients' : 'accueil');
$itemId = (int) ($_GET['id'] ?? 0);

$clients = $pdo->query("SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at FROM users u
    WHERE u.role = 'client' OR (u.role = 'admin' AND EXISTS (SELECT 1 FROM projects p WHERE p.user_id = u.id))
    ORDER BY u.name, u.id")->fetchAll();
$clientNames = array_column($clients, 'name', 'id');
$clientRoles = array_column($clients, 'role', 'id');
$projects = $pdo->query('SELECT p.*, u.name AS client_name, u.email AS client_email, f.confirmed_at AS promotion_confirmed_at
    FROM projects p LEFT JOIN users u ON u.id = p.user_id
    LEFT JOIN first_order_promotions f ON f.project_id = p.id ORDER BY p.created_at DESC, p.id DESC')->fetchAll();
$offers = $pdo->query('SELECT id, title, description, price_label, delay_label, features, sort_order, service, price_amount FROM offers WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$unread = unread_count($admin);

$quoteTasks = [];
$paidTasks = [];
$unverifiedPaid = 0;
$unreadConversations = [];
$deadlineTasks = [];
$publicContactCount = (int) $pdo->query('SELECT COUNT(*) FROM public_contacts WHERE handled_at IS NULL')->fetchColumn();
$pendingReviews = $tab === 'accueil' ? (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'attente'")->fetchColumn() : 0;
$publicContacts = $tab === 'contacts'
    ? $pdo->query('SELECT id, name, email, project, message, created_at, handled_at FROM public_contacts ORDER BY handled_at IS NOT NULL, created_at DESC, id DESC')->fetchAll()
    : [];
$recentContacts = $tab === 'accueil'
    ? $pdo->query('SELECT name, project, created_at FROM public_contacts WHERE handled_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 3')->fetchAll()
    : [];
$today = new DateTimeImmutable('today', new DateTimeZone('Europe/Paris'));
if ($tab === 'accueil') {
    foreach (array_reverse($projects) as $p) {
        $deadlineAlert = project_deadline_alert($p, $today);
        if ($deadlineAlert !== null) {
            $deadlineTasks[] = ['project' => $p, 'alert' => $deadlineAlert];
        }
        if ($p['status'] === 'demande') {
            $quoteTasks[] = $p;
        } elseif ($p['status'] === 'paye') {
            $mode = project_recorded_payment_mode($p);
            if ($mode === 'unconfirmed') {
                $unverifiedPaid++;
            } else {
                $paidTasks[] = ['project' => $p, 'mode' => $mode];
            }
        }
    }
    usort($deadlineTasks, static fn ($a, $b) => strcmp($a['project']['due_date'], $b['project']['due_date']) ?: ($a['project']['id'] <=> $b['project']['id']));
    if ($unread > 0) {
        $unreadConversations = $pdo->query("SELECT m.user_id, m.project_id, u.name AS client_name,
                p.id AS valid_project_id, p.title AS project_title, COUNT(*) AS unread_count, MIN(m.created_at) AS first_unread
            FROM messages m
            JOIN users u ON u.id = m.user_id
            LEFT JOIN projects p ON p.id = m.project_id AND p.user_id = m.user_id
            WHERE m.sender = 'client' AND m.read_at IS NULL
                AND ((u.role = 'client' AND u.password_hash IS NOT NULL) OR u.role = 'admin')
            GROUP BY m.user_id, m.project_id, u.name, p.id, p.title
            ORDER BY first_unread, m.user_id, m.project_id LIMIT 3")->fetchAll();
    }
}

$count = array_fill_keys(array_keys(PROJECT_STATUSES), 0);
$newCount = 0;
$revenue = 0.0;
$pricedProjects = 0;
$unpricedProjects = 0;
$activeStatuses = ['accepte', 'paye', 'encours'];
$revenueStatuses = ['accepte', 'paye', 'encours', 'termine'];
foreach ($projects as $p) {
    if (!$p['admin_seen']) {
        $newCount++;
    }
    $count[$p['status']] = ($count[$p['status']] ?? 0) + 1;
    if (in_array($p['status'], $revenueStatuses, true)) {
        if ($p['price'] === null || $p['price'] === '') {
            $unpricedProjects++;
        } else {
            $revenue += (float) $p['price'];
            $pricedProjects++;
        }
    }
}

$project = null;
$projectPromotion = null;
$client = null;
if ($tab === 'projet' && $itemId > 0) {
    foreach ($projects as $p) {
        if ((int) $p['id'] === $itemId) {
            $project = $p;
            if (!$p['admin_seen']) {
                $pdo->prepare('UPDATE projects SET admin_seen = 1 WHERE id = ?')->execute([$itemId]);
            }
        }
        if ($project) {
            $stmt = $pdo->prepare('SELECT user_id, original_amount, confirmed_at FROM first_order_promotions WHERE project_id = ?');
            $stmt->execute([$itemId]);
            $projectPromotion = $stmt->fetch() ?: null;
        }
    }
}
if ($tab === 'client') {
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.role, u.is_active, u.admin_notes, u.created_at, u.password_hash IS NOT NULL AS activated
        FROM users u WHERE u.id = ? AND (u.role = 'client' OR
        (u.role = 'admin' AND EXISTS (SELECT 1 FROM projects p WHERE p.user_id = u.id)))");
    $stmt->execute([$itemId]);
    $client = $stmt->fetch() ?: null;
    if (!$client) {
        $tab = 'clients';
    } else {
        $pdo->prepare('UPDATE projects SET admin_seen = 1 WHERE user_id = ? AND admin_seen = 0')->execute([$itemId]);
        $stmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(sender = 'client') AS sent, MAX(created_at) AS last_at FROM messages WHERE user_id = ?");
        $stmt->execute([$itemId]);
        $msgStats = $stmt->fetch();
        $interests = [];
        foreach ($projects as $p) {
            if ((int) $p['user_id'] !== (int) $itemId) {
                continue;
            }
            if (isset(SERVICES[$p['service']])) {
                $interests[SERVICES[$p['service']]] = ($interests[SERVICES[$p['service']]] ?? 0) + 1;
            }
            foreach (explode(',', (string) $p['options']) as $k) {
                if (isset(PROJECT_OPTIONS[$k])) {
                    $interests[PROJECT_OPTIONS[$k]] = ($interests[PROJECT_OPTIONS[$k]] ?? 0) + 1;
                }
            }
        }
        arsort($interests);
    }
}

$filter = (string) ($_GET['status'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));

$self = 'admin.php' . ($tab === 'accueil' ? '' : '?tab=' . $tab . ($itemId > 0 && in_array($tab, ['projet', 'client'], true) ? '&id=' . $itemId : ''));

function request_summary(array $p): string
{
    $rows = [
        'Type' => SERVICES[$p['service']] ?? '—',
        'Options' => option_labels((string) $p['options']),
        'Budget' => BUDGETS[$p['budget']] ?? '—',
        'Délai souhaité' => WANTED_DELAYS[$p['wanted_delay']] ?? '—',
    ];
    $html = '<dl class="facts">';
    foreach ($rows as $k => $v) {
        $html .= '<dt>' . e($k) . '</dt><dd>' . e($v === '' ? '—' : $v) . '</dd>';
    }
    return $html . '</dl>';
}

function pill(string $s, ?array $project = null): string
{
    return '<span class="pill st-' . e($s) . '">' . e($project ? project_status_label($project) : (PROJECT_STATUSES[$s] ?? $s)) . '</span>';
}

function deadline_label(?string $date): string
{
    return $date !== null && valid_project_deadline($date)
        ? substr($date, 8, 2) . '/' . substr($date, 5, 2) . '/' . substr($date, 0, 4)
        : 'Non renseignée';
}

function status_form(array $project, string $action): string
{
    $html = '<form class="project-status" method="post" action="' . e($action) . '">'
        . csrf_field() . '<input type="hidden" name="id" value="' . (int) $project['id'] . '">'
        . '<input type="hidden" name="action" value="set_status">'
        . '<label>Modifier le statut <select name="status" aria-label="Statut du projet ' . e($project['title']) . '">';
    if (!isset(PROJECT_STATUSES[$project['status']])) {
        $html .= '<option value="" selected disabled>Choisir un statut</option>';
    }
    foreach (PROJECT_STATUSES as $key => $label) {
        $html .= '<option value="' . e($key) . '"' . ($project['status'] === $key ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html . '</select></label><button class="btn" type="submit">Enregistrer le statut</button></form>'
        . reopen_quote_form($project, $action);
}

function reopen_quote_form(array $project, string $action): string
{
    if (!in_array($project['status'], ['apayer', 'refuse'], true)
        || !empty($project['confirmed_payment_session']) || !empty($project['promotion_confirmed_at'])
        || (!empty($project['stripe_session']) && ($project['status'] !== 'apayer'
            || !str_starts_with((string) $project['stripe_session'], 'cs_')))) {
        return '';
    }
    return '<form method="post" action="' . e($action) . '" class="reopen-quote">'
        . csrf_field() . '<input type="hidden" name="id" value="' . (int) $project['id'] . '">'
        . '<button class="btn ghost-dark" name="action" value="reopen_quote">Remettre le devis à préparer</button></form>';
}

function confirm_delete(string $action, int $id, string $self, string $label = 'Supprimer', string $explanation = ''): string
{
    return '<form method="post" action="' . e($self) . '" class="row">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">'
        . '<details class="confirm"><summary class="btn danger">' . e($label) . '</summary>'
        . ($explanation !== '' ? '<p class="small">' . e($explanation) . '</p>' : '')
        . '<button class="btn danger" name="action" value="' . e($action) . '">Confirmer la suppression</button></details></form>';
}

$deleteProjectExplanation = 'Suppression définitive du projet, de son prix et de son statut. Les messages restent dans la conversation générale.';

function render_admin_client_project(array $project, string $action, int $updatedId, string $deleteExplanation): void
{
    ?>
    <details class="project-card admin-client-project" id="admin-project-<?= (int) $project['id'] ?>"<?= $updatedId === (int) $project['id'] ? ' open' : '' ?>>
      <summary class="project-card-summary">
        <span class="project-card-title"><?= e($project['title']) ?></span>
        <?php if (!$project['admin_seen']): ?><span class="badge">Nouveau</span><?php endif; ?>
        <?= pill($project['status'], $project) ?>
        <span class="project-card-date">Créé le <time datetime="<?= e(substr((string) $project['created_at'], 0, 10)) ?>"><?= e((new DateTimeImmutable((string) $project['created_at']))->format('d/m/Y')) ?></time></span>
        <span class="project-card-date">Montant : <?= e(money($project['price'])) ?><?= $project['due_date'] ? ' · Échéance : ' . e(deadline_label($project['due_date'])) : '' ?></span>
        <span class="project-card-toggle">Voir les actions</span>
      </summary>
      <div class="project-card-content">
        <p><a href="admin.php?tab=projet&amp;id=<?= (int) $project['id'] ?>">Voir le projet et ses précisions</a></p>
        <p class="small"><?= e(SERVICES[$project['service']] ?? 'Type non précisé') ?><br>Options : <?= e(option_labels((string) $project['options'])) ?><br>Délai : <?= e($project['delay_label'] ?: '—') ?></p>
        <?= status_form($project, $action) ?>
        <?= confirm_delete('delete_project', (int) $project['id'], $action, 'Supprimer ce projet', $deleteExplanation) ?>
      </div>
    </details>
    <?php
}

page_header('Administration', $admin);
$on = static fn (array $tabs): string => in_array($tab, $tabs, true) ? ' class="on" aria-current="page"' : '';
?>
<?php if ($message): ?><div class="alert ok" role="status"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($tab === 'accueil'): ?>
<h1>Tableau de bord</h1>
<section aria-labelledby="h-inbox">
  <h2 id="h-inbox">À suivre</h2>
  <div class="admin-overview">
    <a class="admin-overview-item" href="admin.php?tab=clients&amp;status=demande"><strong><?= count($quoteTasks) ?></strong><span>Devis à préparer</span></a>
    <a class="admin-overview-item" href="admin.php?tab=contacts"><strong data-dashboard-contacts><?= $publicContactCount ?></strong><span>Contacts à traiter</span></a>
    <a class="admin-overview-item" href="messages.php"><strong data-dashboard-messages><?= (int) $unread ?></strong><span>Messages non lus</span></a>
    <a class="admin-overview-item" href="messages.php?avis=attente#avis"><strong><?= $pendingReviews ?></strong><span>Avis à valider</span></a>
  </div>
  <p class="small">Les contacts et les anciens messages restent distincts des projets. Actualisez la page pour mettre à jour les projets et les avis.</p>
</section>
<div class="admin-preview-grid">
<details class="panel admin-previews">
  <summary>Aperçu des contacts et messages à consulter</summary>
  <div class="todo-grid">
    <div>
      <h3>Contacts à traiter</h3>
      <?php if (!$recentContacts): ?><p class="small">Aucun contact à traiter.</p><?php else: ?>
      <ul><?php foreach ($recentContacts as $contact): ?><li><?= e($contact['name']) ?> · <?= e($contact['project']) ?><br><span class="small">Reçu le <?= e($contact['created_at']) ?></span></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <a href="admin.php?tab=contacts">Voir tous les contacts</a>
    </div>
    <div>
      <h3>Messages non lus</h3>
      <?php if (!$unreadConversations): ?><p class="small">Aucun message non lu.</p><?php else: ?>
      <ul><?php foreach ($unreadConversations as $conversation): ?>
        <li><?php if ($conversation['project_id'] === null || $conversation['valid_project_id']): ?>
          <a href="messages.php?client=<?= (int) $conversation['user_id'] ?><?= $conversation['project_id'] === null ? '' : '&amp;projet=' . (int) $conversation['valid_project_id'] ?>"><?= e($conversation['client_name']) ?> · <?= e($conversation['project_id'] === null ? 'Conversation générale' : $conversation['project_title']) ?></a>
          <?php else: ?>Conversation indisponible : projet introuvable.<?php endif; ?>
          <br><span class="small"><?= (int) $conversation['unread_count'] ?> message(s) non lu(s) · Depuis le <?= e($conversation['first_unread']) ?></span></li>
      <?php endforeach; ?></ul>
      <?php endif; ?>
      <a href="messages.php">Voir tous les messages et avis</a>
    </div>
  </div>
</details>
<details class="panel admin-deadlines"<?= $deadlineTasks ? ' open' : '' ?>>
      <summary>Échéances proches ou dépassées <span class="badge"><?= count($deadlineTasks) ?></span></summary>
      <?php if (!$deadlineTasks): ?><p class="small">Aucune échéance dans les trois prochains jours ni en retard.</p><?php else: ?>
      <ul>
        <?php foreach (array_slice($deadlineTasks, 0, 3) as $task): $p = $task['project']; ?>
        <li><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a><br><span class="small"><?= e($p['client_name'] ?? 'Sans compte associé') ?> · <?= e($task['alert']) ?> : <?= e(deadline_label($p['due_date'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if (count($deadlineTasks) > 3): ?>
      <details>
        <summary>Voir les <?= count($deadlineTasks) - 3 ?> autres échéances</summary>
        <ul>
          <?php foreach (array_slice($deadlineTasks, 3) as $task): $p = $task['project']; ?>
          <li><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a><br><span class="small"><?= e($p['client_name'] ?? 'Sans compte associé') ?> · <?= e($task['alert']) ?> : <?= e(deadline_label($p['due_date'])) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </details>
      <?php endif; ?>
      <?php endif; ?>
</details>
</div>
<?php if (ONLINE_PAYMENTS_ENABLED): ?><div class="card todo-card">
      <h3>Projets à examiner <span class="badge"><?= count($paidTasks) ?></span></h3>
      <?php if (!$paidTasks): ?><p class="small">Aucun projet payé à examiner.</p><?php else: ?>
      <ul>
        <?php foreach (array_slice($paidTasks, 0, 3) as $task): $p = $task['project']; ?>
        <li><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a><br><span class="small"><?= e($p['client_name'] ?? 'Sans compte associé') ?> · <?= $task['mode'] === 'live' ? 'Paiement Stripe enregistré, à vérifier avant démarrage' : ($task['mode'] === 'test' ? 'Paiement Stripe de test' : 'Paiement simulé') ?></span></li>
        <?php endforeach; ?>
      </ul>
      <a href="admin.php?tab=clients&amp;status=paye">Voir les projets au statut Payé</a>
      <?php endif; ?>
      <?php if ($unverifiedPaid): ?><p class="small"><a href="admin.php?tab=clients&amp;status=paye"><?= $unverifiedPaid ?> projet(s) au statut Payé nécessitent une vérification.</a></p><?php endif; ?>
    </div><?php endif; ?>
<?php if (ONLINE_PAYMENTS_ENABLED): ?>
<div class="stats">
  <a class="stat" href="admin.php?tab=clients&amp;status=actifs"><b><?= (int) $count['accepte'] + (int) $count['paye'] + (int) $count['encours'] ?></b><span>Acceptés / payés / en cours</span></a>
  <div class="stat"><b><?= $unpricedProjects > 0 && $pricedProjects === 0 ? 'À chiffrer' : e(money((string) $revenue)) ?></b><span>Chiffre d’affaires potentiel</span></div>
  <div class="stat" id="completed-receipts" data-csrf="<?= e(csrf_token()) ?>">
    <b data-receipts-value role="status">En attente</b><span>Encaissements confirmés — projets terminés</span>
    <span data-receipts-retry-container hidden><button class="btn ghost-dark" type="button" data-receipts-retry>Réessayer</button></span>
    <noscript><span>Activez JavaScript pour vérifier les paiements.</span></noscript>
  </div>
</div>
<p class="small">Le potentiel additionne les prix des projets acceptés, payés, en cours ou terminés, y compris les projets de test. Il ne correspond pas nécessairement aux paiements reçus.</p>
<p class="small">Les encaissements comprennent uniquement les paiements Stripe réels confirmés pour les projets actuellement terminés, après remboursements et avant frais Stripe. Les autres paiements ne sont pas suivis ici ; supprimer un projet ou changer son statut modifie ce total.</p>
<p class="alert" data-receipts-error role="alert" hidden></p>
<?php if ($unpricedProjects > 0): ?><p class="small"><?= $unpricedProjects ?> projet(s) sans prix ne sont pas inclus dans le potentiel.</p><?php endif; ?>
<?php endif; ?>
<h2>Projets</h2>
<?php if (ONLINE_PAYMENTS_ENABLED): ?>
<p class="small">Les demandes de devis, les commandes en attente de paiement et les projets payés ont des statuts distincts.</p>
<?php else: ?><p class="small">Les paiements en ligne sont désactivés ; contactez les clients par e-mail pour échanger sur les projets.</p><?php endif; ?>
<p><a class="btn ghost-dark" href="admin.php?tab=clients">Rechercher un client ou filtrer les projets</a></p>
<?php if (!$projects): ?><p class="empty-box">Aucun projet pour le moment.</p><?php else: ?>
<?php $pg = paginate($projects, 'page', 10);
$statusAction = 'admin.php' . ($pg['page'] > 1 ? '?page=' . $pg['page'] : '');
$updatedProjectId = ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['set_status', 'reopen_quote'], true)) ? (int) ($_POST['id'] ?? 0) : 0; ?>
<div class="project-grid admin-project-grid">
<?php foreach ($pg['items'] as $p): ?>
  <details class="project-card"<?= $updatedProjectId === (int) $p['id'] ? ' open' : '' ?>>
    <summary class="project-card-summary">
      <span class="project-card-heading">
        <span class="project-card-title"><?= e($p['title']) ?></span>
        <span class="project-card-date"><?= e($p['client_name'] ?? 'Sans compte associé') ?><?= ($clientRoles[(int) $p['user_id']] ?? '') === 'admin' ? ' · Test' : '' ?></span>
        <span class="project-card-date">Créé le <time datetime="<?= e(substr((string) $p['created_at'], 0, 10)) ?>"><?= e((new DateTimeImmutable((string) $p['created_at']))->format('d/m/Y')) ?></time></span>
        <span class="project-card-date">Montant : <?= e(money($p['price'])) ?></span>
        <span class="project-card-date">Échéance : <?= e($p['due_date'] ? deadline_label($p['due_date']) : '—') ?></span>
      </span>
      <?php if (!$p['admin_seen']): ?><span class="badge">Nouveau</span><?php endif; ?>
      <?= pill($p['status'], $p) ?>
      <span class="project-card-toggle">Détails du projet</span>
    </summary>
    <div class="project-card-content">
    <p><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>">Voir le projet et ses précisions</a></p>
    <?= status_form($p, $statusAction) ?>
    <?= confirm_delete('delete_project', (int) $p['id'], $statusAction, 'Supprimer ce projet', $deleteProjectExplanation) ?>
    </div>
  </details>
<?php endforeach; ?>
</div>
<?= pager($pg, 'admin.php?') ?>
<?php endif; ?>

<?php elseif ($tab === 'contacts'): ?>
<h1>Contacts publics</h1>
<p class="small">Répondez par e-mail, puis marquez la demande comme traitée. Supprimez les données selon votre procédure de conservation.</p>
<?php if (!$publicContacts): ?><p class="empty-box">Aucune demande de contact.</p><?php else: ?>
<?php $pg = paginate($publicContacts, 'page', 10); ?>
<div class="project-grid contact-grid">
<?php foreach ($pg['items'] as $contact): ?>
<details class="project-card contact-card" id="contact-<?= (int) $contact['id'] ?>"<?= ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['contact_handled', 'contact_reopen'], true) && (int) ($_POST['id'] ?? 0) === (int) $contact['id']) ? ' open' : '' ?>>
  <summary class="project-card-summary">
    <span class="project-card-heading">
      <span class="project-card-title"><?= e($contact['project']) ?></span>
      <span class="project-card-date"><?= e($contact['name']) ?></span>
      <span class="project-card-date">Reçu le <time datetime="<?= e(substr((string) $contact['created_at'], 0, 10)) ?>"><?= e((new DateTimeImmutable((string) $contact['created_at']))->format('d/m/Y')) ?></time></span>
    </span>
    <span class="pill <?= $contact['handled_at'] ? 'st-termine' : 'st-demande' ?>"><?= $contact['handled_at'] ? 'Traitée' : 'À traiter' ?></span>
    <span class="project-card-toggle">Voir la demande</span>
  </summary>
  <div class="project-card-content">
  <p><a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a><br><span class="small"><?= e($contact['created_at']) ?></span></p>
  <p class="contact-message" data-contact-message><?= e($contact['message']) ?></p>
  <div class="contact-translation" data-contact-translation>
    <details>
      <summary>Choisir la langue si nécessaire</summary>
      <label>Langue du message
        <select data-translation-language>
          <option value="auto">Détection automatique</option>
          <?php foreach (['en' => 'Anglais', 'es' => 'Espagnol', 'de' => 'Allemand', 'it' => 'Italien', 'pt' => 'Portugais', 'ar' => 'Arabe', 'nl' => 'Néerlandais', 'ru' => 'Russe', 'uk' => 'Ukrainien', 'zh' => 'Chinois', 'ja' => 'Japonais'] as $code => $language): ?>
          <option value="<?= e($code) ?>"><?= e($language) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </details>
    <button class="btn ghost-dark" type="button" data-translate>Traduire en français</button>
    <p class="small" role="status" aria-live="polite" data-translation-status></p>
    <noscript><p class="small">Activez JavaScript dans Chrome pour traduire la demande.</p></noscript>
    <div class="translation-result" data-translation-result hidden>
      <strong>Traduction automatique en français</strong>
      <p data-translated-title></p>
      <p class="contact-message" data-translated-message></p>
    </div>
  </div>
  <div class="contact-actions">
  <?php if (!$contact['handled_at']): ?>
  <form method="post" action="admin.php?tab=contacts"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $contact['id'] ?>"><button class="btn" name="action" value="contact_handled">Marquer comme traitée</button></form>
  <?php else: ?>
  <form method="post" action="admin.php?tab=contacts"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $contact['id'] ?>"><button class="btn" name="action" value="contact_reopen">Remettre à traiter</button></form>
  <?php endif; ?>
  <?= confirm_delete('contact_delete', (int) $contact['id'], 'admin.php?tab=contacts', 'Supprimer la demande') ?>
  </div>
  </div>
</details>
<?php endforeach; ?>
</div>
<?= pager($pg, 'admin.php?tab=contacts&') ?>
<script src="contact-translation.js?v=20261216-1" defer></script>
<?php endif; ?>

<?php elseif ($tab === 'projet'): ?>
<p class="back"><a href="admin.php?tab=clients">← Retour aux clients et projets</a></p>
<h1><?= $project ? 'Modifier le projet' : 'Nouveau projet' ?></h1>
<?php if ($project && $project['estimate_snapshot'] !== null):
    try {
        $clientEstimate = decode_estimate_snapshot((string) $project['estimate_snapshot']);
    } catch (JsonException | UnexpectedValueException $exception) {
        error_log('Lecture de l’estimation impossible : ' . $exception->getMessage());
        $clientEstimate = null;
    }
?>
<section class="card">
  <h2>Estimation enregistrée par le client</h2>
  <?php if ($clientEstimate === null): ?>
    <p class="alert" role="alert">Cette estimation est momentanément indisponible. Vérifiez le projet avec le client.</p>
  <?php else: ?>
    <?php if (!empty($clientEstimate['offer_features'])): ?><ul><?php foreach ($clientEstimate['offer_features'] as $feature): ?><li><?= e($feature) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <table class="quote"><?php foreach ($clientEstimate['lines'] as $line): [$label, $amount] = $line; ?><tr><td><?= e($label) ?></td><td><?= $amount === null ? 'sur devis' : e(money((string) $amount)) ?><?= ($line[3] ?? '') === 'monthly' ? ' / mois' : '' ?></td></tr><?php endforeach; ?>
    <?php if ($clientEstimate['complete']): ?><tr class="total"><td>Total ponctuel estimé</td><td><?= e(money((string) $clientEstimate['total'])) ?></td></tr><?php endif; ?></table>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($project && in_array($project['status'], ['accepte', 'paye', 'encours', 'termine'], true) && empty($project['confirmed_payment_session'])): ?>
<p class="alert" role="alert">Statut existant conservé : aucun paiement confirmé n’a été enregistré avec ce nouveau parcours. Vérifiez ce projet avant de poursuivre.</p>
<?php endif; ?>
<?php
$formProject = $project ?? [];
if ($projectPromotion) {
    $formProject['price'] = $projectPromotion['original_amount'];
}
if ($invalidDueDate) {
    foreach (['title', 'user_id', 'service', 'budget', 'wanted_delay', 'description', 'price', 'delay_label', 'due_date', 'status', 'admin_note'] as $field) {
        $formProject[$field] = (string) ($_POST[$field] ?? '');
    }
    $formProject['options'] = posted_options();
}
?>
<form class="card stack" method="post" action="<?= e($self) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($project['id'] ?? 0) ?>">
  <label>Titre<input name="title" required maxlength="150" value="<?= e($formProject['title'] ?? '') ?>"></label>
  <label>Client
    <select name="user_id">
      <option value="0">Non renseigné</option>
      <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) ($formProject['user_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['email']) ?>)</option><?php endforeach; ?>
    </select>
  </label>
  <h2>Ce que le client demande</h2>
  <label>Type de projet
    <select name="service"><option value="">Non précisé</option>
      <?php foreach (SERVICES as $key => $label): ?><option value="<?= e($key) ?>"<?= ($formProject['service'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <?php $optionsLocked = $project && $project['estimate_snapshot'] !== null && (!in_array($project['status'], ['brouillon', 'demande'], true) || $project['stripe_session'] !== null || $project['confirmed_payment_session'] !== null); ?>
  <?php if ($project && $project['estimate_snapshot'] !== null): ?><input type="hidden" name="options_version" value="<?= e(estimate_options_version($project)) ?>"><?php endif; ?>
  <?php if ($optionsLocked): ?>
    <p class="small">Les options de cette estimation ne sont plus modifiables depuis cette fiche.</p>
    <?php foreach (explode(',', (string) $project['options']) as $key): if (isset(PROJECT_OPTIONS[$key])): ?><input type="hidden" name="options[]" value="<?= e($key) ?>"><?php endif; endforeach; ?>
  <?php endif; ?>
  <fieldset<?= $optionsLocked ? ' disabled' : '' ?>>
    <legend>Options</legend>
    <?php $picked = explode(',', (string) ($formProject['options'] ?? '')); foreach (PROJECT_OPTIONS as $key => $label): ?>
    <label class="check"><input type="checkbox" name="options[]" value="<?= e($key) ?>"<?= in_array($key, $picked, true) ? ' checked' : '' ?>> <?= e($label) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <label>Budget envisagé
    <select name="budget"><?php foreach (BUDGETS as $key => $label): ?><option value="<?= e($key) ?>"<?= ($formProject['budget'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
  </label>
  <label>Délai souhaité
    <select name="wanted_delay"><?php foreach (WANTED_DELAYS as $key => $label): ?><option value="<?= e($key) ?>"<?= ($formProject['wanted_delay'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
  </label>
  <?php if ($project): ?><input type="hidden" name="description_version" value="<?= e($invalidDueDate ? (string) ($_POST['description_version'] ?? '') : hash('sha256', (string) $project['description'])) ?>"><?php endif; ?>
  <label>Précisions du client<textarea name="description" rows="5" maxlength="3000"><?= e($formProject['description'] ?? '') ?></textarea></label>
  <?php if ($project && $project['user_id']): ?><p><a class="btn ghost-dark" href="messages.php?client=<?= (int) $project['user_id'] ?>&amp;projet=<?= (int) $project['id'] ?>">Conversation de ce projet</a></p><?php endif; ?>
  <h2>Votre proposition</h2>
  <?php if (ONLINE_PAYMENTS_ENABLED): ?>
  <p class="small">Préparez et transmettez le devis séparément, puis recueillez son acceptation écrite. Indiquez ensuite le prix et choisissez « Paiement en attente ». Préparez également la facture séparément. En mode test, aucun paiement réel n’est effectué.</p>
  <?php else: ?>
  <p class="small">Les paiements en ligne sont désactivés. Échangez avec le client par e-mail et préparez les documents nécessaires séparément.</p>
  <?php endif; ?>
  <label>Prix proposé avant remise (€)<input name="price" inputmode="decimal" maxlength="12" value="<?= e($formProject['price'] ?? '') ?>" placeholder="ex. 1200"></label>
  <p class="small">Pour un nouveau compte éligible, la remise de 20 % est appliquée automatiquement lors du passage à « Paiement en attente » (devis transmis). Préparez le devis externe avec le montant réduit.</p>
  <?php if ($projectPromotion): ?>
  <p class="alert">Remise première commande : prix avant remise <?= e(money((string) $projectPromotion['original_amount'])) ?> ; montant proposé <?= e(money((string) $project['price'])) ?>. <?= $projectPromotion['confirmed_at'] === null ? 'Réservée à ce devis.' : 'Première commande confirmée.' ?></p>
  <?php endif; ?>
  <label>Délai de réalisation<input name="delay_label" maxlength="80" value="<?= e($formProject['delay_label'] ?? '') ?>" placeholder="ex. 3 semaines"></label>
  <label>Date d’échéance interne (facultative)<input type="date" name="due_date" min="1000-01-01" max="9999-12-31" value="<?= e($formProject['due_date'] ?? '') ?>"></label>
  <p class="small">Visible uniquement par l’administration. Une alerte apparaît trois jours avant la date et reste affichée en cas de retard, sauf si le projet est terminé ou refusé.</p>
  <label>Statut
    <select name="status">
      <?php foreach (PROJECT_STATUSES as $key => $label): ?><option value="<?= e($key) ?>"<?= ($formProject['status'] ?? 'demande') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Note interne (invisible pour le client)<textarea name="admin_note" rows="3" maxlength="3000"><?= e($formProject['admin_note'] ?? '') ?></textarea></label>
  <button class="btn" name="action" value="save_project">Enregistrer</button>
</form>
<?php if ($project && (!$projectPromotion || $projectPromotion['confirmed_at'] === null)): ?>
<?= reopen_quote_form($project, $self) ?>
<?php endif; ?>
<?php if ($projectPromotion && $projectPromotion['confirmed_at'] === null && $project['status'] === 'apayer'): ?>
<form method="post" action="<?= e($self) ?>" class="card stack">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
  <input type="hidden" name="promotion_version" value="<?= e(first_order_version($project, $projectPromotion)) ?>">
  <p>Après réception de l’acceptation écrite du devis externe, confirmez la première commande. Cette action utilise définitivement la remise et ne confirme pas de paiement.</p>
  <button class="btn" type="submit" name="action" value="confirm_first_order">Confirmer la première commande</button>
</form>
<?php endif; ?>
<?php if ($project): ?><div class="actions"><?= confirm_delete('delete_project', (int) $project['id'], 'admin.php?tab=clients', 'Supprimer ce projet', $deleteProjectExplanation) ?></div><?php endif; ?>

<?php elseif ($tab === 'clients'): ?>
<h1>Clients et projets</h1>
<p class="small"><?= count($projects) ?> projet(s) au total, tous statuts confondus. <span id="project-unread-total" aria-live="polite"><?= $newCount ?> nouveauté(s) à consulter.</span></p>
<?php if (ONLINE_PAYMENTS_ENABLED): ?>
<p class="small">Un paiement intégral confirmé est nécessaire avant de marquer un projet accepté, payé, en cours ou terminé. En mode test, seul un paiement explicitement simulé permet ces statuts.</p>
<?php else: ?>
<p class="small">Les paiements en ligne sont désactivés. Certains changements de statut restent soumis à une confirmation de paiement.</p>
<?php endif; ?>
<form class="filters" method="get">
  <input type="hidden" name="tab" value="clients">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un client" maxlength="100" aria-label="Rechercher">
  <select name="status" aria-label="Filtrer par statut de projet">
    <option value="">Tous les statuts</option>
    <option value="actifs"<?= $filter === 'actifs' ? ' selected' : '' ?>>Acceptés / payés / en cours</option>
    <?php foreach (PROJECT_STATUSES as $key => $label): ?><option value="<?= e($key) ?>"<?= $filter === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn" href="admin.php?tab=projet">Ajouter un projet</a>
</form>
<?php
$byClient = [];
foreach ($projects as $p) {
    if ($filter === '' || $p['status'] === $filter || ($filter === 'actifs' && in_array($p['status'], $activeStatuses, true))) {
        $ownerId = $p['client_name'] === null ? 0 : (int) $p['user_id'];
        $byClient[$ownerId][] = $p;
    }
}
$rows = array_values(array_filter($clients, static fn ($c) => ($q === '' || mb_stripos($c['name'] . ' ' . $c['email'], $q) !== false)
    && ($filter === '' || isset($byClient[(int) $c['id']]))));
$orphans = $q === '' ? ($byClient[0] ?? []) : [];
$statusAction = 'admin.php?' . http_build_query(['tab' => 'clients', 'q' => $q, 'status' => $filter, 'page' => $_GET['page'] ?? 1]);
$updatedProjectId = ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['set_status', 'reopen_quote'], true)) ? (int) ($_POST['id'] ?? 0) : 0;
?>
<?php if (!$rows && !$orphans): ?><p class="small">Aucun résultat.</p><?php else: ?>
<?php $pg = paginate($rows, 'page', 10); ?>
<div class="admin-client-grid" id="admin-client-list" data-csrf="<?= e(csrf_token()) ?>">
<?php foreach ($pg['items'] as $c): $mine = $byClient[(int) $c['id']] ?? []; ?>
  <?php $showUpdated = $updatedProjectId > 0 && array_filter($mine, static fn ($p) => (int) $p['id'] === $updatedProjectId);
  $clientNew = count(array_filter($mine, static fn ($p) => !$p['admin_seen'])); ?>
  <details class="project-card admin-client-card" data-client-id="<?= (int) $c['id'] ?>"<?= $showUpdated ? ' open' : '' ?>>
    <summary class="project-card-summary">
      <strong class="project-card-title"><?= e($c['name']) ?></strong>
      <?php if (!$c['is_active']): ?><span class="pill off">Désactivé</span><?php endif; ?>
      <?php if ($clientNew): ?><span class="badge client-unseen-badge"><?= $clientNew ?> nouveau(x)</span><?php endif; ?>
      <span class="project-card-date"><?= e($c['email']) ?><?= $c['role'] === 'admin' ? ' · Compte administrateur (tests)' : '' ?></span>
      <span class="project-card-date"><?= count($mine) ?> projet(s)<?= $filter !== '' ? ' correspondant au filtre' : '' ?></span>
      <span class="project-card-toggle">Voir les projets</span>
    </summary>
    <div class="project-card-content">
    <p><a href="admin.php?tab=client&amp;id=<?= (int) $c['id'] ?>">Voir la fiche du compte</a></p>
    <p class="alert" data-seen-error role="alert" hidden></p>
    <noscript><p class="small">Ouvrez la fiche du compte pour marquer ses projets comme consultés.</p></noscript>
    <?php if (!$mine): ?><p class="small">Aucun projet.</p><?php else: ?>
    <div class="admin-client-projects">
      <?php foreach ($mine as $p): render_admin_client_project($p, $statusAction, $updatedProjectId, $deleteProjectExplanation); endforeach; ?>
    </div>
    <?php endif; ?>
    </div>
  </details>
<?php endforeach; ?>
</div>
<?= pager($pg, 'admin.php?tab=clients&q=' . urlencode($q) . '&status=' . urlencode($filter) . '&') ?>
<?php if ($orphans): ?>
<h2>Projets sans compte associé</h2>
<p class="small">Ouvrez la fiche d'un projet pour marquer sa nouveauté comme consultée.</p>
<div class="admin-client-projects admin-orphan-projects">
  <?php foreach ($orphans as $p): render_admin_client_project($p, $statusAction, $updatedProjectId, $deleteProjectExplanation); endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
<script src="admin-clients.js?v=20261216-2" defer></script>

<?php elseif ($tab === 'client'): ?>
<p class="back"><a href="admin.php?tab=clients">← Retour aux clients</a></p>
<h1><?= e($client['name']) ?></h1>
<p class="lead"><?= e($client['email']) ?></p>
<?php if ($client['role'] === 'admin'): ?><p class="small">Compte administrateur — projets de test</p><?php endif; ?>
<h2>Informations</h2>
<div class="card"><dl class="facts">
  <dt>Compte</dt><dd><?= !$client['activated'] ? 'Invitation non activée' : ($client['is_active'] ? 'Actif' : 'Désactivé') ?></dd>
  <dt>Inscrit le</dt><dd><?= e((string) $client['created_at']) ?></dd>
  <dt>Messages</dt><dd><?= (int) ($msgStats['sent'] ?? 0) ?> envoyé(s) par le client<?= !empty($msgStats['last_at']) ? ', dernier le ' . e((string) $msgStats['last_at']) : '' ?></dd>
  <dt>Projets</dt><dd><?= count(array_filter($projects, static fn ($p) => (int) $p['user_id'] === (int) $client['id'])) ?></dd>
</dl></div>
<h2>Produits et options qui l’intéressent</h2>
<?php if (!$interests): ?><p class="small">Aucune demande pour le moment.</p><?php else: ?>
<p><?php foreach ($interests as $label => $n): ?><span class="pill st-accepte"><?= e($label) ?><?= $n > 1 ? ' ×' . (int) $n : '' ?></span> <?php endforeach; ?></p>
<?php endif; ?>
<h2>Projets</h2>
<?php $mine = array_filter($projects, static fn ($p) => (int) $p['user_id'] === (int) $client['id']); ?>
<?php if (!$mine): ?><p class="small">Aucun projet.</p><?php else: ?>
<div class="cards">
  <?php foreach ($mine as $p): ?>
  <div class="card client">
    <h3><a href="admin.php?tab=projet&amp;id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a></h3>
    <p><?= pill($p['status'], $p) ?></p>
    <?= request_summary($p) ?>
    <p class="small">Prix : <?= e(money($p['price'])) ?> · Délai : <?= e($p['delay_label'] ?: '—') ?><?= $p['due_date'] ? ' · Échéance : ' . e(deadline_label($p['due_date'])) : '' ?></p>
    <p><a href="messages.php?client=<?= (int) $client['id'] ?>&amp;projet=<?= (int) $p['id'] ?>">Conversation de ce projet</a></p>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<p><a class="btn" href="messages.php?client=<?= (int) $client['id'] ?>">Voir les conversations</a></p>
<?php if ($client['role'] === 'client'): ?>
<form class="card stack" method="post" action="<?= e($self) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $client['id'] ?>">
  <label>Notes internes (non visibles par le client)<textarea name="admin_notes" rows="5" maxlength="5000"><?= e($client['admin_notes']) ?></textarea></label>
  <button class="btn" name="action" value="save_client_notes">Enregistrer</button>
</form>
<div class="row actions">
  <form method="post" action="<?= e($self) ?>" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $client['id'] ?>">
    <?php if ($client['activated']): ?><button class="btn" name="action" value="toggle_client"><?= $client['is_active'] ? 'Désactiver le compte' : 'Réactiver le compte' ?></button><?php endif; ?>
  </form>
  <?= confirm_delete('delete_client', (int) $client['id'], $self, 'Supprimer le client', 'Supprime le compte, ses projets, messages, avis et son historique. Vérifiez d’abord les obligations de conservation et les copies externes.') ?>
</div>
<?php endif; ?>

<?php else: ?>
<div class="msg-head"><div><h1>Offres et tarifs</h1>
<p class="small">Gérez les offres et les prix utilisés dans les estimations de vos clients. Une estimation devient une demande lorsque le client l’envoie.</p></div></div>

<section class="panel" aria-labelledby="h-offres">
  <h2 id="h-offres">Offres publiées (<?= count($offers) ?>)</h2>
  <?php $interest = $pdo->query("SELECT title, COUNT(*) AS n, SUM(status = 'demande') AS pending FROM projects GROUP BY title")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC); ?>
  <div class="admin-offer-grid">
  <?php foreach ($offers as $o):
      $i = $interest[$o['title']] ?? ['n' => 0, 'pending' => 0];
      $retryOffer = $error !== '' && ($_POST['action'] ?? '') === 'save_offer' && (int) ($_POST['id'] ?? 0) === (int) $o['id'];
      if ($retryOffer) {
          foreach (['title', 'description', 'price_label', 'price_amount', 'service', 'delay_label', 'features', 'sort_order'] as $field) {
              $o[$field] = (string) ($_POST[$field] ?? '');
          }
      }
  ?>
    <details class="project-card admin-offer-card"<?= $retryOffer ? ' open' : '' ?>>
      <summary class="project-card-summary"><strong class="project-card-title"><?= e($o['title']) ?></strong>
        <span><?= e($o['price_label']) ?></span>
        <span class="small"><?= (int) $i['n'] ?> projet(s)<?= (int) $i['pending'] > 0 ? ', dont ' . (int) $i['pending'] . ' à traiter' : '' ?></span>
        <span class="project-card-toggle">Modifier l’offre</span></summary>
      <div class="project-card-content">
      <form class="stack" method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
        <label>Titre<input name="title" required maxlength="120" value="<?= e($o['title']) ?>"></label>
        <label>Description<textarea name="description" maxlength="500" rows="2"><?= e($o['description']) ?></textarea></label>
        <label>Prix affiché<input name="price_label" required maxlength="80" value="<?= e($o['price_label']) ?>"></label>
        <label>Prix de base en euros, pour l’estimation (vide = sur devis)<input name="price_amount" inputmode="decimal" maxlength="10" value="<?= e((string) $o['price_amount']) ?>"></label>
        <label>Type de projet<select name="service"><option value="">—</option><?php foreach (SERVICES as $k => $l): ?><option value="<?= e($k) ?>"<?= $o['service'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label>Délai indicatif<input name="delay_label" maxlength="80" value="<?= e($o['delay_label']) ?>" placeholder="ex. 3 à 5 semaines"></label>
        <label>Ce qui est inclus (une ligne par élément)<textarea name="features" rows="5" maxlength="1500"><?= e($o['features']) ?></textarea></label>
        <label>Ordre d’affichage<input type="number" name="sort_order" value="<?= (int) $o['sort_order'] ?>"></label>
        <button class="btn" name="action" value="save_offer">Enregistrer</button>
      </form>
      <?= confirm_delete('delete_offer', (int) $o['id'], $self) ?>
      </div>
    </details>
  <?php endforeach; ?>
  <?php if (!$offers): ?><p class="empty-box">Aucune offre publiée. Ajoutez votre première offre ci-dessous : vos clients la verront dans leur espace.</p><?php endif; ?>
  </div>
</section>

<div class="admin-offer-settings">
<details class="panel"<?= $error !== '' && ($_POST['action'] ?? '') === 'save_option_prices' ? ' open' : '' ?>>
  <summary>Anciens prix des options</summary>
  <p class="small">Conservés pour les anciens projets. Les nouveaux forfaits proposent uniquement la maintenance mensuelle.</p>
  <?php $optPrices = option_prices(); ?>
  <form class="stack admin-option-form" method="post" action="<?= e($self) ?>">
    <?= csrf_field() ?>
    <?php foreach (PROJECT_OPTIONS as $key => $label): ?>
    <label><?= e($label) ?> (€)<input name="opt[<?= e($key) ?>]" inputmode="decimal" maxlength="10" value="<?= e($error !== '' && ($_POST['action'] ?? '') === 'save_option_prices' ? (string) ($_POST['opt'][$key] ?? '') : (isset($optPrices[$key]) ? (string) $optPrices[$key] : '')) ?>"></label>
    <?php endforeach; ?>
    <button class="btn" name="action" value="save_option_prices">Enregistrer les prix</button>
  </form>
</details>

<details class="panel"<?= $error !== '' && ($_POST['action'] ?? '') === 'save_offer' && (int) ($_POST['id'] ?? 0) === 0 ? ' open' : '' ?>>
  <summary>Ajouter une offre</summary>
  <?php $retryNewOffer = $error !== '' && ($_POST['action'] ?? '') === 'save_offer' && (int) ($_POST['id'] ?? 0) === 0;
  $newOffer = static fn (string $key): string => $retryNewOffer ? (string) ($_POST[$key] ?? '') : ''; ?>
  <form class="stack" method="post" action="<?= e($self) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_offer"><input type="hidden" name="id" value="0">
    <label>Titre<input name="title" required maxlength="120" value="<?= e($newOffer('title')) ?>"></label>
    <label>Description<textarea name="description" maxlength="500" rows="2"><?= e($newOffer('description')) ?></textarea></label>
    <label>Prix affiché (ex. « À partir de … € »)<input name="price_label" required maxlength="80" value="<?= e($newOffer('price_label')) ?>"></label>
    <label>Prix de base en euros, pour l’estimation (vide = sur devis)<input name="price_amount" inputmode="decimal" maxlength="10" value="<?= e($newOffer('price_amount')) ?>"></label>
    <label>Type de projet<select name="service"><option value="">—</option><?php foreach (SERVICES as $k => $l): ?><option value="<?= e($k) ?>"<?= $newOffer('service') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label>Délai indicatif<input name="delay_label" maxlength="80" placeholder="ex. 3 à 5 semaines" value="<?= e($newOffer('delay_label')) ?>"></label>
    <label>Ce qui est inclus (une ligne par élément)<textarea name="features" rows="5" maxlength="1500"><?= e($newOffer('features')) ?></textarea></label>
    <label>Ordre d’affichage<input type="number" name="sort_order" value="<?= e($retryNewOffer ? $newOffer('sort_order') : '0') ?>"></label>
    <button class="btn" type="submit">Ajouter l’offre</button>
  </form>
</details>
</div><?php endif; ?>
<script src="admin-dashboard.js?v=20261204-1" defer></script>
<?php page_footer();
