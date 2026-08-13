<?php
/**
 * Nexas Académie — Modules API (admin only).
 * GET  ?course_id=..                    -> list modules (with lesson counts) for a course
 * POST action=create  course_id=.. title=..
 * POST action=rename  id=.. title=..
 * POST action=delete  id=..
 * POST action=reorder id=.. direction=up|down
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

function sync_modules_count(PDO $pdo, int $courseId): void
{
    $pdo->prepare('UPDATE courses SET modules_count = (SELECT COUNT(*) FROM modules WHERE course_id = ?) WHERE id = ?')
        ->execute([$courseId, $courseId]);
}

try {
    if ($method === 'GET') {
        $courseId = (int) ($_GET['course_id'] ?? 0);
        if (!$courseId) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'course_id manquant.']);
            exit;
        }
        $stmt = $pdo->prepare(
            'SELECT m.id, m.title, m.position,
                    (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id) AS lesson_count
             FROM modules m WHERE m.course_id = ? ORDER BY m.position ASC, m.id ASC'
        );
        $stmt->execute([$courseId]);
        echo json_encode(['ok' => true, 'modules' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            if (!$courseId || $title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Titre ou cours manquant.']);
                exit;
            }
            $pos = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM modules WHERE course_id = ?');
            $pos->execute([$courseId]);
            $nextPos = (int) $pos->fetchColumn();

            $stmt = $pdo->prepare('INSERT INTO modules (course_id, title, position) VALUES (?,?,?)');
            $stmt->execute([$courseId, $title, $nextPos]);
            $newId = (int) $pdo->lastInsertId();
            sync_modules_count($pdo, $courseId);
            echo json_encode(['ok' => true, 'id' => $newId]);
            exit;
        }

        if ($action === 'rename') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            if (!$id || $title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $pdo->prepare('UPDATE modules SET title = ? WHERE id = ?')->execute([$title, $id]);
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
            $c = $pdo->prepare('SELECT course_id FROM modules WHERE id = ?');
            $c->execute([$id]);
            $courseId = (int) $c->fetchColumn();
            $pdo->prepare('DELETE FROM modules WHERE id = ?')->execute([$id]);
            if ($courseId) {
                sync_modules_count($pdo, $courseId);
            }
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'reorder') {
            $id = (int) ($_POST['id'] ?? 0);
            $direction = $_POST['direction'] ?? '';
            if (!$id || !in_array($direction, ['up', 'down'], true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $stmt = $pdo->prepare('SELECT course_id, position FROM modules WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Module introuvable.']);
                exit;
            }
            $cmp = $direction === 'up' ? '<' : '>';
            $order = $direction === 'up' ? 'DESC' : 'ASC';
            $neighborStmt = $pdo->prepare(
                "SELECT id, position FROM modules WHERE course_id = ? AND position $cmp ? ORDER BY position $order LIMIT 1"
            );
            $neighborStmt->execute([$current['course_id'], $current['position']]);
            $neighbor = $neighborStmt->fetch();
            if ($neighbor) {
                $pdo->prepare('UPDATE modules SET position = ? WHERE id = ?')->execute([$neighbor['position'], $id]);
                $pdo->prepare('UPDATE modules SET position = ? WHERE id = ?')->execute([$current['position'], $neighbor['id']]);
            }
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
