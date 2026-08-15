<?php
/**
 * Nexas Académie — online payment provider abstraction (Stripe, PayPal).
 *
 * Bank transfer (payment.php, api/payments.php action=submit/review)
 * remains the default and always-available path — this file only adds
 * an optional online-payment layer on top of the same `payments` table
 * (provider='bank_transfer'|'stripe'|'paypal').
 *
 * Zero-dependency by design, same as includes/oauth.php: raw HTTPS
 * calls via includes/http_client.php, no provider SDK / Composer.
 *
 * Required environment variables (see .env.example) — never hardcoded,
 * never logged, never sent to the client:
 *   PAYMENT_PROVIDER=stripe|paypal   (which one, if any, is active)
 *   STRIPE_SECRET_KEY, STRIPE_WEBHOOK_SECRET
 *   PAYPAL_CLIENT_ID, PAYPAL_CLIENT_SECRET, PAYPAL_WEBHOOK_ID, PAYPAL_MODE=sandbox|live
 *
 * A provider is only ever used if PAYMENT_PROVIDER selects it AND its
 * credentials are actually set — otherwise the platform silently stays
 * bank-transfer-only, exactly like Google OAuth staying disabled
 * without GOOGLE_CLIENT_ID/SECRET.
 */

require_once __DIR__ . '/http_client.php';

define('STRIPE_SECRET_KEY', getenv('STRIPE_SECRET_KEY') ?: '');
define('STRIPE_WEBHOOK_SECRET', getenv('STRIPE_WEBHOOK_SECRET') ?: '');
define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: '');
define('PAYPAL_CLIENT_SECRET', getenv('PAYPAL_CLIENT_SECRET') ?: '');
define('PAYPAL_WEBHOOK_ID', getenv('PAYPAL_WEBHOOK_ID') ?: '');
define('PAYPAL_MODE', getenv('PAYPAL_MODE') === 'live' ? 'live' : 'sandbox');

function stripe_configured(): bool
{
    return STRIPE_SECRET_KEY !== '' && STRIPE_WEBHOOK_SECRET !== '';
}

function paypal_configured(): bool
{
    return PAYPAL_CLIENT_ID !== '' && PAYPAL_CLIENT_SECRET !== '' && PAYPAL_WEBHOOK_ID !== '';
}

/** Which online provider (if any) is both selected and fully configured. */
function active_online_provider(): ?string
{
    $selected = strtolower(getenv('PAYMENT_PROVIDER') ?: '');
    if ($selected === 'stripe' && stripe_configured()) {
        return 'stripe';
    }
    if ($selected === 'paypal' && paypal_configured()) {
        return 'paypal';
    }
    return null;
}

// =====================================================================
// Stripe
// =====================================================================

function stripe_base_url(): string
{
    return 'https://api.stripe.com/v1';
}

/**
 * Creates a Stripe Checkout Session for a course purchase. $amount is
 * always the course's own price the caller already read from MySQL —
 * this function never re-derives or trusts a client-supplied price.
 */
function stripe_create_checkout_session(int $courseId, int $userId, float $amount, string $currency, string $successUrl, string $cancelUrl, string $idempotencyKey): ?array
{
    $unitAmount = (int) round($amount * 100); // Stripe wants the smallest currency unit
    $fields = [
        'mode' => 'payment',
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
        'client_reference_id' => (string) $userId,
        'metadata[user_id]' => (string) $userId,
        'metadata[course_id]' => (string) $courseId,
        'line_items[0][price_data][currency]' => strtolower($currency),
        'line_items[0][price_data][unit_amount]' => (string) $unitAmount,
        'line_items[0][price_data][product_data][name]' => 'Nexas Académie — course #' . $courseId,
        'line_items[0][quantity]' => '1',
    ];
    return http_post_json(stripe_base_url() . '/checkout/sessions', $fields, [
        'Authorization: Bearer ' . STRIPE_SECRET_KEY,
        'Idempotency-Key: ' . $idempotencyKey,
    ]);
}

/**
 * Verifies a Stripe webhook per their documented scheme: the
 * `Stripe-Signature` header carries `t=<timestamp>,v1=<hmac>[,v1=...]`;
 * the expected signature is HMAC-SHA256("{t}.{raw body}", webhook
 * secret). Rejects stale events (>5 min) to limit the replay window.
 * Returns the decoded event on success, or null.
 */
function stripe_verify_webhook(string $rawPayload, string $sigHeader): ?array
{
    if (STRIPE_WEBHOOK_SECRET === '' || $sigHeader === '') {
        return null;
    }
    $parts = [];
    foreach (explode(',', $sigHeader) as $pair) {
        [$k, $v] = array_pad(explode('=', trim($pair), 2), 2, '');
        $parts[$k][] = $v;
    }
    $timestamp = $parts['t'][0] ?? '';
    $signatures = $parts['v1'] ?? [];
    if ($timestamp === '' || !$signatures || abs(time() - (int) $timestamp) > 300) {
        return null;
    }
    $expected = hash_hmac('sha256', $timestamp . '.' . $rawPayload, STRIPE_WEBHOOK_SECRET);
    foreach ($signatures as $sig) {
        if (hash_equals($expected, $sig)) {
            $data = json_decode($rawPayload, true);
            return is_array($data) ? $data : null;
        }
    }
    return null;
}

