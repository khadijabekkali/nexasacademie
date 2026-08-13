<?php
/**
 * Nexas Académie — Public contact form submissions (admin only).
 *
 * GET  action=list                  -> all submissions, newest first
 * POST action=set-status id=.. status=new|read|replied
 * POST action=delete id=..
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
        $stmt = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC');
        echo json_encode(['ok' => true, 'messages' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'ID manquant.']);
            exit;
        }

        if ($action === 'set-status') {
            $status = $_POST['status'] ?? '';
            if (!in_array($status, ['new', 'read', 'replied'], true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Statut invalide.']);
                exit;
            }
            $pdo->prepare('UPDATE contact_messages SET status = ? WHERE id = ?')->execute([$status, $id]);
            echo json_encode(['ok' => true]);
            exit;
        }

        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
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
