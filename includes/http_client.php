<?php
/**
 * Nexas Académie — minimal outbound HTTPS JSON client.
 *
 * Zero-dependency by design (same philosophy as includes/mailer.php's
 * raw-socket SMTP client and includes/oauth.php's Google calls): plain
 * file_get_contents() + a stream context, no Composer/cURL SDKs.
 * Shared by includes/oauth.php (Google) and includes/payments.php
 * (Stripe/PayPal) so the HTTP plumbing exists in exactly one place.
 */

/** POSTs form-encoded data and returns the decoded JSON body, or null on any failure. */
function http_post_json(string $url, array $fields, array $extraHeaders = []): ?array
{
    $body = http_build_query($fields);
    return http_request_json($url, 'POST', $body, array_merge(
        ['Content-Type: application/x-www-form-urlencoded', 'Content-Length: ' . strlen($body)],
        $extraHeaders
    ));
}

/** POSTs a raw JSON body and returns the decoded JSON response, or null on any failure. */
function http_post_json_body(string $url, array $payload, array $extraHeaders = []): ?array
{
    $body = json_encode($payload);
    return http_request_json($url, 'POST', $body, array_merge(
        ['Content-Type: application/json', 'Content-Length: ' . strlen($body)],
        $extraHeaders
    ));
}

/** GETs a URL with extra headers and returns the decoded JSON body, or null on any failure. */
function http_get_json(string $url, array $extraHeaders = []): ?array
{
    return http_request_json($url, 'GET', null, $extraHeaders);
}

function http_request_json(string $url, string $method, ?string $body, array $headers): ?array
{
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $body,
            'timeout' => 20,
            'ignore_errors' => true,
        ],
    ]);
    $response = @file_get_contents($url, false, $context);
    $status = http_last_status($http_response_header ?? []);
    if ($response === false || $status < 200 || $status >= 300) {
        return null;
    }
    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

/** Extracts the HTTP status code from PHP's $http_response_header array. */
function http_last_status(array $headers): int
{
    foreach ($headers as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) {
            return (int) $m[1];
        }
    }
    return 0;
}
