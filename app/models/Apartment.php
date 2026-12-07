<?php
class Apartment
{
    private PDO $db;
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }
    /**
     * Ajouter un appartement pour un propriétaire.
     * Le statut initial est toujours pending.
     */
    public function create(
        int $ownerId,
        array $data
    ): int {
        $sql = "
            INSERT INTO apartments (
                owner_id,
                title,
                description,
                address,
                city,
                price_per_night,
                rooms,
                max_capacity,
                status,
                is_active
            ) VALUES (
                :owner_id,
                :title,
                :description,
                :address,
                :city,
                :price_per_night,
                :rooms,
                :max_capacity,
                'pending',
                1
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'owner_id' => $ownerId,
            'title' => $data['title'],
            'description' => $data['description'],
            'address' => $data['address'],
            'city' => $data['city'],
            'price_per_night' => $data['price_per_night'],
            'rooms' => $data['rooms'],
            'max_capacity' => $data['max_capacity']
        ]);
        return (int) $this->db->lastInsertId();
    }
    private function ownerListingFilters(
        int $ownerId,
        string $search,
        string $status,
        string $activation
    ): array {
        $allowedStatuses = ['all', 'pending', 'approved', 'rejected'];
        $allowedActivations = ['all', 'active', 'inactive'];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid apartment status filter.');
        }
        if (!in_array($activation, $allowedActivations, true)) {
            throw new InvalidArgumentException('Invalid apartment activation filter.');
        }

        $conditions = ['a.owner_id = :owner_id'];
        $parameters = ['owner_id' => $ownerId];

        if ($search !== '') {
            $conditions[] = '(a.title LIKE :title_search OR a.city LIKE :city_search)';
            $parameters['title_search'] = '%' . $search . '%';
            $parameters['city_search'] = '%' . $search . '%';
        }
        if ($status !== 'all') {
            $conditions[] = 'a.status = :status';
            $parameters['status'] = $status;
        }
        if ($activation === 'active') {
            $conditions[] = 'a.is_active = 1';
        } elseif ($activation === 'inactive') {
            $conditions[] = 'a.is_active = 0';
        }

        return [
            'where' => implode(' AND ', $conditions),
            'parameters' => $parameters
        ];
    }

    public function countOwnerListings(
        int $ownerId,
        string $search,
        string $status,
        string $activation
    ): int {
        $filters = $this->ownerListingFilters(
            $ownerId,
            $search,
            $status,
            $activation
        );
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM apartments a WHERE ' . $filters['where']
        );
        $stmt->execute($filters['parameters']);

        return (int) $stmt->fetchColumn();
    }

    public function getOwnerListingsPage(
        int $ownerId,
        string $search,
        string $status,
        string $activation,
        int $limit,
        int $offset
    ): array {
        if ($limit < 1 || $offset < 0) {
            throw new InvalidArgumentException('Invalid apartment pagination values.');
        }

        $filters = $this->ownerListingFilters(
            $ownerId,
            $search,
            $status,
            $activation
        );
        $stmt = $this->db->prepare("
            SELECT a.*,
                (
                    SELECT file_path
                    FROM apartment_photos
                    WHERE apartment_id = a.id
                    ORDER BY is_cover DESC, id ASC
                    LIMIT 1
                ) AS cover_photo
            FROM apartments a
            WHERE {$filters['where']}
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($filters['parameters'] as $name => $value) {
            $stmt->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getOwnerStats(int $ownerId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN status = 'approved' AND is_active = 1 THEN 1 ELSE 0 END), 0) AS published,
                COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive
            FROM apartments
            WHERE owner_id = :owner_id
        ");
        $stmt->execute(['owner_id' => $ownerId]);

        return $stmt->fetch();
    }

    /**
     * Consulter un appartement appartenant au propriétaire.
     */
    public function getByIdForOwner(
        int $apartmentId,
        int $ownerId
    ): array|false {
        $sql = "
            SELECT *
            FROM apartments
            WHERE id = :id
            AND owner_id = :owner_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return $stmt->fetch();
    }

    /**
     * Verrouiller un appartement appartenant au propriétaire dans une transaction.
     */
    public function lockForOwner(int $apartmentId, int $ownerId): bool
    {
        $stmt = $this->db->prepare("
            SELECT id
            FROM apartments
            WHERE id = :id
            AND owner_id = :owner_id
            FOR UPDATE
        ");
        $stmt->execute([
            'id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function countPhotosForOwner(int $apartmentId, int $ownerId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM apartment_photos p
            INNER JOIN apartments a ON a.id = p.apartment_id
            WHERE p.apartment_id = :apartment_id
            AND a.owner_id = :owner_id
        ");
        $stmt->execute([
            'apartment_id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getPhotosForOwner(int $apartmentId, int $ownerId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.id, p.file_path, p.is_cover
            FROM apartment_photos p
            INNER JOIN apartments a ON a.id = p.apartment_id
            WHERE p.apartment_id = :apartment_id
            AND a.owner_id = :owner_id
            ORDER BY p.is_cover DESC, p.id ASC
        ");
        $stmt->execute([
            'apartment_id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return $stmt->fetchAll();
    }

    public function addPhotoForOwner(
        int $apartmentId,
        int $ownerId,
        string $filePath,
        bool $isCover
    ): bool {
        $stmt = $this->db->prepare("
            INSERT INTO apartment_photos (apartment_id, file_path, is_cover)
            SELECT :photo_apartment_id, :file_path, :is_cover
            FROM apartments
            WHERE id = :owner_apartment_id
            AND owner_id = :owner_id
        ");
        $stmt->execute([
            'photo_apartment_id' => $apartmentId,
            'file_path' => $filePath,
            'is_cover' => $isCover ? 1 : 0,
            'owner_apartment_id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Supprimer une photo de l'appartement du propriétaire, sans toucher aux réservations.
     * L'appelant gère la transaction.
     */
    public function deletePhotoForOwner(
        int $photoId,
        int $apartmentId,
        int $ownerId
    ): string|false {
        $stmt = $this->db->prepare("
            SELECT p.file_path, p.is_cover
            FROM apartment_photos p
            INNER JOIN apartments a ON a.id = p.apartment_id
            WHERE p.id = :photo_id
            AND p.apartment_id = :apartment_id
            AND a.owner_id = :owner_id
            LIMIT 1
        ");
        $stmt->execute([
            'photo_id' => $photoId,
            'apartment_id' => $apartmentId,
            'owner_id' => $ownerId
        ]);
        $photo = $stmt->fetch();

        if (!$photo) {
            return false;
        }

        $delete = $this->db->prepare("
            DELETE p
            FROM apartment_photos p
            INNER JOIN apartments a ON a.id = p.apartment_id
            WHERE p.id = :photo_id
            AND p.apartment_id = :apartment_id
            AND a.owner_id = :owner_id
        ");
        $delete->execute([
            'photo_id' => $photoId,
            'apartment_id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        if ($delete->rowCount() !== 1) {
            return false;
        }

        if ((int) $photo['is_cover'] === 1) {
            $nextCover = $this->db->prepare("
                SELECT id
                FROM apartment_photos
                WHERE apartment_id = :apartment_id
                ORDER BY id ASC
                LIMIT 1
            ");
            $nextCover->execute(['apartment_id' => $apartmentId]);
            $nextPhotoId = $nextCover->fetchColumn();

            if ($nextPhotoId !== false) {
                $promote = $this->db->prepare("
                    UPDATE apartment_photos
                    SET is_cover = 1
                    WHERE id = :photo_id
                    AND apartment_id = :apartment_id
                ");
                $promote->execute([
                    'photo_id' => $nextPhotoId,
                    'apartment_id' => $apartmentId
                ]);
            }
        }

        return (string) $photo['file_path'];
    }

    /**
     * Modifier les informations d'un appartement.
     * Une annonce approuvée repasse en attente de validation.
     */
    public function update(
        int $apartmentId,
        int $ownerId,
        array $data
    ): bool {
        $sql = "
            UPDATE apartments
            SET title = :title,
                description = :description,
                address = :address,
                city = :city,
                price_per_night = :price_per_night,
                rooms = :rooms,
                max_capacity = :max_capacity,
                status = CASE
                    WHEN status = 'approved' THEN 'pending'
                    ELSE status
                END
            WHERE id = :id
            AND owner_id = :owner_id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'address' => $data['address'],
            'city' => $data['city'],
            'price_per_night' => $data['price_per_night'],
            'rooms' => $data['rooms'],
            'max_capacity' => $data['max_capacity'],
            'id' => $apartmentId,
            'owner_id' => $ownerId
        ]);
    }

    /**
     * Désactiver un appartement sans le supprimer.
     */
    public function deactivate(
        int $apartmentId,
        int $ownerId
    ): bool {
        $sql = "
            UPDATE apartments
            SET is_active = 0
            WHERE id = :id
            AND owner_id = :owner_id
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Réactiver un appartement sans modifier son statut administratif.
     */
    public function reactivate(
        int $apartmentId,
        int $ownerId
    ): bool {
        $sql = "
            UPDATE apartments
            SET is_active = 1
            WHERE id = :id
            AND owner_id = :owner_id
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $apartmentId,
            'owner_id' => $ownerId
        ]);

        return $stmt->rowCount() > 0;
    }
}
