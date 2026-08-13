<?php
/**
 * Nexas Académie — In-app notifications API (any logged-in user).
 * GET  action=list                  -> the 20 most recent notifications + unread count
 * POST action=mark_read  id=..      -> mark one notification read
 * POST action=mark_all_read         -> mark every notification read
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT id, type, text, link, created_at, read_at FROM notifications
             WHERE user_id = ? ORDER BY created_at DESC LIMIT 20'
        );
        $stmt->execute([$user['id']]);
        echo json_encode([
            'ok' => true,
            'notifications' => $stmt->fetchAll(),
            'unread' => unread_notification_count((int) $user['id']),
        ]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'mark_read') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ? AND read_at IS NULL')
                ->execute([$id, $user['id']]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'mark_all_read') {
            $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL')
                ->execute([$user['id']]);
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
