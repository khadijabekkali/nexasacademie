<?php
/**
 * Nexas Académie — Quizzes API (admin only; student-facing quiz taking
 * lives in api/quiz-attempts.php).
 * GET    ?course_id=..              -> list quizzes for a course
 * GET    ?id=..                     -> full quiz detail incl. questions/options (admin edit view)
 * POST   action=create              course_id=.. module_id=.. lesson_id=.. title=.. description=.. passing_score=.. max_attempts=..
 * POST   action=update  id=..       (same fields)
 * POST   action=delete  id=..
 * POST   action=publish id=.. status=draft|published
 * POST   action=create_question     quiz_id=.. question_text=.. points=.. options=<JSON array of {text, is_correct}>
 * POST   action=update_question id=.. question_text=.. points=.. options=<JSON>
 * POST   action=delete_question id=..
 * POST   action=reorder_question id=.. direction=up|down
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Validates and normalizes the options payload for a question: exactly
 * 2-8 non-empty options, exactly one marked correct. Returns the
 * decoded array or null if invalid.
 */
function parse_quiz_options(string $json): ?array
{
    $options = json_decode($json, true);
    if (!is_array($options) || count($options) < 2 || count($options) > 8) {
        return null;
    }
    $correctCount = 0;
    $clean = [];
    foreach ($options as $opt) {
        $text = trim((string) ($opt['text'] ?? ''));
        if ($text === '') {
            return null;
        }
        $isCorrect = !empty($opt['is_correct']);
        if ($isCorrect) {
            $correctCount++;
        }
        $clean[] = ['text' => $text, 'is_correct' => $isCorrect];
    }
    return $correctCount === 1 ? $clean : null;
}

