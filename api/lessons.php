<?php
/**
 * Nexas Académie — Lessons API (admin only).
 * GET  ?module_id=..                      -> list lessons for a module (with video/resource counts)
 * GET  ?id=..                             -> a single lesson's full detail (for the edit form)
 * POST action=create  module_id=.. title=.. content=.. duration_minutes=.. status=..
 * POST action=update  id=.. title=.. content=.. duration_minutes=.. status=..
 * POST action=delete  id=..
 * POST action=reorder id=.. direction=up|down
 * POST action=reorder_batch module_id=.. order=JSON array of lesson ids (new order, drag-and-drop)
 * POST action=publish id=.. status=draft|published
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/progress.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

function lesson_course_id(PDO $pdo, int $lessonId): int
{
    $stmt = $pdo->prepare('SELECT m.course_id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?');
    $stmt->execute([$lessonId]);
    return (int) $stmt->fetchColumn();
}

try {
    if ($method === 'GET') {
        if (!empty($_GET['id'])) {
            $id = (int) $_GET['id'];
            $stmt = $pdo->prepare(
                'SELECT l.*, m.course_id, m.title AS module_title,
                        v.id AS video_id, v.original_name AS video_name, v.file_size AS video_size
                 FROM lessons l
                 JOIN modules m ON m.id = l.module_id
                 LEFT JOIN lesson_videos v ON v.lesson_id = l.id
                 WHERE l.id = ?'
            );
            $stmt->execute([$id]);
            $lesson = $stmt->fetch();
            if (!$lesson) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Leçon introuvable.']);
                exit;
            }
            $subs = [];
            if ($lesson['video_id']) {
                $s = $pdo->prepare('SELECT id, language, label, original_name FROM video_subtitles WHERE video_id = ? ORDER BY language');
                $s->execute([$lesson['video_id']]);
                $subs = $s->fetchAll();
            }
            $r = $pdo->prepare('SELECT id, title, description, original_name, resource_type, file_size, status FROM resources WHERE lesson_id = ? ORDER BY created_at DESC');
            $r->execute([$id]);
            echo json_encode(['ok' => true, 'lesson' => $lesson, 'subtitles' => $subs, 'resources' => $r->fetchAll()]);
            exit;
        }

        $moduleId = (int) ($_GET['module_id'] ?? 0);
        if (!$moduleId) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'module_id manquant.']);
            exit;
        }
        $stmt = $pdo->prepare(
            'SELECT l.id, l.title, l.duration_minutes, l.position, l.status,
                    (v.id IS NOT NULL) AS has_video,
                    (SELECT COUNT(*) FROM resources r WHERE r.lesson_id = l.id) AS resource_count
             FROM lessons l
             LEFT JOIN lesson_videos v ON v.lesson_id = l.id
             WHERE l.module_id = ? ORDER BY l.position ASC, l.id ASC'
        );
        $stmt->execute([$moduleId]);
        echo json_encode(['ok' => true, 'lessons' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $moduleId = (int) ($_POST['module_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $duration = isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '' ? (int) $_POST['duration_minutes'] : null;
            $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

            if (!$moduleId || $title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Titre ou module manquant.']);
                exit;
            }
            $pos = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?');
            $pos->execute([$moduleId]);
            $nextPos = (int) $pos->fetchColumn();

            $stmt = $pdo->prepare('INSERT INTO lessons (module_id, title, content, duration_minutes, position, status) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$moduleId, $title, $content, $duration, $nextPos, $status]);
            echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $duration = isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '' ? (int) $_POST['duration_minutes'] : null;
            $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

            if (!$id || $title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $courseId = lesson_course_id($pdo, $id);
            $pdo->prepare('UPDATE lessons SET title=?, content=?, duration_minutes=?, status=? WHERE id=?')
                ->execute([$title, $content, $duration, $status, $id]);

            // Recompute progress for every enrolled student — a lesson
            // moving to/from "published" changes the denominator.
            if ($courseId) {
                $enrolled = $pdo->prepare('SELECT user_id FROM enrollments WHERE course_id = ?');
                $enrolled->execute([$courseId]);
                foreach ($enrolled->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                    recompute_course_progress((int) $uid, $courseId);
                }
            }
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
            $courseId = lesson_course_id($pdo, $id);

            // Clean up any uploaded files that belong to this lesson.
            require_once __DIR__ . '/../includes/uploads.php';
            $v = $pdo->prepare('SELECT id, file_path FROM lesson_videos WHERE lesson_id = ?');
            $v->execute([$id]);
            if ($video = $v->fetch()) {
                $subs = $pdo->prepare('SELECT file_path FROM video_subtitles WHERE video_id = ?');
                $subs->execute([$video['id']]);
                foreach ($subs->fetchAll(PDO::FETCH_COLUMN) as $p) {
                    delete_uploaded_file($p);
                }
                delete_uploaded_file($video['file_path']);
            }
            $res = $pdo->prepare('SELECT file_path FROM resources WHERE lesson_id = ?');
            $res->execute([$id]);
            foreach ($res->fetchAll(PDO::FETCH_COLUMN) as $p) {
                delete_uploaded_file($p);
            }

            $pdo->prepare('DELETE FROM lessons WHERE id = ?')->execute([$id]);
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
            $stmt = $pdo->prepare('SELECT module_id, position FROM lessons WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Leçon introuvable.']);
                exit;
            }
            $cmp = $direction === 'up' ? '<' : '>';
            $order = $direction === 'up' ? 'DESC' : 'ASC';
            $neighborStmt = $pdo->prepare(
                "SELECT id, position FROM lessons WHERE module_id = ? AND position $cmp ? ORDER BY position $order LIMIT 1"
            );
            $neighborStmt->execute([$current['module_id'], $current['position']]);
            $neighbor = $neighborStmt->fetch();
            if ($neighbor) {
                $pdo->prepare('UPDATE lessons SET position = ? WHERE id = ?')->execute([$neighbor['position'], $id]);
                $pdo->prepare('UPDATE lessons SET position = ? WHERE id = ?')->execute([$current['position'], $neighbor['id']]);
            }
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'reorder_batch') {
            $moduleId = (int) ($_POST['module_id'] ?? 0);
            $order = json_decode($_POST['order'] ?? '[]', true);
            if (!$moduleId || !is_array($order) || !$order) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $order = array_map('intval', $order);

            // Never trust the client's ordering blindly: the submitted id
            // set must be exactly the set of lessons that actually belong
            // to this module — not a subset, not ids from another module.
            $existingStmt = $pdo->prepare('SELECT id FROM lessons WHERE module_id = ?');
            $existingStmt->execute([$moduleId]);
            $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));

            sort($existingIds);
            $sortedOrder = $order;
            sort($sortedOrder);
            if ($existingIds !== $sortedOrder) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'La liste de leçons ne correspond pas à ce module.']);
                exit;
            }

            $pdo->beginTransaction();
            try {
                $tmpStmt = $pdo->prepare('UPDATE lessons SET position = position + 100000 WHERE id = ?');
                foreach ($order as $id) {
                    $tmpStmt->execute([$id]);
                }
                $finalStmt = $pdo->prepare('UPDATE lessons SET position = ? WHERE id = ?');
                foreach ($order as $i => $id) {
                    $finalStmt->execute([$i + 1, $id]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            echo json_encode(['ok' => true]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    api_error_response($e, 'api/lessons.php');
}
