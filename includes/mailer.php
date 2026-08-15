<?php
/**
 * Nexas Académie — Outgoing mail (verification / password-reset links).
 *
 * Zero-dependency by design (no Composer/PHPMailer required):
 *   - If SMTP_HOST is set (see .env.example), send_mail() speaks SMTP
 *     directly over a socket — this is what real hosting should use,
 *     since most hosts don't have a local MTA reachable via mail().
 *   - Otherwise it falls back to PHP's built-in mail(). On hosts without
 *     mail() configured (most local dev setups), sending fails silently
 *     and the message is logged instead — callers must not treat a
 *     failed send as fatal to the underlying action (the token is
 *     already stored either way; a generic "check your email" message
 *     is still correct UX and avoids leaking which addresses have
 *     accounts).
 */

function app_base_url(): string
{
    if (APP_BASE_URL !== '') {
        return rtrim(APP_BASE_URL, '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

/**
 * Sends a plain-text email. Returns true if the message was handed off
 * successfully (SMTP-accepted, or mail()-accepted, or — as a last
 * resort in dev environments with neither configured — logged so the
 * calling flow is never blocked by mail delivery).
 */
function send_mail(string $to, string $subject, string $body): bool
{
    $smtpHost = getenv('SMTP_HOST') ?: '';

    if ($smtpHost !== '') {
        $result = smtp_send_mail($smtpHost, $to, $subject, $body);
        if ($result === true) {
            return true;
        }
        error_log("[mailer] SMTP send to {$to} failed: {$result}");
        return true; // never block the underlying action on a mail failure
    }

    $headers = [
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'Content-Type: text/plain; charset=utf-8',
        'X-Mailer: NexasAcademie',
    ];

    $ok = @mail($to, $subject, $body, implode("\r\n", $headers));

    if (!$ok) {
        // No local MTA configured — don't fail the request. In
        // development, log the full body so verification/reset links
        // (which the body contains) are still reachable without a real
        // mail server. In production, never write a token-bearing body
        // to a log file — logs/.htaccess blocks direct web access, but
        // that's Apache-only (nginx ignores .htaccess entirely, per the
        // note in the root .htaccess) and anyone with log/shell access
        // shouldn't be able to read live reset/verification tokens.
        if (APP_ENV === 'production') {
            error_log("[mailer] Could not send via mail() to {$to} — subject: {$subject} (SMTP_HOST not configured and no local MTA; body withheld from logs in production)");
        } else {
            error_log("[mailer] Could not send via mail() to {$to} — subject: {$subject}\n{$body}");
        }
    }

    return true;
}

/**
 * Minimal SMTP client: connects, optionally STARTTLS/AUTH LOGIN, sends
 * one plain-text message, disconnects. Returns true on success or a
 * string describing the failure.
 *
 * Config (see .env.example): SMTP_HOST, SMTP_PORT (default 587),
 * SMTP_SECURE ('tls' = STARTTLS on 587, 'ssl' = implicit TLS on 465,
 * '' = unencrypted), SMTP_USER, SMTP_PASS (omit both to skip AUTH).
 */
function smtp_send_mail(string $host, string $to, string $subject, string $body): bool|string
{
    $port = (int) (getenv('SMTP_PORT') ?: 587);
    $secureEnv = getenv('SMTP_SECURE');
    $secure = strtolower($secureEnv === false ? 'tls' : $secureEnv);
    $user = getenv('SMTP_USER') ?: '';
    $pass = getenv('SMTP_PASS') ?: '';
    $timeout = 15;

    $transport = $secure === 'ssl' ? 'ssl://' . $host : $host;
    $sock = @stream_socket_client($transport . ':' . $port, $errno, $errstr, $timeout);
    if (!$sock) {
        return "connexion échouée ({$errstr})";
    }
    stream_set_timeout($sock, $timeout);

    $read = function () use ($sock): string {
        $data = '';
        while (($line = fgets($sock, 515)) !== false) {
            $data .= $line;
            // Multi-line replies use "250-", the final line uses "250 ".
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        return $data;
    };
    $write = function (string $cmd) use ($sock): void {
        fwrite($sock, $cmd . "\r\n");
    };
    $expect = function (string $resp, array $codes) {
        $code = (int) substr($resp, 0, 3);
        return in_array($code, $codes, true) ? true : "réponse inattendue : {$resp}";
    };

    $selfName = parse_url(app_base_url(), PHP_URL_HOST) ?: 'localhost';

    $greeting = $read();
    if (($err = $expect($greeting, [220])) !== true) {
        fclose($sock);
        return $err;
    }

    $write("EHLO {$selfName}");
    $ehlo = $read();
    if (($err = $expect($ehlo, [250])) !== true) {
        fclose($sock);
        return $err;
    }

    if ($secure === 'tls') {
        $write('STARTTLS');
        if (($err = $expect($read(), [220])) !== true) {
            fclose($sock);
            return $err;
        }
        if (!@stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($sock);
            return 'échec de la négociation TLS (STARTTLS)';
        }
        $write("EHLO {$selfName}");
        if (($err = $expect($read(), [250])) !== true) {
            fclose($sock);
            return $err;
        }
    }

    if ($user !== '' && $pass !== '') {
        $write('AUTH LOGIN');
        if (($err = $expect($read(), [334])) !== true) {
            fclose($sock);
            return $err;
        }
        $write(base64_encode($user));
        if (($err = $expect($read(), [334])) !== true) {
            fclose($sock);
            return $err;
        }
        $write(base64_encode($pass));
        if (($err = $expect($read(), [235])) !== true) {
            fclose($sock);
            return 'authentification SMTP refusée';
        }
    }

    $write('MAIL FROM:<' . MAIL_FROM . '>');
    if (($err = $expect($read(), [250])) !== true) {
        fclose($sock);
        return $err;
    }

    $write('RCPT TO:<' . $to . '>');
    if (($err = $expect($read(), [250, 251])) !== true) {
        fclose($sock);
        return $err;
    }

    $write('DATA');
    if (($err = $expect($read(), [354])) !== true) {
        fclose($sock);
        return $err;
    }

    $headers = implode("\r\n", [
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'Date: ' . date('r'),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'X-Mailer: NexasAcademie',
    ]);
    // Dot-stuff any line that starts with '.' so it isn't read as the
    // end-of-data marker, per RFC 5321.
    $escapedBody = preg_replace('/^\./m', '..', $body);
    $write($headers . "\r\n\r\n" . $escapedBody . "\r\n.");
    if (($err = $expect($read(), [250])) !== true) {
        fclose($sock);
        return $err;
    }

    $write('QUIT');
    fclose($sock);
    return true;
}