// =====================================================================
// PayPal
// =====================================================================

function paypal_base_url(): string
{
    return PAYPAL_MODE === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
}

/** Client-credentials OAuth2 token, per PayPal's documented flow. */
function paypal_access_token(): ?string
{
    $data = http_post_json(paypal_base_url() . '/v1/oauth2/token', ['grant_type' => 'client_credentials'], [
        'Authorization: Basic ' . base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET),
    ]);
    return is_string($data['access_token'] ?? null) ? $data['access_token'] : null;
}

/** Creates a PayPal order (Orders v2 API) for a course purchase. */
function paypal_create_order(int $courseId, float $amount, string $currency, string $returnUrl, string $cancelUrl): ?array
{
    $token = paypal_access_token();
    if (!$token) {
        return null;
    }
    return http_post_json_body(paypal_base_url() . '/v2/checkout/orders', [
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => (string) $courseId,
            'amount' => ['currency_code' => strtoupper($currency), 'value' => number_format($amount, 2, '.', '')],
        ]],
        'application_context' => ['return_url' => $returnUrl, 'cancel_url' => $cancelUrl, 'user_action' => 'PAY_NOW'],
    ], ['Authorization: Bearer ' . $token]);
}

/** Captures a previously buyer-approved PayPal order. */
function paypal_capture_order(string $orderId): ?array
{
    $token = paypal_access_token();
    if (!$token) {
        return null;
    }
    return http_post_json_body(paypal_base_url() . "/v2/checkout/orders/{$orderId}/capture", [], ['Authorization: Bearer ' . $token]);
}

/**
 * Verifies a PayPal webhook via their server-to-server
 * verify-webhook-signature API (PayPal has no local-HMAC verification
 * like Stripe's — this round-trip call to PayPal is their documented
 * mechanism). $headers must be the raw request headers, lower-cased keys.
 */
function paypal_verify_webhook(array $headers, string $rawBody): bool
{
    if (!paypal_configured()) {
        return false;
    }
    $token = paypal_access_token();
    if (!$token) {
        return false;
    }
    $event = json_decode($rawBody, true);
    if (!is_array($event)) {
        return false;
    }
    $result = http_post_json_body(paypal_base_url() . '/v1/notifications/verify-webhook-signature', [
        'auth_algo' => $headers['paypal-auth-algo'] ?? '',
        'cert_url' => $headers['paypal-cert-url'] ?? '',
        'transmission_id' => $headers['paypal-transmission-id'] ?? '',
        'transmission_sig' => $headers['paypal-transmission-sig'] ?? '',
        'transmission_time' => $headers['paypal-transmission-time'] ?? '',
        'webhook_id' => PAYPAL_WEBHOOK_ID,
        'webhook_event' => $event,
    ], ['Authorization: Bearer ' . $token]);
    return ($result['verification_status'] ?? '') === 'SUCCESS';
}

// =====================================================================
// Shared helpers
// =====================================================================

/**
 * Records a provider webhook event for idempotency (never process the
 * same event twice) before acting on it. Returns false if this event
 * id was already processed for this provider.
 */
function payment_event_is_new(string $provider, string $eventId, ?int $paymentId, string $eventType, string $rawPayload): bool
{
    try {
        db()->prepare(
            'INSERT INTO payment_events (provider, event_id, payment_id, event_type, raw_payload) VALUES (?,?,?,?,?)'
        )->execute([$provider, $eventId, $paymentId, $eventType, mb_substr($rawPayload, 0, 20000)]);
        return true;
    } catch (PDOException $e) {
        // Unique key (provider, event_id) violation = already processed.
        return false;
    }
}

/**
 * Marks a pending online payment as approved and activates enrollment,
 * transaction-safe. Never re-processes an already-resolved payment
 * (webhooks can and do arrive more than once for the same event).
 */
function activate_online_payment(int $paymentId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT user_id, course_id, status FROM payments WHERE id = ? FOR UPDATE');
        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch();
        if (!$payment || $payment['status'] !== 'pending') {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('UPDATE payments SET status = "approved", reviewed_at = NOW() WHERE id = ?')->execute([$paymentId]);
        $pdo->prepare('INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 0)')
            ->execute([$payment['user_id'], $payment['course_id']]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Marks a pending online payment as failed (payment never completed). */
function fail_online_payment(int $paymentId, string $reason = ''): void
{
    db()->prepare('UPDATE payments SET status = "failed", admin_feedback = ? WHERE id = ? AND status = "pending"')
        ->execute([$reason !== '' ? mb_substr($reason, 0, 500) : null, $paymentId]);
}
