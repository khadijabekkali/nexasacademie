<?php
/**
 * Nexas Académie — Course enrollment API (logged-in student).
 * POST action=enroll  course_id=..
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
    exit;
}
require_csrf();

if (is_admin_role($user['role'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'L\'administrateur ne s\'inscrit pas aux cours.']);
    exit;
}

$courseId = (int) ($_POST['course_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($action !== 'enroll' || !$courseId) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT status FROM courses WHERE id = ?');
    $stmt->execute([$courseId]);
    $status = $stmt->fetchColumn();
    if ($status === false) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Cours introuvable.']);
        exit;
    }
    if ($status !== 'published') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Ce cours n\'est pas publié.']);
        exit;
    }

    $pdo->prepare('INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 0)')
        ->execute([$user['id'], $courseId]);

    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
