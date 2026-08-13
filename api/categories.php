<?php
/**
 * Nexas Académie — Categories API (admin only).
 * GET  -> list categories
 * POST action=create name=..
 * POST action=rename id=.. name=..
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
        $rows = $pdo->query(
            'SELECT c.id, c.name, COUNT(co.id) AS courses
             FROM categories c LEFT JOIN courses co ON co.category_id = c.id
             GROUP BY c.id ORDER BY c.name ASC'
        )->fetchAll();
        echo json_encode(['ok' => true, 'categories' => $rows]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Le nom est requis.']);
                exit;
            }
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
            echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
            exit;
        }

        if ($action === 'rename') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            if (!$id || $name === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            $old = $pdo->prepare('SELECT name FROM categories WHERE id = ?');
            $old->execute([$id]);
            $oldName = $old->fetchColumn();

            $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
            // Keep the denormalized courses.category text column in sync.
            if ($oldName !== false) {
                $pdo->prepare('UPDATE courses SET category = ? WHERE category_id = ?')->execute([$name, $id]);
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
            $inUse = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE category_id = ?');
            $inUse->execute([$id]);
            if ((int) $inUse->fetchColumn() > 0) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Cette catégorie est utilisée par des cours.']);
                exit;
            }
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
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
