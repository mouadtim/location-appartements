<?php

class ReservationPayment
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getOwnerPaidRevenue(int $ownerId): array
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(r.total_price), 0.00) AS amount_mad,
                   COUNT(*) AS paid_reservations
            FROM reservation_payments p
            INNER JOIN reservations r ON r.id = p.reservation_id
            INNER JOIN apartments a ON a.id = r.apartment_id
            WHERE a.owner_id = :owner_id
              AND p.status = 'succeeded'
        ");
        $stmt->execute(['owner_id' => $ownerId]);
        $revenue = $stmt->fetch();

        return [
            'amount_mad' => (string) ($revenue['amount_mad'] ?? '0.00'),
            'paid_reservations' => (int) ($revenue['paid_reservations'] ?? 0),
        ];
    }

    public function getReservationForClient(int $reservationId, int $clientId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT r.id, r.client_id, r.apartment_id, r.start_date, r.end_date,
                   r.total_price, r.status AS reservation_status,
                   a.title AS apartment_title, a.city,
                   client.full_name AS client_name, client.email AS client_email,
                   owner.full_name AS owner_name, owner.email AS owner_email,
                   p.id AS payment_id, p.stripe_payment_intent_id,
                   p.amount_minor, p.currency, p.status AS payment_status,
                   p.client_email_claimed_at, p.owner_email_claimed_at,
                   p.client_email_sent_at, p.owner_email_sent_at
            FROM reservations r
            INNER JOIN apartments a ON a.id = r.apartment_id
            INNER JOIN users client ON client.id = r.client_id
            INNER JOIN users owner ON owner.id = a.owner_id
            LEFT JOIN reservation_payments p ON p.reservation_id = r.id
            WHERE r.id = :reservation_id AND r.client_id = :client_id
            LIMIT 1
        ");
        $stmt->execute([
            'reservation_id' => $reservationId,
            'client_id' => $clientId,
        ]);
        $reservation = $stmt->fetch();

        return $reservation ?: null;
    }

    public function getByReservationId(int $reservationId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM reservation_payments WHERE reservation_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $reservationId]);
        $payment = $stmt->fetch();

        return $payment ?: null;
    }

    public function savePending(
        int $reservationId,
        string $paymentIntentId,
        int $amountMinor,
        string $currency
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO reservation_payments (
                reservation_id, stripe_payment_intent_id, amount_minor, currency, status
            ) VALUES (
                :reservation_id, :intent_id, :amount_minor, :currency, 'pending'
            )
        ");
        $stmt->execute([
            'reservation_id' => $reservationId,
            'intent_id' => $paymentIntentId,
            'amount_minor' => $amountMinor,
            'currency' => $currency,
        ]);
    }

    public function getForWebhook(string $paymentIntentId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, r.status AS reservation_status, r.total_price,
                   r.start_date, r.end_date, r.client_id,
                   a.title AS apartment_title, a.city,
                   client.full_name AS client_name, client.email AS client_email,
                   owner.full_name AS owner_name, owner.email AS owner_email
            FROM reservation_payments p
            INNER JOIN reservations r ON r.id = p.reservation_id
            INNER JOIN apartments a ON a.id = r.apartment_id
            INNER JOIN users client ON client.id = r.client_id
            INNER JOIN users owner ON owner.id = a.owner_id
            WHERE p.stripe_payment_intent_id = :intent_id
            LIMIT 1
        ");
        $stmt->execute(['intent_id' => $paymentIntentId]);
        $payment = $stmt->fetch();

        return $payment ?: null;
    }

    public function lockReservationStatus(int $reservationId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT status FROM reservations WHERE id = :id FOR UPDATE'
        );
        $stmt->execute(['id' => $reservationId]);
        $status = $stmt->fetchColumn();

        return $status === false ? null : (string) $status;
    }

    public function markSucceeded(int $paymentId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE reservation_payments
            SET status = 'succeeded'
            WHERE id = :id AND status = 'pending'
        ");
        $stmt->execute(['id' => $paymentId]);

        return $stmt->rowCount() === 1;
    }

    public function markRefunded(int $paymentId): void
    {
        $stmt = $this->db->prepare("
            UPDATE reservation_payments
            SET status = 'refunded'
            WHERE id = :id AND status IN ('pending', 'succeeded')
        ");
        $stmt->execute(['id' => $paymentId]);
    }

    public function markEmailSent(int $paymentId, string $recipient): void
    {
        $columns = [
            'client' => 'client_email_sent_at',
            'owner' => 'owner_email_sent_at',
        ];
        if (!isset($columns[$recipient])) {
            throw new InvalidArgumentException('Invalid payment email recipient.');
        }

        $column = $columns[$recipient];
        $claimedColumn = $recipient . '_email_claimed_at';
        $stmt = $this->db->prepare("
            UPDATE reservation_payments
            SET {$column} = CURRENT_TIMESTAMP, {$claimedColumn} = NULL
            WHERE id = :id AND {$column} IS NULL
        ");
        $stmt->execute(['id' => $paymentId]);
    }

    public function claimEmailDelivery(int $paymentId, string $recipient): bool
    {
        if (!in_array($recipient, ['client', 'owner'], true)) {
            throw new InvalidArgumentException('Invalid payment email recipient.');
        }

        $sentColumn = $recipient . '_email_sent_at';
        $claimedColumn = $recipient . '_email_claimed_at';
        $stmt = $this->db->prepare("
            UPDATE reservation_payments
            SET {$claimedColumn} = CURRENT_TIMESTAMP
            WHERE id = :id
              AND {$sentColumn} IS NULL
              AND (
                  {$claimedColumn} IS NULL
                  OR {$claimedColumn} < CURRENT_TIMESTAMP - INTERVAL 5 MINUTE
              )
        ");
        $stmt->execute(['id' => $paymentId]);

        return $stmt->rowCount() === 1;
    }

    public function releaseEmailClaim(int $paymentId, string $recipient): void
    {
        if (!in_array($recipient, ['client', 'owner'], true)) {
            throw new InvalidArgumentException('Invalid payment email recipient.');
        }

        $claimedColumn = $recipient . '_email_claimed_at';
        $stmt = $this->db->prepare("
            UPDATE reservation_payments
            SET {$claimedColumn} = NULL
            WHERE id = :id AND {$recipient}_email_sent_at IS NULL
        ");
        $stmt->execute(['id' => $paymentId]);
    }
}
