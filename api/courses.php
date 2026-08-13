<?php
/**
 * Nexas Académie — Courses API (admin only).
 * GET    action=list&q=search           -> list/search courses
 * GET    action=detail&id=..            -> full course detail (course builder page)
 * POST   action=create                  -> create a course (Admin is always the instructor)
 * POST   action=update&id=..            -> update a course (+ optional new thumbnail)
 * POST   action=delete&id=..            -> delete a course (+ all its files)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/uploads.php';

header('Content-Type: application/json; charset=utf-8');
$admin = require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

function course_slug(string $title, int $id = 0): string
{
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
    return $id ? $slug . '-' . $id : $slug;
}

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'detail') {
            $id = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT c.*, u.name AS instructor_name
                 FROM courses c LEFT JOIN users u ON u.id = c.instructor_id
                 WHERE c.id = ?'
            );
            $stmt->execute([$id]);
            $course = $stmt->fetch();
            if (!$course) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Cours introuvable.']);
                exit;
            }
            echo json_encode(['ok' => true, 'course' => $course]);
            exit;
        }

        $q = trim($_GET['q'] ?? '');
        $sql = 'SELECT c.id, c.title, c.category, c.status, c.thumbnail_path, c.price, c.level,
                       c.modules_count AS modules,
                       COALESCE(COUNT(DISTINCT e.id), 0) AS students,
                       (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = c.id) AS lessons
                FROM courses c
                LEFT JOIN enrollments e ON e.course_id = c.id';
        $params = [];
        if ($q !== '') {
            $sql .= ' WHERE c.title LIKE ?';
            $params[] = "%$q%";
        }
        $sql .= ' GROUP BY c.id ORDER BY c.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['ok' => true, 'courses' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $shortDesc = trim($_POST['short_description'] ?? '');
            $fullDesc = trim($_POST['full_description'] ?? '');
            $categoryId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
            $level = in_array($_POST['level'] ?? '', ['debutant', 'intermediaire', 'avance', 'tous'], true) ? $_POST['level'] : 'tous';
            $duration = isset($_POST['duration_hours']) && $_POST['duration_hours'] !== '' ? (float) $_POST['duration_hours'] : null;
            $language = trim($_POST['language'] ?? '') ?: 'Français';
            $price = isset($_POST['price']) && $_POST['price'] !== '' ? max(0, (float) $_POST['price']) : 0;
            $tags = trim($_POST['tags'] ?? '');
            $objectives = trim($_POST['objectives'] ?? '');
            $requirements = trim($_POST['requirements'] ?? '');
            $learnOutcomes = trim($_POST['learn_outcomes'] ?? '');
            $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

            if ($title === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Le titre est requis.']);
                exit;
            }

            $categoryName = 'Général';
            if ($categoryId) {
                $cat = $pdo->prepare('SELECT name FROM categories WHERE id = ?');
                $cat->execute([$categoryId]);
                $categoryName = $cat->fetchColumn() ?: 'Général';
            }

            // The Admin is always the sole instructor/mentor — never a
            // client-supplied value, and there is no "pick a mentor" UI.
            $instructorId = $admin['id'];

            $thumbnailPath = null;
            if (!empty($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
                $courseIdForUpload = $id ?: 0;
                if (!$courseIdForUpload) {
                    // Need an id first for the folder structure — create the row, then attach.
                    $stmt = $pdo->prepare(
                        'INSERT INTO courses (title, category, category_id, description, short_description, full_description,
                            level, duration_hours, language, price, tags, objectives, requirements, learn_outcomes, instructor_id, status)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                    );
                    $stmt->execute([$title, $categoryName, $categoryId, $shortDesc, $shortDesc, $fullDesc,
                        $level, $duration, $language, $price, $tags, $objectives, $requirements, $learnOutcomes, $instructorId, $status]);
                    $id = (int) $pdo->lastInsertId();
                    $pdo->prepare('UPDATE courses SET slug = ? WHERE id = ?')->execute([course_slug($title, $id), $id]);
                    $action = 'update'; // fall through to thumbnail attach + normal update path below is skipped; row already inserted
                }
                $result = handle_secure_upload($_FILES['thumbnail'], $id, 'thumbnail');
                if (!$result['ok']) {
                    http_response_code(422);
                    echo json_encode($result);
                    exit;
                }
                $old = $pdo->prepare('SELECT thumbnail_path FROM courses WHERE id = ?');
                $old->execute([$id]);
                if ($oldPath = $old->fetchColumn()) {
                    delete_uploaded_file($oldPath);
                }
                $thumbnailPath = $result['path'];
            }

            if ($id) {
                $sql = 'UPDATE courses SET title=?, category=?, category_id=?, description=?, short_description=?, full_description=?,
                            level=?, duration_hours=?, language=?, price=?, tags=?, objectives=?, requirements=?, learn_outcomes=?, status=?';
                $params = [$title, $categoryName, $categoryId, $shortDesc, $shortDesc, $fullDesc,
                    $level, $duration, $language, $price, $tags, $objectives, $requirements, $learnOutcomes, $status];
                if ($thumbnailPath) {
                    $sql .= ', thumbnail_path=?';
                    $params[] = $thumbnailPath;
                }
                $sql .= ' WHERE id=?';
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                echo json_encode(['ok' => true, 'id' => $id]);
                exit;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO courses (title, category, category_id, description, short_description, full_description,
                    level, duration_hours, language, price, tags, objectives, requirements, learn_outcomes, instructor_id, status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$title, $categoryName, $categoryId, $shortDesc, $shortDesc, $fullDesc,
                $level, $duration, $language, $price, $tags, $objectives, $requirements, $learnOutcomes, $instructorId, $status]);
            $newId = (int) $pdo->lastInsertId();
            $pdo->prepare('UPDATE courses SET slug = ? WHERE id = ?')->execute([course_slug($title, $newId), $newId]);
            echo json_encode(['ok' => true, 'id' => $newId]);
            exit;
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            // Clean up every uploaded file that belongs to this course.
            $paths = $pdo->prepare('SELECT thumbnail_path FROM courses WHERE id = ?');
            $paths->execute([$id]);
            delete_uploaded_file($paths->fetchColumn());

            $videos = $pdo->prepare(
                'SELECT v.id, v.file_path FROM lesson_videos v
                 JOIN lessons l ON l.id = v.lesson_id JOIN modules m ON m.id = l.module_id
                 WHERE m.course_id = ?'
            );
            $videos->execute([$id]);
            foreach ($videos->fetchAll() as $v) {
                $subs = $pdo->prepare('SELECT file_path FROM video_subtitles WHERE video_id = ?');
                $subs->execute([$v['id']]);
                foreach ($subs->fetchAll(PDO::FETCH_COLUMN) as $p) {
                    delete_uploaded_file($p);
                }
                delete_uploaded_file($v['file_path']);
            }
            $res = $pdo->prepare('SELECT file_path FROM resources WHERE course_id = ?');
            $res->execute([$id]);
            foreach ($res->fetchAll(PDO::FETCH_COLUMN) as $p) {
                delete_uploaded_file($p);
            }

            $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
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
