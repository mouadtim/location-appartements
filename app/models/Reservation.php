<?php

class Reservation
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function lockApartment(int $apartmentId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, owner_id, price_per_night, max_capacity, status, is_active
            FROM apartments
            WHERE id = :id
            FOR UPDATE
        ");
        $stmt->execute(['id' => $apartmentId]);
        $apartment = $stmt->fetch();

        return $apartment ?: null;
    }

    public function hasUnavailableOverlap(
        int $apartmentId,
        string $startDate,
        string $endDate,
        ?int $exceptReservationId = null
    ): bool {
        $sql = "
            SELECT id
            FROM reservations
            WHERE apartment_id = :apartment_id
              AND status IN ('pending', 'confirmed')
              AND start_date < :end_date
              AND end_date > :start_date
        ";
        $parameters = [
            'apartment_id' => $apartmentId,
            'end_date' => $endDate,
            'start_date' => $startDate
        ];

        if ($exceptReservationId !== null) {
            $sql .= ' AND id <> :except_reservation_id';
            $parameters['except_reservation_id'] = $exceptReservationId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters);

        return $stmt->fetchColumn() !== false;
    }

    public function create(
        int $apartmentId,
        int $clientId,
        string $startDate,
        string $endDate,
        int $guestsCount,
        string $totalPrice
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO reservations (
                apartment_id, client_id, start_date, end_date,
                guests_count, total_price, status
            ) VALUES (
                :apartment_id, :client_id, :start_date, :end_date,
                :guests_count, :total_price, 'pending'
            )
        ");
        $stmt->execute([
            'apartment_id' => $apartmentId,
            'client_id' => $clientId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'guests_count' => $guestsCount,
            'total_price' => $totalPrice
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getApartmentId(int $reservationId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT apartment_id FROM reservations WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $reservationId]);
        $apartmentId = $stmt->fetchColumn();

        return $apartmentId === false ? null : (int) $apartmentId;
    }

    public function lockForClient(int $reservationId, int $clientId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM reservations
            WHERE id = :id AND client_id = :client_id
            FOR UPDATE
        ");
        $stmt->execute([
            'id' => $reservationId,
            'client_id' => $clientId
        ]);
        $reservation = $stmt->fetch();

        return $reservation ?: null;
    }

    public function lockById(int $reservationId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM reservations WHERE id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $reservationId]);
        $reservation = $stmt->fetch();

        return $reservation ?: null;
    }

    public function getForClient(int $reservationId, int $clientId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, a.title AS apartment_title, a.city, a.owner_id,
                   a.max_capacity,
                   u.full_name AS owner_name
            FROM reservations r
            INNER JOIN apartments a ON a.id = r.apartment_id
            INNER JOIN users u ON u.id = a.owner_id
            WHERE r.id = :id AND r.client_id = :client_id
            LIMIT 1
        ");
        $stmt->execute([
            'id' => $reservationId,
            'client_id' => $clientId
        ]);
        $reservation = $stmt->fetch();

        return $reservation ?: null;
    }

    public function getForOwner(int $reservationId, int $ownerId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, a.title AS apartment_title, a.city,
                   c.full_name AS client_name, c.email AS client_email,
                   (SELECT conv.id FROM conversations conv
                    WHERE conv.apartment_id = r.apartment_id
                      AND conv.owner_id = a.owner_id
                      AND conv.client_id = r.client_id
                    LIMIT 1) AS conversation_id
            FROM reservations r
            INNER JOIN apartments a ON a.id = r.apartment_id
            INNER JOIN users c ON c.id = r.client_id
            WHERE r.id = :id AND a.owner_id = :owner_id
            LIMIT 1
        ");
        $stmt->execute([
            'id' => $reservationId,
            'owner_id' => $ownerId
        ]);
        $reservation = $stmt->fetch();

        return $reservation ?: null;
    }

    public function getForClientUpdate(int $reservationId, int $clientId): ?array
    {
        return $this->getForClient($reservationId, $clientId);
    }

    public function updatePending(
        int $reservationId,
        int $clientId,
        string $startDate,
        string $endDate,
        int $guestsCount,
        string $totalPrice
    ): bool {
        $stmt = $this->db->prepare("
            UPDATE reservations
            SET start_date = :start_date,
                end_date = :end_date,
                guests_count = :guests_count,
                total_price = :total_price
            WHERE id = :id AND client_id = :client_id AND status = 'pending'
        ");

        return $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'guests_count' => $guestsCount,
            'total_price' => $totalPrice,
            'id' => $reservationId,
            'client_id' => $clientId
        ]);
    }

    public function setStatus(int $reservationId, string $status): bool
    {
        if (!in_array($status, ['confirmed', 'rejected', 'cancelled'], true)) {
            throw new InvalidArgumentException('Invalid reservation status.');
        }

        $stmt = $this->db->prepare("
            UPDATE reservations
            SET status = :status
            WHERE id = :id AND status = 'pending'
        ");
        $stmt->execute([
            'status' => $status,
            'id' => $reservationId
        ]);

        return $stmt->rowCount() === 1;
    }

    public function cancelForClient(int $reservationId, int $clientId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE reservations
            SET status = 'cancelled'
            WHERE id = :id
              AND client_id = :client_id
              AND (
                  status = 'pending'
                  OR (status = 'confirmed' AND start_date > CURRENT_DATE())
              )
              AND NOT EXISTS (
                  SELECT 1 FROM reservation_payments p
                  WHERE p.reservation_id = :payment_reservation_id
                    AND p.status = 'succeeded'
              )
        ");
        $stmt->execute([
            'id' => $reservationId,
            'client_id' => $clientId,
            'payment_reservation_id' => $reservationId
        ]);

        return $stmt->rowCount() === 1;
    }

    public function getClientReservations(int $clientId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, a.title AS apartment_title, a.city,
                   a.owner_id, u.full_name AS owner_name,
                   p.status AS payment_status, p.amount_minor, p.currency
            FROM reservations r
            INNER JOIN apartments a ON a.id = r.apartment_id
            INNER JOIN users u ON u.id = a.owner_id
            LEFT JOIN reservation_payments p ON p.reservation_id = r.id
            WHERE r.client_id = :client_id
            ORDER BY r.created_at DESC, r.id DESC
        ");
        $stmt->execute(['client_id' => $clientId]);

        return $stmt->fetchAll();
    }

    public function getOwnerReservations(int $ownerId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, a.title AS apartment_title, a.city,
                   c.full_name AS client_name, c.email AS client_email,
                   (SELECT conv.id FROM conversations conv
                    WHERE conv.apartment_id = r.apartment_id
                      AND conv.owner_id = a.owner_id
                      AND conv.client_id = r.client_id
                    LIMIT 1) AS conversation_id
            FROM reservations r
            INNER JOIN apartments a ON a.id = r.apartment_id
            INNER JOIN users c ON c.id = r.client_id
            WHERE a.owner_id = :owner_id
            ORDER BY
                CASE r.status WHEN 'pending' THEN 0 ELSE 1 END,
                r.created_at DESC, r.id DESC
        ");
        $stmt->execute(['owner_id' => $ownerId]);

        return $stmt->fetchAll();
    }
}
