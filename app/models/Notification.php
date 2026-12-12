<?php

class Notification
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(int $userId, string $content, ?string $link): array
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $stmt = $this->db->prepare("
            INSERT INTO notifications (
                user_id, content, link, email_open_token_hash
            )
            VALUES (:user_id, :content, :link, :token_hash)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'content' => $content,
            'link' => $link,
            'token_hash' => $tokenHash
        ]);
        $notificationId = (int) $this->db->lastInsertId();

        $recipient = $this->db->prepare(
            'SELECT full_name, email FROM users WHERE id = :id LIMIT 1'
        );
        $recipient->execute(['id' => $userId]);
        $user = $recipient->fetch();

        if (!$user) {
            throw new RuntimeException('Notification recipient was not found.');
        }

        return [
            'id' => $notificationId,
            'user_id' => $userId,
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'content' => $content,
            'link' => $link,
            'tracking_token' => $token
        ];
    }

    public function markEmailSent(int $notificationId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET email_sent_at = CURRENT_TIMESTAMP
            WHERE id = :id AND email_sent_at IS NULL
        ");
        $stmt->execute(['id' => $notificationId]);

        return $stmt->rowCount() === 1;
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, content, link, is_read, created_at, email_sent_at
            FROM notifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC
            LIMIT 100
        ");
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public function getOneForUser(int $notificationId, int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, link, is_read
            FROM notifications
            WHERE id = :id AND user_id = :user_id
            LIMIT 1
        ");
        $stmt->execute([
            'id' => $notificationId,
            'user_id' => $userId
        ]);
        $notification = $stmt->fetch();

        return $notification ?: null;
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE id = :id AND user_id = :user_id AND is_read = 0
        ");
        $stmt->execute([
            'id' => $notificationId,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() === 1;
    }

    public function markAllRead(int $userId): int
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute(['user_id' => $userId]);

        return $stmt->rowCount();
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function markReadByTokenHash(string $tokenHash): void
    {
        $stmt = $this->db->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE email_open_token_hash = :token_hash
        ");
        $stmt->execute(['token_hash' => $tokenHash]);
    }
}
