<?php
/**
 * Nexas Académie — Student management API (admin only).
 * GET  ?action=list&q=..&status=active|inactive        -> search/filter students
 * GET  ?action=profile&id=..                            -> full profile (courses, progress, activity)
 * POST action=status  id=.. status=active|inactive       -> activate/deactivate
 * POST action=update  id=.. name=.. email=..              -> edit student info
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'profile') {
            $id = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, name, email, status, avatar_seed, last_active_at, created_at FROM users WHERE id = ? AND role = "student"');
            $stmt->execute([$id]);
            $student = $stmt->fetch();
            if (!$student) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Étudiant introuvable.']);
                exit;
            }

            $courses = $pdo->prepare(
                'SELECT c.id, c.title, e.progress_percent, e.enrolled_at
                 FROM enrollments e JOIN courses c ON c.id = e.course_id
                 WHERE e.user_id = ? ORDER BY e.enrolled_at DESC'
            );
            $courses->execute([$id]);

            $completedLessons = $pdo->prepare('SELECT COUNT(*) FROM lesson_progress WHERE user_id = ?');
            $completedLessons->execute([$id]);

            $unread = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND recipient_id = ? AND is_read = 0');
            $unread->execute([$id, admin_user_id()]);

            echo json_encode([
                'ok' => true,
                'student' => $student,
                'courses' => $courses->fetchAll(),
                'completed_lessons' => (int) $completedLessons->fetchColumn(),
                'unread_messages' => (int) $unread->fetchColumn(),
            ]);
            exit;
        }

        // list
        $q = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? '';
        $sql = "SELECT u.id, u.name, u.email, u.status, u.avatar_seed, u.last_active_at,
                       DATE_FORMAT(u.created_at, '%e %b %Y') AS joined,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) AS course_count,
                       (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.recipient_id = " . (int) admin_user_id() . " AND m.is_read = 0) AS unread_messages
                FROM users u WHERE u.role = 'student'";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $sql .= ' AND u.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY u.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['ok' => true, 'students' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'status') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND role = "student"')->execute([$status, $id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            if (!$id || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $dupe = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $dupe->execute([$email, $id]);
            if ($dupe->fetch()) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Cet e-mail est déjà utilisé.']);
                exit;
            }
            $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ? AND role = "student"')->execute([$name, $email, $id]);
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
