<?php
/**
 * Nexas Académie — Progress helpers.
 * Recomputes an enrollment's progress_percent from completed lessons.
 */

function recompute_course_progress(int $userId, int $courseId): int
{
    $pdo = db();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM lessons l
         JOIN modules m ON m.id = l.module_id
         WHERE m.course_id = ? AND l.status = "published"'
    );
    $stmt->execute([$courseId]);
    $total = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM lesson_progress lp
         JOIN lessons l ON l.id = lp.lesson_id
         JOIN modules m ON m.id = l.module_id
         WHERE m.course_id = ? AND lp.user_id = ? AND l.status = "published"'
    );
    $stmt->execute([$courseId, $userId]);
    $done = (int) $stmt->fetchColumn();

    $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;

    $stmt = $pdo->prepare(
        'INSERT INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE progress_percent = VALUES(progress_percent)'
    );
    $stmt->execute([$userId, $courseId, $percent]);

    return $percent;
}
