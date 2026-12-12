<?php

class Message
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(int $conversationId, int $senderId, string $content): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO messages (conversation_id, sender_id, content)
            VALUES (:conversation_id, :sender_id, :content)
        ");
        $stmt->execute([
            'conversation_id' => $conversationId,
            'sender_id' => $senderId,
            'content' => $content
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getForConversation(int $conversationId): array
    {
        $stmt = $this->db->prepare("
            SELECT recent.id, recent.conversation_id, recent.sender_id,
                   recent.content, recent.is_read, recent.created_at,
                   u.full_name AS sender_name
            FROM (
                SELECT id, conversation_id, sender_id, content, is_read, created_at
                FROM messages
                WHERE conversation_id = :conversation_id
            ) recent
            INNER JOIN users u ON u.id = recent.sender_id
            ORDER BY recent.id ASC
        ");
        $stmt->execute(['conversation_id' => $conversationId]);

        return $stmt->fetchAll();
    }

    public function getAfter(int $conversationId, int $lastMessageId): array
    {
        $stmt = $this->db->prepare("
            SELECT m.id, m.conversation_id, m.sender_id, m.content,
                   m.is_read, m.created_at, u.full_name AS sender_name
            FROM messages m
            INNER JOIN users u ON u.id = m.sender_id
            WHERE m.conversation_id = :conversation_id
              AND m.id > :last_message_id
            ORDER BY m.id ASC
            LIMIT 100
        ");
        $stmt->execute([
            'conversation_id' => $conversationId,
            'last_message_id' => $lastMessageId
        ]);

        return $stmt->fetchAll();
    }

    public function markRead(
        int $conversationId,
        int $recipientId,
        array $messageIds
    ): int {
        if (empty($messageIds)) {
            return 0;
        }

        $placeholders = [];
        $parameters = [
            'conversation_id' => $conversationId,
            'recipient_id' => $recipientId
        ];

        foreach (array_values($messageIds) as $index => $messageId) {
            $key = 'message_id_' . $index;
            $placeholders[] = ':' . $key;
            $parameters[$key] = $messageId;
        }

        $stmt = $this->db->prepare("
            UPDATE messages
            SET is_read = 1
            WHERE conversation_id = :conversation_id
              AND sender_id <> :recipient_id
              AND is_read = 0
              AND id IN (" . implode(', ', $placeholders) . ")
        ");
        $stmt->execute($parameters);

        return $stmt->rowCount();
    }

    public function getReadOwnMessageIds(
        int $conversationId,
        int $senderId
    ): array {
        $stmt = $this->db->prepare("
            SELECT id
            FROM messages
            WHERE conversation_id = :conversation_id
              AND sender_id = :sender_id
              AND is_read = 1
        ");
        $stmt->execute([
            'conversation_id' => $conversationId,
            'sender_id' => $senderId
        ]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
