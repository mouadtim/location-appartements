<?php
/**
 * ApartmentSearchModel - recherche d'appartements (lecture seule)
 * Membre 2 : interface publique + recherche
 */
class ApartmentSearchModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Recherche les appartements 'approved'.
     * Une valeur vide = filtre ignore.
     * Si les deux dates sont donnees, exclut les appartements ayant une
     * reservation 'pending' ou 'confirmed' qui chevauche la periode demandee.
     * Chaque ligne contient aussi cover_photo (file_path ou null).
     */
    public function search(
        ?string $city = null,
        ?float $maxPrice = null,
        ?string $arrival = null,
        ?string $departure = null,
        string $sort = 'price_asc'
    ): array {
        $sql = "SELECT a.id, a.owner_id, a.title, a.description, a.address, a.city,
                       a.price_per_night, a.rooms, a.max_capacity, a.status,
                       (SELECT p.file_path
                          FROM apartment_photos p
                         WHERE p.apartment_id = a.id
                         ORDER BY p.is_cover DESC, p.id ASC
                         LIMIT 1) AS cover_photo
                  FROM apartments a";

        $where  = ["a.status = 'approved'", "a.is_active = 1"];
        $params = [];

        if ($city !== null && $city !== '') {
            $where[] = "a.city LIKE  :city";
            $params[':city'] =  '%' . $city . '%';
        }

        if ($maxPrice !== null) {
            $where[] = "a.price_per_night <= :max_price";
            $params[':max_price'] = $maxPrice;
        }

        if (!empty($arrival) && !empty($departure)) {
            $where[] = "NOT EXISTS (
                SELECT 1 FROM reservations r
                 WHERE r.apartment_id = a.id
                   AND r.status IN ('pending', 'confirmed')
                   AND r.start_date < :departure
                   AND r.end_date > :arrival
            )";
            $params[':arrival']   = $arrival;
            $params[':departure'] = $departure;
        }

        $sortOrders = [
            'price_asc' => 'a.price_per_night ASC, a.id ASC',
            'price_desc' => 'a.price_per_night DESC, a.id DESC',
            'newest' => 'a.created_at DESC, a.id DESC',
        ];
        $orderBy = $sortOrders[$sort] ?? $sortOrders['price_asc'];

        $sql .= " WHERE " . implode(" AND ", $where);
        $sql .= " ORDER BY " . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Un appartement 'approved' par son id, ou null.
     */
    public function findApprovedById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, owner_id, title, description, address, city,
                    price_per_night, rooms, max_capacity, status
               FROM apartments
              WHERE id = :id AND status = 'approved' AND is_active = 1
              LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Photos d'un appartement (couverture en premier).
     */
    public function getPhotos(int $apartmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT file_path, is_cover
               FROM apartment_photos
              WHERE apartment_id = :apartment_id
              ORDER BY is_cover DESC, id ASC"
        );
        $stmt->execute([':apartment_id' => $apartmentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Villes ayant au moins une annonce 'approved'.
     */
    public function getCities(): array
    {
        $stmt = $this->db->prepare(
                       "SELECT DISTINCT city FROM apartments WHERE status = 'approved' AND is_active = 1 ORDER BY city"
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
        /**
     * Periodes indisponibles (pending ou confirmed) : dates seulement.
     */
    public function getBookedPeriods(int $apartmentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT start_date, end_date
               FROM reservations
              WHERE apartment_id = :id
                AND status IN ('pending', 'confirmed')
              ORDER BY start_date ASC"
        );
        $stmt->execute([':id' => $apartmentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}