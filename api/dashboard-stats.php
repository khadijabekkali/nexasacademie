<?php
/**
 * Nexas Académie — Admin dashboard statistics API (admin only).
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$pdo = db();

try {
    $stats = [
        'students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
        'active_students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn(),
        'courses' => (int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn(),
        'published_courses' => (int) $pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'published'")->fetchColumn(),
        'draft_courses' => (int) $pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'draft'")->fetchColumn(),
        'lessons' => (int) $pdo->query('SELECT COUNT(*) FROM lessons')->fetchColumn(),
        'resources' => (int) $pdo->query('SELECT COUNT(*) FROM resources')->fetchColumn(),
        'videos' => (int) $pdo->query('SELECT COUNT(*) FROM lesson_videos')->fetchColumn(),
        'messages' => (int) $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
        'unread_messages' => (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0 AND recipient_id = ' . (int) admin_user_id())->fetchColumn(),
        'enrollments' => (int) $pdo->query('SELECT COUNT(*) FROM enrollments')->fetchColumn(),
    ];

    $avgProgress = $pdo->query('SELECT AVG(progress_percent) FROM enrollments')->fetchColumn();
    $stats['completion_rate'] = $avgProgress !== null ? (int) round((float) $avgProgress) : 0;

    $recentStudents = $pdo->query(
        "SELECT id, name, email, avatar_seed, DATE_FORMAT(created_at, '%e %b %Y') AS joined
         FROM users WHERE role = 'student' ORDER BY created_at DESC LIMIT 5"
    )->fetchAll();

    $recentCourses = $pdo->query(
        'SELECT id, title, status, category, DATE_FORMAT(created_at, "%e %b %Y") AS created
         FROM courses ORDER BY created_at DESC LIMIT 5'
    )->fetchAll();

    $recentMessages = $pdo->prepare(
        'SELECT m.id, m.body, m.created_at, u.name AS student_name
         FROM messages m JOIN users u ON u.id = m.sender_id
         WHERE m.recipient_id = ? ORDER BY m.created_at DESC LIMIT 5'
    );
    $recentMessages->execute([admin_user_id()]);

    echo json_encode([
        'ok' => true,
        'stats' => $stats,
        'recent_students' => $recentStudents,
        'recent_courses' => $recentCourses,
        'recent_messages' => $recentMessages->fetchAll(),
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
