<?php
/**
 * Nexas Académie — Stripe webhook receiver.
 *
 * Called server-to-server by Stripe, never by a browser — there is no
 * session and no CSRF token to check here (an external caller can't
 * supply either). Authenticity instead comes entirely from
 * stripe_verify_webhook()'s HMAC signature check against
 * STRIPE_WEBHOOK_SECRET. Configure this URL as the endpoint in the
 * Stripe Dashboard: https://yourdomain.com/api/stripe-webhook.php
 *
 * This is the ONLY place an online payment is ever marked approved —
 * never the browser's success-page redirect (see payment.php).
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');

$rawPayload = file_get_contents('php://input') ?: '';
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

$event = stripe_verify_webhook($rawPayload, $sigHeader);
if ($event === null) {
    app_log('stripe_webhook_invalid_signature', []);
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$eventId = (string) ($event['id'] ?? '');
$eventType = (string) ($event['type'] ?? '');

// Stripe retries on anything but a 2xx, and the same event can be
// delivered more than once even on success — always ack with 200 once
// the signature is valid, whether or not this is a fresh event.
if ($eventId === '' || !payment_event_is_new('stripe', $eventId, null, $eventType, $rawPayload)) {
    echo json_encode(['ok' => true]);
    exit;
}

try {
    if ($eventType === 'checkout.session.completed') {
        $session = $event['data']['object'] ?? [];
        $sessionId = (string) ($session['id'] ?? '');
        $paymentStatus = (string) ($session['payment_status'] ?? '');

        $stmt = db()->prepare('SELECT id, user_id, course_id FROM payments WHERE provider = "stripe" AND provider_payment_id = ?');
        $stmt->execute([$sessionId]);
        $payment = $stmt->fetch();

        if ($payment) {
            if ($paymentStatus === 'paid') {
                if (activate_online_payment((int) $payment['id'])) {
                    create_notification(
                        (int) $payment['user_id'],
                        'payment_review',
                        'Votre paiement a été confirmé — vous avez maintenant accès au cours.',
                        'course-overview.php?id=' . $payment['course_id']
                    );
                }
                app_log('stripe_payment_confirmed', ['payment_id' => $payment['id']]);
            } else {
                fail_online_payment((int) $payment['id'], 'payment_status=' . $paymentStatus);
                app_log('stripe_payment_not_paid', ['payment_id' => $payment['id'], 'status' => $paymentStatus]);
            }
        } else {
            app_log('stripe_webhook_unknown_session', ['session_id' => $sessionId]);
        }
    } elseif ($eventType === 'checkout.session.expired') {
        $session = $event['data']['object'] ?? [];
        $sessionId = (string) ($session['id'] ?? '');
        $stmt = db()->prepare('SELECT id FROM payments WHERE provider = "stripe" AND provider_payment_id = ?');
        $stmt->execute([$sessionId]);
        if ($payment = $stmt->fetch()) {
            fail_online_payment((int) $payment['id'], 'checkout session expired');
        }
    }
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    log_exception($e, 'api/stripe-webhook.php');
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
