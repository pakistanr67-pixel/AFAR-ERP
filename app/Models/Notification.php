<?php

namespace App\Models;

class Notification extends BaseModel
{
    public function create(int $userId, string $title, string $message, string $channel = 'in_app', ?string $link = null): void
    {
        $sql = 'INSERT INTO notifications (user_id, title, message, link, channel, is_read, created_at)
                VALUES (:user_id, :title, :message, :link, :channel, 0, NOW())';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'channel' => $channel,
        ]);
    }

    public function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM notifications WHERE id = :id AND user_id = :user_id LIMIT 1');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function unreadByUser(int $userId): array
    {
        $stmt = $this->db()->prepare('SELECT * FROM notifications WHERE user_id = :user_id AND is_read = 0 ORDER BY created_at DESC');
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function existsRecent(int $userId, string $title, string $message, int $withinHours = 24): bool
    {
        $hours = max(1, $withinHours);
        $sql = 'SELECT COUNT(*) AS total
                FROM notifications
                WHERE user_id = :user_id
                  AND title = :title
                  AND message = :message
                  AND created_at >= DATE_SUB(NOW(), INTERVAL ' . $hours . ' HOUR)';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
        ]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function allByUser(int $userId, int $limit = 100): array
    {
        $stmt = $this->db()->prepare('SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC, id DESC LIMIT ' . (int)$limit);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function markAsRead(int $id, int $userId): bool
    {
        $stmt = $this->db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id');
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function markAllRead(int $userId): bool
    {
        $stmt = $this->db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0');
        return $stmt->execute(['user_id' => $userId]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute(['user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}
