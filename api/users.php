<?php
/**
 * Nexas Académie — Users API (admin only).
 * GET    ?action=list&q=search    -> list/search users
 * POST   action=create            -> create a user
 * POST   action=update&id=..      -> update a user
 * POST   action=delete&id=..      -> delete a user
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
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') {
            $stmt = $pdo->prepare(
                'SELECT id, name, email, role, status, avatar_seed, DATE_FORMAT(created_at, "%e %b %Y") AS joined
                 FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC'
            );
            $like = "%$q%";
            $stmt->execute([$like, $like]);
        } else {
            $stmt = $pdo->query(
                'SELECT id, name, email, role, status, avatar_seed, DATE_FORMAT(created_at, "%e %b %Y") AS joined
                 FROM users ORDER BY created_at DESC'
            );
        }
        echo json_encode(['ok' => true, 'users' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        require_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $name  = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            // Only two roles exist: Student, and Admin (the platform's
            // single Admin/Mentor). There is no separate mentor role.
            $role  = in_array($_POST['role'] ?? '', ['Étudiant', 'Admin'], true) ? $_POST['role'] : 'Étudiant';
            $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Nom ou e-mail invalide.']);
                exit;
            }
            $dbRole = ['Étudiant' => 'student', 'Admin' => 'admin'][$role];
            $seed = preg_replace('/[^a-z0-9\-]/', '-', strtolower($name));
            $tempPassword = bin2hex(random_bytes(6));

            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, status, avatar_seed, must_change_password) VALUES (?,?,?,?,?,?,1)'
            );
            $stmt->execute([$name, $email, password_hash($tempPassword, PASSWORD_DEFAULT), $dbRole, $status, $seed]);
            // Returned once, here only — never stored or logged in plaintext.
            // The account is unusable until the Admin hands this to the new
            // user, who is forced to replace it on first login.
            echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'temp_password' => $tempPassword]);
            exit;
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $name  = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            $role  = $_POST['role'] ?? 'Étudiant';
            $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            $dbRole = ['Étudiant' => 'student', 'Admin' => 'admin'][$role] ?? 'student';

            if (!$id || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Données invalides.']);
                exit;
            }
            if ($dbRole === 'student') {
                $adminCount = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role = "admin" AND id != ?');
                $adminCount->execute([$id]);
                if ((int) $adminCount->fetchColumn() === 0) {
                    http_response_code(409);
                    echo json_encode(['ok' => false, 'error' => 'Impossible de retirer le dernier compte administrateur.']);
                    exit;
                }
            }
            $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, role=?, status=? WHERE id=?');
            $stmt->execute([$name, $email, $dbRole, $status, $id]);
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
            $currentAdmin = current_user();
            if ($id === (int) $currentAdmin['id']) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => 'Vous ne pouvez pas supprimer votre propre compte administrateur.']);
                exit;
            }
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['ok' => true]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Requête invalide.']);
} catch (PDOException $e) {
    api_error_response($e, 'api/users.php');
}
