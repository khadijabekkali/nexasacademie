<?php
/**
 * Nexas Académie — Lesson progress API (logged-in student).
 * POST action=complete    lesson_id=..
 * POST action=uncomplete  lesson_id=..
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/progress.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
    exit;
}
require_csrf();

$action = $_POST['action'] ?? '';
$lessonId = (int) ($_POST['lesson_id'] ?? 0);

if (!$lessonId || !in_array($action, ['complete', 'uncomplete'], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT m.course_id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?');
    $stmt->execute([$lessonId]);
    $courseId = (int) $stmt->fetchColumn();
    if (!$courseId) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Leçon introuvable.']);
        exit;
    }
    if (!is_enrolled($user['id'], $courseId)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Vous n\'êtes pas inscrit(e) à ce cours.']);
        exit;
    }

    if ($action === 'complete') {
        $pdo->prepare('INSERT IGNORE INTO lesson_progress (user_id, lesson_id) VALUES (?, ?)')
            ->execute([$user['id'], $lessonId]);
    } else {
        $pdo->prepare('DELETE FROM lesson_progress WHERE user_id = ? AND lesson_id = ?')
            ->execute([$user['id'], $lessonId]);
    }

    $percent = recompute_course_progress($user['id'], $courseId);
    echo json_encode(['ok' => true, 'progress_percent' => $percent]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
