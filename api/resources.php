<?php
/**
 * Nexas Académie — Resources API.
 * GET  ?course_id=..&lesson_id=..     -> list resources (admin sees all incl. hidden;
 *                                        a logged-in student only sees visible resources
 *                                        for courses they're enrolled in)
 * POST action=upload  course_id=.. [module_id=..] [lesson_id=..] title=.. description=.. file=<file>  (admin only)
 * POST action=update  id=.. title=.. description=.. status=visible|hidden                              (admin only)
 * POST action=delete  id=..                                                                             (admin only)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/uploads.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $user = require_login_api();
        $isAdmin = is_admin_role($user['role']);

        $courseId = (int) ($_GET['course_id'] ?? 0);
        $lessonId = (int) ($_GET['lesson_id'] ?? 0);

        if (!$isAdmin) {
            if ($courseId && !is_enrolled($user['id'], $courseId)) {
                echo json_encode(['ok' => true, 'resources' => []]);
                exit;
            }
        }

        $sql = 'SELECT r.id, r.title, r.description, r.original_name, r.resource_type, r.file_size, r.status,
                       r.course_id, r.module_id, r.lesson_id, r.created_at, c.title AS course_title
                FROM resources r JOIN courses c ON c.id = r.course_id';
        $where = [];
        $params = [];
        if ($courseId) {
            $where[] = 'r.course_id = ?';
            $params[] = $courseId;
        }
        if ($lessonId) {
            $where[] = 'r.lesson_id = ?';
            $params[] = $lessonId;
        }
        if (!$isAdmin) {
            $where[] = 'r.status = "visible"';
            $where[] = 'r.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?)';
            $params[] = $user['id'];
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY r.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['ok' => true, 'resources' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        require_admin_api();
        $action = $_POST['action'] ?? '';

        if ($action === 'upload') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $moduleId = !empty($_POST['module_id']) ? (int) $_POST['module_id'] : null;
            $lessonId = !empty($_POST['lesson_id']) ? (int) $_POST['lesson_id'] : null;
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if (!$courseId || $title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Cours ou titre manquant.']);
                exit;
            }
            if (empty($_FILES['file'])) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Aucun fichier fourni.']);
                exit;
            }
            $result = handle_secure_upload($_FILES['file'], $courseId, 'resource');
            if (!$result['ok']) {
                http_response_code(422);
                echo json_encode($result);
                exit;
            }
            $type = resource_type_from_extension($result['original_name']);
            $stmt = $pdo->prepare(
                'INSERT INTO resources (course_id, module_id, lesson_id, title, description, file_path, original_name, resource_type, file_size)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$courseId, $moduleId, $lessonId, $title, $description, $result['path'], $result['original_name'], $type, $result['size']]);
            echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = ($_POST['status'] ?? 'visible') === 'hidden' ? 'hidden' : 'visible';
            if (!$id || $title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $pdo->prepare('UPDATE resources SET title=?, description=?, status=? WHERE id=?')
                ->execute([$title, $description, $status, $id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            $stmt = $pdo->prepare('SELECT file_path FROM resources WHERE id = ?');
            $stmt->execute([$id]);
            if ($path = $stmt->fetchColumn()) {
                delete_uploaded_file($path);
            }
            $pdo->prepare('DELETE FROM resources WHERE id = ?')->execute([$id]);
            echo json_encode(['ok' => true]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
