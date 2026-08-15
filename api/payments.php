<?php
/**
 * Nexas Académie — Payments API (bank transfer + optional online providers).
 *
 * GET  action=settings                         -> admin-configured bank/payment instructions (any logged-in user)
 * POST action=update_settings                   (admin only) bank_name=.. account_holder=.. iban=.. account_number=.. instructions=.. reference_note=.. contact_email=..
 * GET  action=status&course_id=..               -> the current student's latest payment for a course, if any
 * POST action=submit  course_id=.. reference=.. transfer_date=.. note=.. proof=<file>   (student, bank transfer)
 * GET  action=list [&status=pending|approved|rejected|all]   (admin only)
 * POST action=review  id=.. decision=approved|rejected  feedback=..                     (admin only, bank transfer)
 * GET  action=online_provider                  -> which online provider (if any) is active, for the UI to show/hide the button
 * POST action=create_checkout  course_id=..     (student) -> starts an online payment, returns a redirect URL
 *
 * Critical security rule: enrollment is only ever activated by an
 * explicit Admin "approved" review (bank transfer) or a verified
 * provider webhook (online payment) — never by the student's submit
 * step and never by a client-side redirect back from Stripe/PayPal.
 * amount is always the course's own price, read server-side, never a
 * client-supplied value. See includes/payments.php for the provider
 * abstraction and api/stripe-webhook.php / api/paypal-webhook.php for
 * the actual confirmation path.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/uploads.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/payments.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$isAdmin = is_admin_role($user['role']);
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'settings') {
            $stmt = $pdo->query('SELECT bank_name, account_holder, iban, account_number, instructions, reference_note, contact_email FROM payment_settings WHERE id = 1');
            echo json_encode(['ok' => true, 'settings' => $stmt->fetch() ?: null]);
            exit;
        }

        if ($action === 'online_provider') {
            echo json_encode(['ok' => true, 'provider' => active_online_provider()]);
            exit;
        }

        if ($action === 'status') {
            $courseId = (int) ($_GET['course_id'] ?? 0);
            if (!$courseId) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'course_id manquant.']);
                exit;
            }
            $stmt = $pdo->prepare(
                'SELECT id, amount, reference, transfer_date, note, status, admin_feedback, created_at, reviewed_at
                 FROM payments WHERE user_id = ? AND course_id = ? ORDER BY created_at DESC LIMIT 1'
            );
            $stmt->execute([$user['id'], $courseId]);
            echo json_encode(['ok' => true, 'payment' => $stmt->fetch() ?: null]);
            exit;
        }

        if ($action === 'list') {
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Réservé à l\'administrateur.']);
                exit;
            }
            $status = $_GET['status'] ?? 'pending';
            $sql = 'SELECT p.id, p.amount, p.currency, p.reference, p.transfer_date, p.note, p.status, p.admin_feedback,
                           p.provider, p.provider_payment_id,
                           p.created_at, p.reviewed_at, (p.proof_file_path IS NOT NULL) AS has_proof,
                           u.name AS student_name, u.email AS student_email,
                           c.title AS course_title, c.id AS course_id
                    FROM payments p
                    JOIN users u ON u.id = p.user_id
                    JOIN courses c ON c.id = p.course_id';
            $params = [];
            if (in_array($status, ['pending', 'approved', 'rejected', 'failed'], true)) {
                $sql .= ' WHERE p.status = ?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY p.created_at DESC';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['ok' => true, 'payments' => $stmt->fetchAll()]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'update_settings') {
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Réservé à l\'administrateur.']);
                exit;
            }
            $fields = ['bank_name', 'account_holder', 'iban', 'account_number', 'instructions', 'reference_note', 'contact_email'];
            $values = [];
            foreach ($fields as $f) {
                $v = trim($_POST[$f] ?? '');
                $values[$f] = $v !== '' ? $v : null;
            }
            $pdo->prepare(
                'UPDATE payment_settings SET bank_name=?, account_holder=?, iban=?, account_number=?, instructions=?, reference_note=?, contact_email=? WHERE id = 1'
            )->execute(array_values($values));
            app_log('payment_settings_updated', ['admin_id' => $user['id']]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'submit') {
            if ($isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'L\'administrateur ne soumet pas de paiement.']);
                exit;
            }
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $reference = trim($_POST['reference'] ?? '');
            $transferDate = trim($_POST['transfer_date'] ?? '') ?: null;
            $note = trim($_POST['note'] ?? '');

            $course = $pdo->prepare('SELECT id, price, status FROM courses WHERE id = ?');
            $course->execute([$courseId]);
            $course = $course->fetch();
            if (!$course || $course['status'] !== 'published') {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Cours introuvable.']);
                exit;
            }
            if ((float) $course['price'] <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Ce cours est gratuit — inscrivez-vous directement.']);
                exit;
            }
            if (is_enrolled($user['id'], $courseId)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Vous êtes déjà inscrit(e) à ce cours.']);
                exit;
            }
            $pending = $pdo->prepare('SELECT 1 FROM payments WHERE user_id = ? AND course_id = ? AND status = "pending"');
            $pending->execute([$user['id'], $courseId]);
            if ($pending->fetchColumn()) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Un paiement est déjà en attente de vérification pour ce cours.']);
                exit;
            }
            if (empty($_FILES['proof'])) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Merci de joindre une preuve de virement.']);
                exit;
            }
            $upload = handle_secure_upload($_FILES['proof'], $courseId, 'payment_proof');
            if (!$upload['ok']) {
                http_response_code(422);
                echo json_encode($upload);
                exit;
            }

            // amount is always the course's own price — never a
            // client-supplied value.
            $stmt = $pdo->prepare(
                'INSERT INTO payments (user_id, course_id, amount, reference, transfer_date, note, proof_file_path, proof_original_name, status)
                 VALUES (?,?,?,?,?,?,?,?,"pending")'
            );
            $stmt->execute([
                $user['id'], $courseId, $course['price'],
                $reference !== '' ? $reference : null, $transferDate, $note !== '' ? $note : null,
                $upload['path'], $upload['original_name'],
            ]);
            $paymentId = (int) $pdo->lastInsertId();

            $adminId = admin_user_id();
            if ($adminId) {
                create_notification($adminId, 'payment_submitted', "Nouveau paiement à vérifier de {$user['name']}.", 'admin.php');
            }
            app_log('payment_submitted', ['payment_id' => $paymentId, 'course_id' => $courseId, 'user_id' => $user['id']]);

            echo json_encode(['ok' => true, 'id' => $paymentId]);
            exit;
        }

        if ($action === 'create_checkout') {
            if ($isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'L\'administrateur ne soumet pas de paiement.']);
                exit;
            }
            $provider = active_online_provider();
            if (!$provider) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Le paiement en ligne n\'est pas disponible actuellement.']);
                exit;
            }
            $courseId = (int) ($_POST['course_id'] ?? 0);

            $course = $pdo->prepare('SELECT id, price, status FROM courses WHERE id = ?');
            $course->execute([$courseId]);
            $course = $course->fetch();
            if (!$course || $course['status'] !== 'published') {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Cours introuvable.']);
                exit;
            }
            if ((float) $course['price'] <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Ce cours est gratuit — inscrivez-vous directement.']);
                exit;
            }
            if (is_enrolled($user['id'], $courseId)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Vous êtes déjà inscrit(e) à ce cours.']);
                exit;
            }
            $pending = $pdo->prepare("SELECT 1 FROM payments WHERE user_id = ? AND course_id = ? AND status = 'pending'");
            $pending->execute([$user['id'], $courseId]);
            if ($pending->fetchColumn()) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Un paiement est déjà en attente de vérification pour ce cours.']);
                exit;
            }

            $idempotencyKey = bin2hex(random_bytes(16));
            $insert = $pdo->prepare(
                'INSERT INTO payments (user_id, course_id, amount, currency, status, provider, idempotency_key) VALUES (?,?,?,?,"pending",?,?)'
            );
            $insert->execute([$user['id'], $courseId, $course['price'], 'MAD', $provider, $idempotencyKey]);
            $paymentId = (int) $pdo->lastInsertId();

            $successUrl = app_base_url() . '/payment.php?course_id=' . $courseId . '&checkout=success&payment_id=' . $paymentId;
            $cancelUrl = app_base_url() . '/payment.php?course_id=' . $courseId . '&checkout=cancel';

            if ($provider === 'stripe') {
                $session = stripe_create_checkout_session($courseId, (int) $user['id'], (float) $course['price'], 'MAD', $successUrl, $cancelUrl, $idempotencyKey);
                if (!$session || empty($session['url']) || empty($session['id'])) {
                    fail_online_payment($paymentId, 'stripe session creation failed');
                    log_exception(new RuntimeException('Stripe checkout session creation failed'), 'api/payments.php:create_checkout');
                    http_response_code(502);
                    echo json_encode(['ok' => false, 'error' => 'Une erreur est survenue. Veuillez réessayer plus tard.']);
                    exit;
                }
                $pdo->prepare('UPDATE payments SET provider_payment_id = ? WHERE id = ?')->execute([$session['id'], $paymentId]);
                app_log('stripe_checkout_created', ['payment_id' => $paymentId, 'course_id' => $courseId, 'user_id' => $user['id']]);
                echo json_encode(['ok' => true, 'redirect' => $session['url']]);
                exit;
            }

            if ($provider === 'paypal') {
                $order = paypal_create_order($courseId, (float) $course['price'], 'MAD', $successUrl, $cancelUrl);
                $approveUrl = null;
                foreach ($order['links'] ?? [] as $link) {
                    if (($link['rel'] ?? '') === 'approve') {
                        $approveUrl = $link['href'] ?? null;
                    }
                }
                if (!$order || empty($order['id']) || !$approveUrl) {
                    fail_online_payment($paymentId, 'paypal order creation failed');
                    log_exception(new RuntimeException('PayPal order creation failed'), 'api/payments.php:create_checkout');
                    http_response_code(502);
                    echo json_encode(['ok' => false, 'error' => 'Une erreur est survenue. Veuillez réessayer plus tard.']);
                    exit;
                }
                $pdo->prepare('UPDATE payments SET provider_payment_id = ? WHERE id = ?')->execute([$order['id'], $paymentId]);
                app_log('paypal_order_created', ['payment_id' => $paymentId, 'course_id' => $courseId, 'user_id' => $user['id']]);
                echo json_encode(['ok' => true, 'redirect' => $approveUrl]);
                exit;
            }

            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Une erreur est survenue. Veuillez réessayer plus tard.']);
            exit;
        }

        if ($action === 'review') {
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Réservé à l\'administrateur.']);
                exit;
            }
            $id = (int) ($_POST['id'] ?? 0);
            $decision = $_POST['decision'] ?? '';
            $feedback = trim($_POST['feedback'] ?? '');
            if (!$id || !in_array($decision, ['approved', 'rejected'], true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }

            $stmt = $pdo->prepare('SELECT user_id, course_id, status, provider FROM payments WHERE id = ?');
            $stmt->execute([$id]);
            $payment = $stmt->fetch();
            if (!$payment) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Paiement introuvable.']);
                exit;
            }
            // Online payments (Stripe/PayPal) are only ever confirmed by
            // their provider's webhook — money may not have actually been
            // captured yet, so manual approval here is never allowed.
            if ($payment['provider'] !== 'bank_transfer') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Les paiements en ligne sont confirmés automatiquement et ne peuvent pas être approuvés manuellement.']);
                exit;
            }
            if ($payment['status'] !== 'pending') {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Ce paiement a déjà été traité.']);
                exit;
            }

            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE payments SET status=?, admin_feedback=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')
                    ->execute([$decision, $feedback !== '' ? $feedback : null, $user['id'], $id]);

                if ($decision === 'approved') {
                    $pdo->prepare('INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 0)')
                        ->execute([$payment['user_id'], $payment['course_id']]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            $label = $decision === 'approved' ? 'approuvé — vous avez maintenant accès au cours' : 'refusé';
            create_notification((int) $payment['user_id'], 'payment_review', "Votre paiement a été {$label}.", 'payment.php?course_id=' . $payment['course_id']);
            app_log('payment_reviewed', ['payment_id' => $id, 'decision' => $decision, 'admin_id' => $user['id'], 'student_id' => $payment['user_id']]);

            echo json_encode(['ok' => true]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
} catch (PDOException $e) {
    api_error_response($e, 'api/payments.php');
}
