<?php
/**
 * Nexas Académie — Verifications API (admin only).
 * GET  ?status=pending|verified|rejected|all   -> list verification items
 * POST action=approve&id=..                    -> mark verified (+ side effects)
 * POST action=reject&id=..                      -> mark rejected
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $status = $_GET['status'] ?? 'pending';
        $sql = 'SELECT v.id, v.type, v.title, v.detail, v.status, v.user_id,
                       DATE_FORMAT(v.created_at, "%e %b %Y à %H:%i") AS created,
                       u.name AS user_name
                FROM verifications v
                LEFT JOIN users u ON u.id = v.user_id';
        $params = [];
        if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $sql .= ' WHERE v.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY v.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['ok' => true, 'items' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id || !in_array($action, ['approve', 'reject'], true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
            exit;
        }

        $newStatus = $action === 'approve' ? 'verified' : 'rejected';

        $stmt = $pdo->prepare('SELECT * FROM verifications WHERE id = ?');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Élément introuvable.']);
            exit;
        }

        $pdo->prepare('UPDATE verifications SET status=?, resolved_at=NOW() WHERE id=?')
            ->execute([$newStatus, $id]);

        // Side effects: approving an account verification activates the user.
        if ($action === 'approve' && $item['type'] === 'account' && $item['user_id']) {
            $pdo->prepare('UPDATE users SET email_verified=1, status="active" WHERE id=?')
                ->execute([$item['user_id']]);
        }

        if ($item['user_id']) {
            $verb = $action === 'approve' ? 'approuvée' : 'rejetée';
            create_notification(
                (int) $item['user_id'],
                'verification_' . $newStatus,
                "Votre demande « {$item['title']} » a été {$verb}.",
                null
            );
        }

        echo json_encode(['ok' => true, 'status' => $newStatus]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
