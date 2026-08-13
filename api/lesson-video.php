<?php
/**
 * Nexas Académie — Lesson video API (admin only).
 * POST action=upload  lesson_id=..  file=<video>   -> upload/replace the lesson's video
 * POST action=delete  lesson_id=..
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

$action = $_POST['action'] ?? '';
$lessonId = (int) ($_POST['lesson_id'] ?? 0);

if (!$lessonId) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'lesson_id manquant.']);
    exit;
}

$stmt = $pdo->prepare('SELECT m.course_id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?');
$stmt->execute([$lessonId]);
$courseId = (int) $stmt->fetchColumn();
if (!$courseId) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Leçon introuvable.']);
    exit;
}

try {
    if ($action === 'upload') {
        if (empty($_FILES['file'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Aucun fichier vidéo fourni.']);
            exit;
        }
        $result = handle_secure_upload($_FILES['file'], $courseId, 'video');
        if (!$result['ok']) {
            http_response_code(422);
            echo json_encode($result);
            exit;
        }

        // Replacing an existing video: delete old file + its subtitles.
        $old = $pdo->prepare('SELECT id, file_path FROM lesson_videos WHERE lesson_id = ?');
        $old->execute([$lessonId]);
        if ($existing = $old->fetch()) {
            $subs = $pdo->prepare('SELECT file_path FROM video_subtitles WHERE video_id = ?');
            $subs->execute([$existing['id']]);
            foreach ($subs->fetchAll(PDO::FETCH_COLUMN) as $p) {
                delete_uploaded_file($p);
            }
            $pdo->prepare('DELETE FROM lesson_videos WHERE id = ?')->execute([$existing['id']]);
            delete_uploaded_file($existing['file_path']);
        }

        $ins = $pdo->prepare(
            'INSERT INTO lesson_videos (lesson_id, file_path, original_name, mime_type, file_size) VALUES (?,?,?,?,?)'
        );
        $ins->execute([$lessonId, $result['path'], $result['original_name'], $result['mime_type'], $result['size']]);

        echo json_encode(['ok' => true, 'video_id' => (int) $pdo->lastInsertId(), 'original_name' => $result['original_name'], 'size' => $result['size']]);
        exit;
    }

    if ($action === 'delete') {
        $old = $pdo->prepare('SELECT id, file_path FROM lesson_videos WHERE lesson_id = ?');
        $old->execute([$lessonId]);
        if ($existing = $old->fetch()) {
            $subs = $pdo->prepare('SELECT file_path FROM video_subtitles WHERE video_id = ?');
            $subs->execute([$existing['id']]);
            foreach ($subs->fetchAll(PDO::FETCH_COLUMN) as $p) {
                delete_uploaded_file($p);
            }
            $pdo->prepare('DELETE FROM lesson_videos WHERE id = ?')->execute([$existing['id']]);
            delete_uploaded_file($existing['file_path']);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
