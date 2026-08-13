<?php
/**
 * Nexas Académie — Student ⇄ Admin/Mentor messaging API.
 *
 * The Admin is the platform's only Mentor, so every student has exactly
 * one conversation: with the Admin. The Admin sees one conversation per
 * student.
 *
 * GET  action=conversations                        (admin only) -> one row per student with last message + unread count
 * GET  action=thread [&with=<user_id>]              -> message list. Students always talk to the Admin (with= ignored);
 *                                                       the Admin must pass &with=<student_id>. Marks the other side's
 *                                                       messages as read as a side effect of opening the thread.
 * POST action=send  body=.. [with=<user_id>] [course_id=..] [lesson_id=..]
 * POST action=delete id=..                          (admin only)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$isAdmin = is_admin_role($user['role']);
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'thread';

        if ($action === 'conversations') {
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Réservé à l\'administrateur.']);
                exit;
            }
            $stmt = $pdo->prepare(
                "SELECT u.id, u.name, u.email, u.avatar_seed,
                        (SELECT m.body FROM messages m WHERE (m.sender_id = u.id AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = u.id) ORDER BY m.created_at DESC LIMIT 1) AS last_message,
                        (SELECT m.created_at FROM messages m WHERE (m.sender_id = u.id AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = u.id) ORDER BY m.created_at DESC LIMIT 1) AS last_at,
                        (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.recipient_id = ? AND m.is_read = 0) AS unread
                 FROM users u
                 WHERE u.role = 'student'
                 ORDER BY last_at IS NULL, last_at DESC"
            );
            $stmt->execute([$user['id'], $user['id'], $user['id'], $user['id'], $user['id']]);
            echo json_encode(['ok' => true, 'conversations' => $stmt->fetchAll()]);
            exit;
        }

        // thread
        if ($isAdmin) {
            $with = (int) ($_GET['with'] ?? 0);
            if (!$with) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Paramètre with= requis pour l\'administrateur.']);
                exit;
            }
        } else {
            $with = admin_user_id();
            if (!$with) {
                echo json_encode(['ok' => true, 'messages' => [], 'with' => null]);
                exit;
            }
        }

        $stmt = $pdo->prepare(
            "SELECT m.id, m.sender_id, m.recipient_id, m.body, m.is_read, m.created_at, m.course_id, m.lesson_id,
                    c.title AS course_title, l.title AS lesson_title
             FROM messages m
             LEFT JOIN courses c ON c.id = m.course_id
             LEFT JOIN lessons l ON l.id = m.lesson_id
             WHERE (m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?)
             ORDER BY m.created_at ASC"
        );
        $stmt->execute([$user['id'], $with, $with, $user['id']]);
        $messages = $stmt->fetchAll();

        // Opening the thread marks the other party's messages as read.
        $pdo->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = ? AND recipient_id = ? AND is_read = 0')
            ->execute([$with, $user['id']]);

        $withUser = $pdo->prepare('SELECT id, name, avatar_seed FROM users WHERE id = ?');
        $withUser->execute([$with]);

        echo json_encode(['ok' => true, 'messages' => $messages, 'with' => $withUser->fetch()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'send') {
            $body = trim($_POST['body'] ?? '');
            $courseId = !empty($_POST['course_id']) ? (int) $_POST['course_id'] : null;
            $lessonId = !empty($_POST['lesson_id']) ? (int) $_POST['lesson_id'] : null;

            if ($body === '' || mb_strlen($body) > 4000) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Message vide ou trop long.']);
                exit;
            }

            if ($isAdmin) {
                $recipientId = (int) ($_POST['with'] ?? 0);
                $check = $pdo->prepare('SELECT 1 FROM users WHERE id = ? AND role = "student"');
                $check->execute([$recipientId]);
                if (!$recipientId || !$check->fetchColumn()) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'error' => 'Destinataire invalide.']);
                    exit;
                }
            } else {
                $recipientId = admin_user_id();
                if (!$recipientId) {
                    http_response_code(500);
                    echo json_encode(['ok' => false, 'error' => 'Aucun administrateur configuré.']);
                    exit;
                }
                // A student may only tag a course/lesson they're enrolled in.
                if ($courseId && !is_enrolled($user['id'], $courseId)) {
                    $courseId = null;
                    $lessonId = null;
                }
            }

            $stmt = $pdo->prepare('INSERT INTO messages (sender_id, recipient_id, course_id, lesson_id, body) VALUES (?,?,?,?,?)');
            $stmt->execute([$user['id'], $recipientId, $courseId, $lessonId, $body]);

            create_notification(
                $recipientId,
                'new_message',
                "Nouveau message de {$user['name']}.",
                $isAdmin ? 'messages.php' : ('admin-messages.php?with=' . $user['id'])
            );

            echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'delete') {
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Réservé à l\'administrateur.']);
                exit;
            }
            $id = (int) ($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
                exit;
            }
            $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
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
