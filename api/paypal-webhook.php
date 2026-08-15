<?php
/**
 * Nexas Académie — PayPal webhook receiver.
 *
 * Called server-to-server by PayPal, never by a browser — no session,
 * no CSRF token here. Authenticity comes from paypal_verify_webhook(),
 * PayPal's documented verify-webhook-signature server-to-server call.
 * Configure this URL in the PayPal Developer Dashboard webhook config:
 * https://yourdomain.com/api/paypal-webhook.php — subscribe to
 * CHECKOUT.ORDER.APPROVED and PAYMENT.CAPTURE.COMPLETED.
 *
 * This is the ONLY place an online payment is ever marked approved —
 * never the browser's return-URL redirect (see payment.php).
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/payments.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');

$rawBody = file_get_contents('php://input') ?: '';
$headers = [];
foreach (function_exists('getallheaders') ? getallheaders() : [] as $k => $v) {
    $headers[strtolower($k)] = $v;
}

if (!paypal_verify_webhook($headers, $rawBody)) {
    app_log('paypal_webhook_invalid_signature', []);
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$event = json_decode($rawBody, true);
$eventId = (string) ($event['id'] ?? '');
$eventType = (string) ($event['event_type'] ?? '');

if ($eventId === '' || !payment_event_is_new('paypal', $eventId, null, $eventType, $rawBody)) {
    echo json_encode(['ok' => true]);
    exit;
}

try {
    if (in_array($eventType, ['CHECKOUT.ORDER.APPROVED', 'PAYMENT.CAPTURE.COMPLETED'], true)) {
        $resource = $event['resource'] ?? [];
        // For CHECKOUT.ORDER.APPROVED, resource.id is the order id
        // directly. For PAYMENT.CAPTURE.COMPLETED it's nested.
        $orderId = (string) ($resource['id'] ?? ($resource['supplementary_data']['related_ids']['order_id'] ?? ''));

        $stmt = db()->prepare('SELECT id, user_id, course_id FROM payments WHERE provider = "paypal" AND provider_payment_id = ?');
        $stmt->execute([$orderId]);
        $payment = $stmt->fetch();

        if ($payment) {
            $confirmed = false;
            if ($eventType === 'CHECKOUT.ORDER.APPROVED') {
                // Buyer approved on PayPal's site — capture the funds
                // server-side now; this is what actually moves money.
                $capture = paypal_capture_order($orderId);
                $status = (string) ($capture['status'] ?? '');
                if ($status === 'COMPLETED') {
                    $confirmed = true;
                } else {
                    fail_online_payment((int) $payment['id'], 'capture status=' . $status);
                }
            } else {
                // PAYMENT.CAPTURE.COMPLETED confirms a capture already
                // succeeded (e.g. triggered elsewhere) — safe to activate.
                $confirmed = true;
            }

            if ($confirmed && activate_online_payment((int) $payment['id'])) {
                create_notification(
                    (int) $payment['user_id'],
                    'payment_review',
                    'Votre paiement a été confirmé — vous avez maintenant accès au cours.',
                    'course-overview.php?id=' . $payment['course_id']
                );
            }
            app_log('paypal_payment_event', ['payment_id' => $payment['id'], 'event_type' => $eventType]);
        } else {
            app_log('paypal_webhook_unknown_order', ['order_id' => $orderId]);
        }
    }
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    log_exception($e, 'api/paypal-webhook.php');
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
