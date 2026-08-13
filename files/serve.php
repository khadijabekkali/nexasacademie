<?php
/**
 * Nexas Académie — Gated file delivery.
 *
 * Every course file (video, subtitle, resource, thumbnail) is streamed
 * through this script instead of being linked to directly, so access
 * control is enforced server-side on every download/view — not just by
 * hiding links in the UI:
 *   - The Admin/Mentor can access everything.
 *   - A student can access a file only if they are enrolled in the
 *     course it belongs to (and, for thumbnails, published courses are
 *     public so they can show up in the catalog).
 *
 * Usage: files/serve.php?type=video|subtitle|resource|thumbnail&id=123
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/uploads.php';

$type = $_GET['type'] ?? '';
$id = (int) ($_GET['id'] ?? 0);
$pdo = db();

if (!$id || !in_array($type, ['video', 'subtitle', 'resource', 'thumbnail', 'payment_proof'], true)) {
    http_response_code(400);
    exit('Requête invalide.');
}

$user = current_user();
$isAdmin = $user && is_admin_role($user['role']);

function deny(): void
{
    http_response_code(403);
    exit('Accès refusé.');
}

function stream_file(string $relativePath, string $downloadName, ?string $mime = null): void
{
    $full = UPLOAD_ROOT . '/' . ltrim($relativePath, '/');
    $real = realpath($full);
    $rootReal = realpath(UPLOAD_ROOT);
    if (!$real || !$rootReal || !str_starts_with($real, $rootReal) || !is_file($real)) {
        http_response_code(404);
        exit('Fichier introuvable.');
    }
    $mime = $mime ?: (new finfo(FILEINFO_MIME_TYPE))->file($real) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($real));
    header('Content-Disposition: inline; filename="' . rawurlencode($downloadName) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    readfile($real);
    exit;
}

if ($type === 'thumbnail') {
    $stmt = $pdo->prepare('SELECT thumbnail_path, status FROM courses WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || !$row['thumbnail_path']) {
        http_response_code(404);
        exit('Introuvable.');
    }
    if ($row['status'] !== 'published' && !$isAdmin) {
        deny();
    }
    stream_file($row['thumbnail_path'], 'thumbnail.jpg');
}

if ($type === 'video') {
    $stmt = $pdo->prepare(
        'SELECT v.file_path, v.original_name, v.mime_type, l.status AS lesson_status, m.course_id
         FROM lesson_videos v
         JOIN lessons l ON l.id = v.lesson_id
         JOIN modules m ON m.id = l.module_id
         WHERE v.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Introuvable.');
    }
    if (!$isAdmin) {
        if (!$user || $row['lesson_status'] !== 'published' || !is_enrolled($user['id'], (int) $row['course_id'])) {
            deny();
        }
    }
    stream_file($row['file_path'], $row['original_name'] ?: 'video', $row['mime_type']);
}

if ($type === 'subtitle') {
    $stmt = $pdo->prepare(
        'SELECT s.file_path, s.original_name, l.status AS lesson_status, m.course_id
         FROM video_subtitles s
         JOIN lesson_videos v ON v.id = s.video_id
         JOIN lessons l ON l.id = v.lesson_id
         JOIN modules m ON m.id = l.module_id
         WHERE s.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Introuvable.');
    }
    if (!$isAdmin) {
        if (!$user || $row['lesson_status'] !== 'published' || !is_enrolled($user['id'], (int) $row['course_id'])) {
            deny();
        }
    }
    stream_file($row['file_path'], $row['original_name'] ?: 'subtitle.vtt', 'text/vtt');
}

if ($type === 'resource') {
    $stmt = $pdo->prepare('SELECT file_path, original_name, status, course_id FROM resources WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Introuvable.');
    }
    if (!$isAdmin) {
        if (!$user || $row['status'] !== 'visible' || !is_enrolled($user['id'], (int) $row['course_id'])) {
            deny();
        }
    }
    stream_file($row['file_path'], $row['original_name'] ?: 'resource');
}

if ($type === 'payment_proof') {
    $stmt = $pdo->prepare('SELECT proof_file_path, proof_original_name, user_id FROM payments WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || !$row['proof_file_path']) {
        http_response_code(404);
        exit('Introuvable.');
    }
    // Only the Admin or the student who submitted this payment may view
    // the proof — never any other student.
    if (!$isAdmin && (!$user || (int) $row['user_id'] !== (int) $user['id'])) {
        deny();
    }
    stream_file($row['proof_file_path'], $row['proof_original_name'] ?: 'proof');
}
