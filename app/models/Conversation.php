<?php

class Conversation
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findOrCreateForClient(
        int $apartmentId,
        int $ownerId,
        int $clientId
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO conversations (apartment_id, owner_id, client_id)
            VALUES (:apartment_id, :owner_id, :client_id)
            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)
        ");
        $stmt->execute([
            'apartment_id' => $apartmentId,
            'owner_id' => $ownerId,
            'client_id' => $clientId
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getForUser(int $conversationId, int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT c.id, c.apartment_id, c.owner_id, c.client_id,
                   a.title AS apartment_title, a.city,
                   owner.full_name AS owner_name,
                   client.full_name AS client_name
            FROM conversations c
            INNER JOIN apartments a ON a.id = c.apartment_id
            INNER JOIN users owner ON owner.id = c.owner_id
            INNER JOIN users client ON client.id = c.client_id
            WHERE c.id = :id
              AND (c.owner_id = :owner_id OR c.client_id = :client_id)
            LIMIT 1
        ");
        $stmt->execute([
            'id' => $conversationId,
            'owner_id' => $userId,
            'client_id' => $userId
        ]);
        $conversation = $stmt->fetch();

        return $conversation ?: null;
    }

    public function findForClientApartment(
        int $apartmentId,
        int $clientId
    ): ?array {
        $stmt = $this->db->prepare("
            SELECT id
            FROM conversations
            WHERE apartment_id = :apartment_id AND client_id = :client_id
            LIMIT 1
        ");
        $stmt->execute([
            'apartment_id' => $apartmentId,
            'client_id' => $clientId
        ]);
        $conversationId = $stmt->fetchColumn();

        return $conversationId === false
            ? null
            : $this->getForUser((int) $conversationId, $clientId);
    }

    public function claimFirstContactEmail(int $ownerId, int $clientId): bool
    {
        $insert = $this->db->prepare("
            INSERT IGNORE INTO owner_client_email_notices (owner_id, client_id)
            VALUES (:owner_id, :client_id)
        ");
        $insert->execute([
            'owner_id' => $ownerId,
            'client_id' => $clientId
        ]);

        $claim = $this->db->prepare("
            UPDATE owner_client_email_notices
            SET email_claimed_at = CURRENT_TIMESTAMP
            WHERE owner_id = :owner_id
              AND client_id = :client_id
              AND email_sent_at IS NULL
              AND (
                  email_claimed_at IS NULL
                  OR email_claimed_at < CURRENT_TIMESTAMP - INTERVAL 5 MINUTE
              )
        ");
        $claim->execute([
            'owner_id' => $ownerId,
            'client_id' => $clientId
        ]);

        return $claim->rowCount() === 1;
    }

    public function completeFirstContactEmail(
        int $ownerId,
        int $clientId,
        bool $sent
    ): void {
        $stmt = $this->db->prepare("
            UPDATE owner_client_email_notices
            SET email_sent_at = CASE
                    WHEN :was_sent = 1 THEN CURRENT_TIMESTAMP
                    ELSE email_sent_at
                END,
                email_claimed_at = NULL
            WHERE owner_id = :owner_id AND client_id = :client_id
        ");
        $stmt->execute([
            'was_sent' => $sent ? 1 : 0,
            'owner_id' => $ownerId,
            'client_id' => $clientId
        ]);
    }

    public function getForUserList(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT c.id, c.apartment_id, c.owner_id, c.client_id,
                   a.title AS apartment_title, a.city,
                   CASE WHEN c.owner_id = :owner_user_id
                        THEN client.full_name ELSE owner.full_name END AS other_name,
                   CASE WHEN c.owner_id = :owner_user_id_for_last
                        THEN client.id ELSE owner.id END AS other_user_id,
                   (SELECT m.content FROM messages m
                    WHERE m.conversation_id = c.id
                    ORDER BY m.id DESC LIMIT 1) AS last_content,
                   (SELECT m.created_at FROM messages m
                    WHERE m.conversation_id = c.id
                    ORDER BY m.id DESC LIMIT 1) AS last_message_at,
                   (SELECT COUNT(*) FROM messages unread
                    WHERE unread.conversation_id = c.id
                      AND unread.sender_id <> :sender_user_id
                      AND unread.is_read = 0) AS unread_count
            FROM conversations c
            INNER JOIN apartments a ON a.id = c.apartment_id
            INNER JOIN users owner ON owner.id = c.owner_id
            INNER JOIN users client ON client.id = c.client_id
            WHERE c.owner_id = :owner_filter_id OR c.client_id = :client_filter_id
            ORDER BY
                (SELECT latest.created_at FROM messages latest
                 WHERE latest.conversation_id = c.id
                 ORDER BY latest.id DESC LIMIT 1) DESC,
                c.created_at DESC, c.id DESC
        ");
        $stmt->execute([
            'owner_user_id' => $userId,
            'owner_user_id_for_last' => $userId,
            'sender_user_id' => $userId,
            'owner_filter_id' => $userId,
            'client_filter_id' => $userId
        ]);

        return $stmt->fetchAll();
    }

    public function getUnreadCounts(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT c.id AS conversation_id, COUNT(m.id) AS unread_count
            FROM conversations c
            LEFT JOIN messages m
              ON m.conversation_id = c.id
             AND m.sender_id <> :sender_user_id
             AND m.is_read = 0
            WHERE c.owner_id = :owner_id OR c.client_id = :client_id
            GROUP BY c.id
        ");
        $stmt->execute([
            'sender_user_id' => $userId,
            'owner_id' => $userId,
            'client_id' => $userId
        ]);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int) $row['conversation_id']] = (int) $row['unread_count'];
        }

        return $counts;
    }
}
