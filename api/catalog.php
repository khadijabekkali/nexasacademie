<?php
/**
 * Nexas Académie — Public course catalog search/filter API.
 * No authentication required: only ever returns published courses.
 *
 * GET action=list [&q=][&category=][&level=][&price=all|free|paid]
 *                  [&sort=recent|title|price_asc|price_desc][&exclude=1,2,3]
 * GET action=categories -> distinct categories among published courses
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n_content.php';

header('Content-Type: application/json; charset=utf-8');
$pdo = db();
$contentLang = effective_content_language();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
    exit;
}

$action = $_GET['action'] ?? 'list';

try {
    if ($action === 'categories') {
        $stmt = $pdo->query("SELECT DISTINCT category FROM courses WHERE status = 'published' ORDER BY category ASC");
        echo json_encode(['ok' => true, 'categories' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
        exit;
    }

    $q = trim($_GET['q'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $level = trim($_GET['level'] ?? '');
    $price = trim($_GET['price'] ?? 'all');
    $sort = trim($_GET['sort'] ?? 'recent');
    $exclude = array_filter(array_map('intval', explode(',', $_GET['exclude'] ?? '')));

    $where = ["c.status = 'published'"];
    $params = [];

    if ($q !== '') {
        $where[] = '(c.title LIKE ? OR c.short_description LIKE ? OR c.description LIKE ? OR c.category LIKE ?)';
        $params[] = "%$q%";
        $params[] = "%$q%";
        $params[] = "%$q%";
        $params[] = "%$q%";
    }
    if ($category !== '' && $category !== 'all') {
        $where[] = 'c.category = ?';
        $params[] = $category;
    }
    if (in_array($level, ['debutant', 'intermediaire', 'avance', 'tous'], true)) {
        $where[] = 'c.level = ?';
        $params[] = $level;
    }
    if ($price === 'free') {
        $where[] = 'c.price = 0';
    } elseif ($price === 'paid') {
        $where[] = 'c.price > 0';
    }
    if ($exclude) {
        $where[] = 'c.id NOT IN (' . implode(',', array_fill(0, count($exclude), '?')) . ')';
        foreach ($exclude as $id) {
            $params[] = $id;
        }
    }

    $orderBy = match ($sort) {
        'title' => 'c.title ASC',
        'price_asc' => 'c.price ASC',
        'price_desc' => 'c.price DESC',
        default => 'c.created_at DESC',
    };

    $sql = 'SELECT c.id, c.title, c.category, c.description, c.short_description, c.thumbnail_path,
                   c.level, c.price, c.modules_count,
                   (SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = c.id AND l.status = "published") AS lesson_count
            FROM courses c
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ' . $orderBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll();
    foreach ($courses as &$c) {
        $ct = translated_fields('course', (int) $c['id'], $c, $contentLang);
        $c['title'] = $ct['title'];
        $c['short_description'] = $ct['short_description'];
    }
    unset($c);
    echo json_encode(['ok' => true, 'courses' => $courses]);
} catch (PDOException $e) {
    api_error_response($e, 'api/catalog.php');
}
