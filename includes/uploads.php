<?php
/**
 * Nexas Académie — Secure upload helpers.
 *
 * All course files (videos, subtitles, resources, thumbnails) are
 * stored under /uploads/courses/{course_id}/{kind}/ with a random,
 * collision-free filename. The original extension is kept only after
 * being checked against a whitelist AND the real MIME type of the
 * file content (never trust the client-supplied extension/MIME).
 * Executable/script file types are rejected outright.
 */

const UPLOAD_ROOT = __DIR__ . '/../uploads';

/** Extensions that must never be accepted into an upload directory. */
const UPLOAD_BLOCKED_EXTENSIONS = [
    'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'pht',
    'exe', 'sh', 'bat', 'cmd', 'com', 'cgi', 'pl', 'py', 'rb',
    'jar', 'js', 'mjs', 'htaccess', 'config', 'asp', 'aspx', 'jsp',
];

const UPLOAD_KINDS = [
    'video' => [
        'dir' => 'videos',
        'extensions' => ['mp4', 'webm', 'mov'],
        'mimes' => ['video/mp4', 'video/webm', 'video/quicktime'],
        'max_bytes' => 1024 * 1024 * 1024, // 1 GB
    ],
    'subtitle' => [
        'dir' => 'subtitles',
        'extensions' => ['srt', 'vtt'],
        'mimes' => ['text/plain', 'text/vtt', 'application/x-subrip', 'application/octet-stream'],
        'max_bytes' => 5 * 1024 * 1024, // 5 MB
    ],
    'resource' => [
        'dir' => 'resources',
        'extensions' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'xls', 'xlsx'],
        'mimes' => [
            'application/pdf', 'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip', 'application/x-zip-compressed',
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        ],
        'max_bytes' => 100 * 1024 * 1024, // 100 MB
    ],
    'thumbnail' => [
        'dir' => 'thumbnails',
        'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'max_bytes' => 8 * 1024 * 1024, // 8 MB
    ],
    'payment_proof' => [
        'dir' => 'payment_proof',
        'extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
        'mimes' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
        'max_bytes' => 10 * 1024 * 1024, // 10 MB
    ],
];

/**
 * Validates and stores an uploaded file ($_FILES[...] entry) for the
 * given course under the given kind ('video'|'subtitle'|'resource'|'thumbnail').
 *
 * Returns ['ok' => true, 'path' => relative-path-from-uploads-root,
 * 'original_name', 'mime_type', 'size'] or ['ok' => false, 'error' => string].
 */
function handle_secure_upload(array $file, int $courseId, string $kind): array
{
    if (!isset(UPLOAD_KINDS[$kind])) {
        return ['ok' => false, 'error' => 'Type de téléversement inconnu.'];
    }
    $spec = UPLOAD_KINDS[$kind];

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Requête de fichier invalide.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Aucun fichier envoyé.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Erreur de téléversement (code ' . $file['error'] . ').'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Téléversement invalide.'];
    }
    if ($file['size'] <= 0 || $file['size'] > $spec['max_bytes']) {
        $maxMb = round($spec['max_bytes'] / (1024 * 1024));
        return ['ok' => false, 'error' => "Fichier vide ou trop volumineux (max {$maxMb} Mo)."];
    }

    $originalName = $file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($ext === '' || in_array($ext, UPLOAD_BLOCKED_EXTENSIONS, true)) {
        return ['ok' => false, 'error' => 'Type de fichier non autorisé.'];
    }
    if (!in_array($ext, $spec['extensions'], true)) {
        return ['ok' => false, 'error' => 'Extension non autorisée pour ce type de contenu (.' . $ext . ').'];
    }

    // Never trust the extension alone: sniff the real content type.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';

    // Subtitle files (.srt/.vtt) are plain text and finfo often reports
    // them as text/plain regardless of extension — accept that, but for
    // every other kind require the sniffed MIME to be in the whitelist.
    if (!in_array($detectedMime, $spec['mimes'], true)) {
        return ['ok' => false, 'error' => 'Contenu de fichier non reconnu ou non autorisé (' . $detectedMime . ').'];
    }

    $courseDir = UPLOAD_ROOT . '/courses/' . $courseId . '/' . $spec['dir'];
    if (!is_dir($courseDir) && !mkdir($courseDir, 0755, true) && !is_dir($courseDir)) {
        return ['ok' => false, 'error' => 'Impossible de créer le dossier de destination.'];
    }
    ensure_upload_dir_protected(UPLOAD_ROOT . '/courses/' . $courseId);

    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $courseDir . '/' . $randomName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Échec de l\'enregistrement du fichier.'];
    }
    @chmod($destination, 0644);

    $relativePath = 'courses/' . $courseId . '/' . $spec['dir'] . '/' . $randomName;

    return [
        'ok' => true,
        'path' => $relativePath,
        'original_name' => basename($originalName),
        'mime_type' => $detectedMime,
        'size' => (int) $file['size'],
    ];
}

/**
 * Writes a .htaccess denying script execution and direct listing in the
 * given upload directory (defense in depth for Apache deployments; all
 * downloads go through files/serve.php which enforces authentication).
 */
function ensure_upload_dir_protected(string $dir): void
{
    $htaccess = $dir . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "php_flag engine off\nAddHandler cgi-script .php .php3 .php4 .php5 .phtml .pl .py .pht\nOptions -ExecCGI -Indexes\n<FilesMatch \"\\.(php|php\\d|phtml|pht|phar|cgi|pl|py|sh)$\">\nRequire all denied\n</FilesMatch>\n");
    }
}

/** Deletes an uploaded file (relative path from the uploads root) if it exists. */
function delete_uploaded_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $full = UPLOAD_ROOT . '/' . ltrim($relativePath, '/');
    $real = realpath($full);
    $rootReal = realpath(UPLOAD_ROOT);
    if ($real && $rootReal && str_starts_with($real, $rootReal) && is_file($real)) {
        @unlink($real);
    }
}

function resource_type_from_extension(string $filename): string
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return match ($ext) {
        'pdf' => 'pdf',
        'doc', 'docx' => 'docx',
        'ppt', 'pptx' => 'ppt',
        'xls', 'xlsx' => 'xlsx',
        'zip' => 'zip',
        'jpg', 'jpeg', 'png', 'gif', 'webp' => 'image',
        default => 'other',
    };
}

function human_file_size(?int $bytes): string
{
    if (!$bytes) {
        return '—';
    }
    $units = ['o', 'Ko', 'Mo', 'Go'];
    $i = 0;
    $size = (float) $bytes;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return round($size, 1) . ' ' . $units[$i];
}