try {
    if ($method === 'GET') {
        if (!empty($_GET['id'])) {
            $id = (int) $_GET['id'];
            $stmt = $pdo->prepare('SELECT * FROM quizzes WHERE id = ?');
            $stmt->execute([$id]);
            $quiz = $stmt->fetch();
            if (!$quiz) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Quiz introuvable.']);
                exit;
            }
            $qStmt = $pdo->prepare('SELECT id, question_text, points, position FROM quiz_questions WHERE quiz_id = ? ORDER BY position ASC, id ASC');
            $qStmt->execute([$id]);
            $questions = $qStmt->fetchAll();
            $oStmt = $pdo->prepare('SELECT id, option_text, is_correct, position FROM quiz_options WHERE question_id = ? ORDER BY position ASC, id ASC');
            foreach ($questions as &$q) {
                $oStmt->execute([$q['id']]);
                $q['options'] = $oStmt->fetchAll();
            }
            unset($q);
            echo json_encode(['ok' => true, 'quiz' => $quiz, 'questions' => $questions]);
            exit;
        }

        $courseId = (int) ($_GET['course_id'] ?? 0);
        if (!$courseId) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'course_id manquant.']);
            exit;
        }
        $stmt = $pdo->prepare(
            'SELECT z.id, z.title, z.status, z.passing_score, z.max_attempts, z.lesson_id, z.module_id,
                    (SELECT COUNT(*) FROM quiz_questions q WHERE q.quiz_id = z.id) AS question_count,
                    l.title AS lesson_title
             FROM quizzes z LEFT JOIN lessons l ON l.id = z.lesson_id
             WHERE z.course_id = ? ORDER BY z.position ASC, z.id ASC'
        );
        $stmt->execute([$courseId]);
        echo json_encode(['ok' => true, 'quizzes' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $courseId = (int) ($_POST['course_id'] ?? 0);
            $moduleId = !empty($_POST['module_id']) ? (int) $_POST['module_id'] : null;
            $lessonId = !empty($_POST['lesson_id']) ? (int) $_POST['lesson_id'] : null;
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $passingScore = max(0, min(100, (int) ($_POST['passing_score'] ?? 70)));
            $maxAttempts = max(0, (int) ($_POST['max_attempts'] ?? 3));

            if ($title === '' || (!$id && !$courseId)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Titre ou cours manquant.']);
                exit;
            }

            if ($id) {
                $pdo->prepare(
                    'UPDATE quizzes SET title=?, description=?, module_id=?, lesson_id=?, passing_score=?, max_attempts=? WHERE id=?'
                )->execute([$title, $description, $moduleId, $lessonId, $passingScore, $maxAttempts, $id]);
                echo json_encode(['ok' => true, 'id' => $id]);
                exit;
            }

            $pos = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM quizzes WHERE course_id = ?');
            $pos->execute([$courseId]);
            $nextPos = (int) $pos->fetchColumn();

            $stmt = $pdo->prepare(
                'INSERT INTO quizzes (course_id, module_id, lesson_id, title, description, passing_score, max_attempts, position)
                 VALUES (?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$courseId, $moduleId, $lessonId, $title, $description, $passingScore, $maxAttempts, $nextPos]);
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
            $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'publish') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            if ($status === 'published') {
                $count = $pdo->prepare('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?');
                $count->execute([$id]);
                if ((int) $count->fetchColumn() === 0) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'error' => 'Impossible de publier un quiz sans questions.']);
                    exit;
                }
            }
            $pdo->prepare('UPDATE quizzes SET status = ? WHERE id = ?')->execute([$status, $id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'create_question' || $action === 'update_question') {
            $id = (int) ($_POST['id'] ?? 0);
            $quizId = (int) ($_POST['quiz_id'] ?? 0);
            $text = trim($_POST['question_text'] ?? '');
            $points = max(1, (int) ($_POST['points'] ?? 1));
            $options = parse_quiz_options($_POST['options'] ?? '[]');

            if ($text === '' || $options === null || (!$id && !$quizId)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Question invalide : il faut un énoncé et exactement une bonne réponse parmi 2 à 8 options.']);
                exit;
            }

            if ($id) {
                $qz = $pdo->prepare('SELECT quiz_id FROM quiz_questions WHERE id = ?');
                $qz->execute([$id]);
                $quizId = (int) $qz->fetchColumn();
                if (!$quizId) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'error' => 'Question introuvable.']);
                    exit;
                }
                $pdo->prepare('UPDATE quiz_questions SET question_text = ?, points = ? WHERE id = ?')
                    ->execute([$text, $points, $id]);
                $pdo->prepare('DELETE FROM quiz_options WHERE question_id = ?')->execute([$id]);
                $questionId = $id;
            } else {
                $pos = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM quiz_questions WHERE quiz_id = ?');
                $pos->execute([$quizId]);
                $nextPos = (int) $pos->fetchColumn();
                $stmt = $pdo->prepare('INSERT INTO quiz_questions (quiz_id, question_text, points, position) VALUES (?,?,?,?)');
                $stmt->execute([$quizId, $text, $points, $nextPos]);
                $questionId = (int) $pdo->lastInsertId();
            }

            $optStmt = $pdo->prepare('INSERT INTO quiz_options (question_id, option_text, is_correct, position) VALUES (?,?,?,?)');
            foreach ($options as $i => $opt) {
                $optStmt->execute([$questionId, $opt['text'], $opt['is_correct'] ? 1 : 0, $i]);
            }
            echo json_encode(['ok' => true, 'id' => $questionId]);
            exit;
        }

        if ($action === 'delete_question') {
            $id = (int) ($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?')->execute([$id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'reorder_question') {
            $id = (int) ($_POST['id'] ?? 0);
            $direction = $_POST['direction'] ?? '';
            if (!$id || !in_array($direction, ['up', 'down'], true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $stmt = $pdo->prepare('SELECT quiz_id, position FROM quiz_questions WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Question introuvable.']);
                exit;
            }
            $cmp = $direction === 'up' ? '<' : '>';
            $order = $direction === 'up' ? 'DESC' : 'ASC';
            $neighborStmt = $pdo->prepare(
                "SELECT id, position FROM quiz_questions WHERE quiz_id = ? AND position $cmp ? ORDER BY position $order LIMIT 1"
            );
            $neighborStmt->execute([$current['quiz_id'], $current['position']]);
            $neighbor = $neighborStmt->fetch();
            if ($neighbor) {
                $pdo->prepare('UPDATE quiz_questions SET position = ? WHERE id = ?')->execute([$neighbor['position'], $id]);
                $pdo->prepare('UPDATE quiz_questions SET position = ? WHERE id = ?')->execute([$current['position'], $neighbor['id']]);
            }
            echo json_encode(['ok' => true]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    api_error_response($e, 'api/quizzes.php');
}
