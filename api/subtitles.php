<?php
/**
 * Nexas Académie — Video subtitles API (admin only).
 * POST action=upload  video_id=..  language=en|fr|ar|..  file=<.srt/.vtt>  -> upload/replace
 * POST action=delete  id=..
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/uploads.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
    exit;
}
require_csrf();

const SUBTITLE_LANGS = ['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية'];

$action = $_POST['action'] ?? '';

try {
    if ($action === 'upload') {
        $videoId = (int) ($_POST['video_id'] ?? 0);
        $language = strtolower(trim($_POST['language'] ?? ''));

        if (!$videoId || !isset(SUBTITLE_LANGS[$language])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Vidéo ou langue invalide.']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT l.id AS lesson_id, m.course_id FROM lesson_videos v JOIN lessons l ON l.id = v.lesson_id JOIN modules m ON m.id = l.module_id WHERE v.id = ?');
        $stmt->execute([$videoId]);
        $ctx = $stmt->fetch();
        if (!$ctx) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Vidéo introuvable.']);
            exit;
        }
        if (empty($_FILES['file'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Aucun fichier de sous-titres fourni.']);
            exit;
        }
        $result = handle_secure_upload($_FILES['file'], (int) $ctx['course_id'], 'subtitle');
        if (!$result['ok']) {
            http_response_code(422);
            echo json_encode($result);
            exit;
        }

        $old = $pdo->prepare('SELECT file_path FROM video_subtitles WHERE video_id = ? AND language = ?');
        $old->execute([$videoId, $language]);
        if ($oldPath = $old->fetchColumn()) {
            delete_uploaded_file($oldPath);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO video_subtitles (video_id, language, label, file_path, original_name) VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE label = VALUES(label), file_path = VALUES(file_path), original_name = VALUES(original_name), uploaded_at = NOW()'
        );
        $stmt->execute([$videoId, $language, SUBTITLE_LANGS[$language], $result['path'], $result['original_name']]);

        echo json_encode(['ok' => true, 'language' => $language, 'label' => SUBTITLE_LANGS[$language], 'original_name' => $result['original_name']]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT file_path FROM video_subtitles WHERE id = ?');
        $stmt->execute([$id]);
        if ($path = $stmt->fetchColumn()) {
            delete_uploaded_file($path);
        }
        $pdo->prepare('DELETE FROM video_subtitles WHERE id = ?')->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
