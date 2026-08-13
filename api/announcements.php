<?php
/**
 * Nexas Académie — Announcements API.
 * GET  [?course_id=..]                 -> list (student sees announcements for
 *                                          enrolled courses + global ones; admin sees all)
 * POST action=create title=.. body=.. [course_id=..]   (admin only)
 * POST action=delete id=..                              (admin only)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$isAdmin = is_admin_role($user['role']);
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $courseId = (int) ($_GET['course_id'] ?? 0);
        $sql = 'SELECT a.id, a.title, a.body, a.course_id, a.created_at, c.title AS course_title
                FROM announcements a LEFT JOIN courses c ON c.id = a.course_id';
        $where = [];
        $params = [];
        if ($courseId) {
            $where[] = '(a.course_id = ? OR a.course_id IS NULL)';
            $params[] = $courseId;
        } elseif (!$isAdmin) {
            $where[] = '(a.course_id IS NULL OR a.course_id IN (SELECT course_id FROM enrollments WHERE user_id = ?))';
            $params[] = $user['id'];
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY a.created_at DESC LIMIT 20';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['ok' => true, 'announcements' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Réservé à l\'administrateur.']);
            exit;
        }
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $title = trim($_POST['title'] ?? '');
            $body = trim($_POST['body'] ?? '');
            $courseId = !empty($_POST['course_id']) ? (int) $_POST['course_id'] : null;
            if ($title === '' || $body === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Titre et message requis.']);
                exit;
            }
            $stmt = $pdo->prepare('INSERT INTO announcements (course_id, title, body, created_by) VALUES (?,?,?,?)');
            $stmt->execute([$courseId, $title, $body, $user['id']]);
            echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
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
