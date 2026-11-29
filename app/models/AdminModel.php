
<?php

class AdminModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Get global platform statistics for Admin Dashboard
     */
    public function getStats(): array
    {
        return [
            'total_users' => (int) $this->db
                ->query("SELECT COUNT(*) FROM users")
                ->fetchColumn(),

            'total_owners' => (int) $this->db
                ->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")
                ->fetchColumn(),

            'total_clients' => (int) $this->db
                ->query("SELECT COUNT(*) FROM users WHERE role = 'client'")
                ->fetchColumn(),

            'pending_apartments' => (int) $this->db
                ->query("SELECT COUNT(*) FROM apartments WHERE status = 'pending'")
                ->fetchColumn(),

            'approved_apartments' => (int) $this->db
                ->query("SELECT COUNT(*) FROM apartments WHERE status = 'approved'")
                ->fetchColumn(),

            'total_reservations' => (int) $this->db
                ->query("SELECT COUNT(*) FROM reservations")
                ->fetchColumn(),
        ];
    }

    /**
     * Get all apartments with owner information and cover photo
     */
    public function getAllApartments(): array
    {
        $sql = "
            SELECT a.*, 
                   u.full_name AS owner_name,
                   u.email AS owner_email,
                   (
                       SELECT file_path
                       FROM apartment_photos
                       WHERE apartment_id = a.id
                       ORDER BY is_cover DESC, id ASC
                       LIMIT 1
                   ) AS cover_photo
            FROM apartments a
            JOIN users u ON a.owner_id = u.id
            ORDER BY FIELD(a.status, 'pending', 'approved', 'rejected'),
                     a.created_at DESC
        ";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Approve or reject an apartment and notify its owner
     */
    public function updateApartmentStatus(int $apartmentId, string $status): bool
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            // Find the apartment and its owner
            $stmt = $this->db->prepare(
                "SELECT title, owner_id
                 FROM apartments
                 WHERE id = :id
                 LIMIT 1"
            );

            $stmt->execute(['id' => $apartmentId]);
            $apartment = $stmt->fetch();

            if (!$apartment) {
                $this->db->rollBack();
                return false;
            }

            // Update the apartment status
            $update = $this->db->prepare(
                "UPDATE apartments
                 SET status = :status
                 WHERE id = :id"
            );

            $update->execute([
                'status' => $status,
                'id' => $apartmentId
            ]);

            // Prepare a notification for the owner
            $label = $status === 'approved'
                ? 'approuvée et publiée'
                : 'refusée';

            $message = "Votre annonce « {$apartment['title']} » a été {$label} par l'administrateur.";

            $notification = $this->db->prepare(
                "INSERT INTO notifications (user_id, content, link)
                 VALUES (:user_id, :content, :link)"
            );

            $notification->execute([
                'user_id' => $apartment['owner_id'],
                'content' => $message,
                'link' => '/index.php?page=owner-dashboard'
            ]);

            // Both operations succeeded
            $this->db->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Get all reservations across the platform
     */
    public function getAllReservations(): array
    {
        $sql = "
            SELECT r.*,
                   a.title AS apartment_title,
                   a.city,
                   c.full_name AS client_name,
                   o.full_name AS owner_name
            FROM reservations r
            JOIN apartments a ON r.apartment_id = a.id
            JOIN users c ON r.client_id = c.id
            JOIN users o ON a.owner_id = o.id
            ORDER BY r.created_at DESC
        ";

        return $this->db->query($sql)->fetchAll();
    }
}
