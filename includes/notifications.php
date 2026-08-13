<?php
/**
 * Nexas Académie — Lightweight in-app notifications.
 * Requires config.php (db()) to be loaded first.
 */

/** Inserts a notification row for the given user. */
function create_notification(int $userId, string $type, string $text, ?string $link = null): void
{
    if (!$userId) {
        return;
    }
    db()->prepare('INSERT INTO notifications (user_id, type, text, link) VALUES (?,?,?,?)')
        ->execute([$userId, $type, $text, $link]);
}

function unread_notification_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}
