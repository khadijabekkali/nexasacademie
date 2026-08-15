<?php
/**
 * Nexas Académie — Student-facing quiz taking API.
 * GET  action=course_quizzes&course_id=..  -> published quizzes for an enrolled course + this student's attempt history
 * GET  action=take&id=..                   -> quiz + questions/options (never includes is_correct) for the student to answer
 * POST action=submit  quiz_id=.. answers=<JSON {question_id: option_id}>
 *
 * Scoring is always computed server-side from quiz_options.is_correct —
 * the client never sends a score, and the correct-answer flags are
 * never included in any response before submission.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/progress.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/i18n_content.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$contentLang = effective_content_language();

/** Attempts already used by this student for a quiz. */
function attempts_used(PDO $pdo, int $quizId, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND submitted_at IS NOT NULL');
    $stmt->execute([$quizId, $userId]);
    return (int) $stmt->fetchColumn();
}

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'course_quizzes') {
            $courseId = (int) ($_GET['course_id'] ?? 0);
            if (!$courseId || (!is_admin_role($user['role']) && !is_enrolled($user['id'], $courseId))) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Accès refusé.']);
                exit;
            }
            $stmt = $pdo->prepare(
                'SELECT z.id, z.title, z.description, z.passing_score, z.max_attempts, z.lesson_id,
                        (SELECT COUNT(*) FROM quiz_questions q WHERE q.quiz_id = z.id) AS question_count
                 FROM quizzes z WHERE z.course_id = ? AND z.status = "published"
                 ORDER BY z.position ASC, z.id ASC'
            );
            $stmt->execute([$courseId]);
            $quizzes = $stmt->fetchAll();

            $bestStmt = $pdo->prepare(
                'SELECT MAX(score_percent) AS best_score, MAX(passed) AS passed
                 FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND submitted_at IS NOT NULL'
            );
            foreach ($quizzes as &$q) {
                $qt = translated_fields('quiz', (int) $q['id'], $q, $contentLang);
                $q['title'] = $qt['title'];
                $q['description'] = $qt['description'];
                $used = attempts_used($pdo, (int) $q['id'], (int) $user['id']);
                $bestStmt->execute([$q['id'], $user['id']]);
                $best = $bestStmt->fetch();
                $q['attempts_used'] = $used;
                $q['attempts_remaining'] = $q['max_attempts'] > 0 ? max(0, (int) $q['max_attempts'] - $used) : null;
                $q['best_score'] = $best['best_score'] !== null ? (int) $best['best_score'] : null;
                $q['passed'] = (bool) ($best['passed'] ?? false);
            }
            unset($q);
            echo json_encode(['ok' => true, 'quizzes' => $quizzes]);
            exit;
        }

        if ($action === 'take') {
            $id = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM quizzes WHERE id = ? AND status = "published"');
            $stmt->execute([$id]);
            $quiz = $stmt->fetch();
            if (!$quiz) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Quiz introuvable.']);
                exit;
            }
            if (!is_admin_role($user['role']) && !is_enrolled($user['id'], (int) $quiz['course_id'])) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Vous devez être inscrit(e) à ce cours.']);
                exit;
            }
            $used = attempts_used($pdo, $id, (int) $user['id']);
            if ($quiz['max_attempts'] > 0 && $used >= (int) $quiz['max_attempts']) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Nombre maximum de tentatives atteint pour ce quiz.']);
                exit;
            }

            $qStmt = $pdo->prepare('SELECT id, question_text, points FROM quiz_questions WHERE quiz_id = ? ORDER BY position ASC, id ASC');
            $qStmt->execute([$id]);
            $questions = $qStmt->fetchAll();
            if (!$questions) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Ce quiz ne contient encore aucune question.']);
                exit;
            }
            // Deliberately excludes is_correct — the client never receives
            // the answer key before submitting.
            $oStmt = $pdo->prepare('SELECT id, option_text FROM quiz_options WHERE question_id = ? ORDER BY position ASC, id ASC');
            foreach ($questions as &$q) {
                $q['question_text'] = translated_fields('quiz_question', (int) $q['id'], $q, $contentLang)['question_text'];
                $oStmt->execute([$q['id']]);
                $options = $oStmt->fetchAll();
                foreach ($options as &$o) {
                    $o['option_text'] = translated_fields('quiz_option', (int) $o['id'], $o, $contentLang)['option_text'];
                }
                unset($o);
                $q['options'] = $options;
            }
            unset($q);

            $quizT = translated_fields('quiz', (int) $quiz['id'], $quiz, $contentLang);
            $quiz['title'] = $quizT['title'];
            $quiz['description'] = $quizT['description'];

            echo json_encode(['ok' => true, 'quiz' => $quiz, 'questions' => $questions, 'attempt_number' => $used + 1]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action !== 'submit') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
            exit;
        }

        $quizId = (int) ($_POST['quiz_id'] ?? 0);
        $answers = json_decode($_POST['answers'] ?? '[]', true);
        if (!is_array($answers)) {
            $answers = [];
        }

        $stmt = $pdo->prepare('SELECT * FROM quizzes WHERE id = ? AND status = "published"');
        $stmt->execute([$quizId]);
        $quiz = $stmt->fetch();
        if (!$quiz) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Quiz introuvable.']);
            exit;
        }
        if (!is_admin_role($user['role']) && !is_enrolled($user['id'], (int) $quiz['course_id'])) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Vous devez être inscrit(e) à ce cours.']);
            exit;
        }
        $used = attempts_used($pdo, $quizId, (int) $user['id']);
        if ($quiz['max_attempts'] > 0 && $used >= (int) $quiz['max_attempts']) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Nombre maximum de tentatives atteint pour ce quiz.']);
            exit;
        }

        // Server-authoritative question/answer-key lookup — the client's
        // submitted `answers` map is only ever used to look up what the
        // student picked, never to determine what's correct.
        $qStmt = $pdo->prepare('SELECT id, points FROM quiz_questions WHERE quiz_id = ?');
        $qStmt->execute([$quizId]);
        $questions = $qStmt->fetchAll();
        if (!$questions) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Ce quiz ne contient encore aucune question.']);
            exit;
        }

        $optStmt = $pdo->prepare('SELECT id, is_correct FROM quiz_options WHERE question_id = ?');

        $totalPoints = 0;
        $earnedPoints = 0;
        $results = [];
        $answerRows = [];

        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $points = (int) $q['points'];
            $totalPoints += $points;

            $optStmt->execute([$qid]);
            $options = $optStmt->fetchAll();
            $validOptionIds = array_column($options, 'id');
            $correctOptionId = null;
            foreach ($options as $o) {
                if ($o['is_correct']) {
                    $correctOptionId = (int) $o['id'];
                    break;
                }
            }

            $selected = $answers[(string) $qid] ?? $answers[$qid] ?? null;
            $selected = $selected !== null ? (int) $selected : null;
            // A selected option that doesn't actually belong to this
            // question (tampered payload) is treated as unanswered.
            if ($selected !== null && !in_array($selected, $validOptionIds, true)) {
                $selected = null;
            }

            $isCorrect = $selected !== null && $selected === $correctOptionId;
            if ($isCorrect) {
                $earnedPoints += $points;
            }

            $results[] = ['question_id' => $qid, 'is_correct' => $isCorrect];
            $answerRows[] = [$qid, $selected, $isCorrect ? 1 : 0];
        }

        $scorePercent = $totalPoints > 0 ? (int) round(($earnedPoints / $totalPoints) * 100) : 0;
        $passed = $scorePercent >= (int) $quiz['passing_score'];

        $pdo->beginTransaction();
        try {
            $attemptStmt = $pdo->prepare(
                'INSERT INTO quiz_attempts (quiz_id, user_id, attempt_number, score_percent, passed, submitted_at)
                 VALUES (?,?,?,?,?,NOW())'
            );
            $attemptStmt->execute([$quizId, $user['id'], $used + 1, $scorePercent, $passed ? 1 : 0]);
            $attemptId = (int) $pdo->lastInsertId();

            $ansStmt = $pdo->prepare(
                'INSERT INTO quiz_attempt_answers (attempt_id, question_id, selected_option_id, is_correct) VALUES (?,?,?,?)'
            );
            foreach ($answerRows as [$qid, $selected, $correct]) {
                $ansStmt->execute([$attemptId, $qid, $selected, $correct]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        // A passed quiz tied to a specific lesson counts as completing
        // that lesson, feeding the existing course-progress mechanism.
        if ($passed && $quiz['lesson_id']) {
            $pdo->prepare('INSERT IGNORE INTO lesson_progress (user_id, lesson_id) VALUES (?, ?)')
                ->execute([$user['id'], (int) $quiz['lesson_id']]);
            recompute_course_progress((int) $user['id'], (int) $quiz['course_id']);
        }

        echo json_encode([
            'ok' => true,
            'score_percent' => $scorePercent,
            'passed' => $passed,
            'passing_score' => (int) $quiz['passing_score'],
            'correct_count' => count(array_filter($results, fn($r) => $r['is_correct'])),
            'total_questions' => count($questions),
            'results' => $results,
            'attempts_remaining' => $quiz['max_attempts'] > 0 ? max(0, (int) $quiz['max_attempts'] - ($used + 1)) : null,
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    api_error_response($e, 'api/quiz-attempts.php');
}
