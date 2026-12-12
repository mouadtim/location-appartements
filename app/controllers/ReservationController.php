<?php

require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/NotificationService.php';
require_once __DIR__ . '/../helpers/security.php';

class ReservationController
{
    private PDO $db;
    private Reservation $reservationModel;
    private User $userModel;
    private NotificationService $notificationService;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->reservationModel = new Reservation($db);
        $this->userModel = new User($db);
        $this->notificationService = new NotificationService($db);
    }

    private function requireActiveRole(string $role): int
    {
        requireRole($role);
        $userId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($userId);

        if (!$user || (int) $user['is_active'] !== 1) {
            setFlash('danger', 'Votre compte est introuvable ou désactivé.');
            header('Location: ' . BASE_URL . '/index.php?page=logout');
            exit;
        }

        return $userId;
    }

    private function postWithValidCsrf(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }

        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !verifyCsrfToken($token)) {
            setFlash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return false;
        }

        return true;
    }

    private function validDateRange(string $startDate, string $endDate): ?int
    {
        $start = DateTime::createFromFormat('!Y-m-d', $startDate);
        $end = DateTime::createFromFormat('!Y-m-d', $endDate);

        if (!$start || $start->format('Y-m-d') !== $startDate
            || !$end || $end->format('Y-m-d') !== $endDate
            || $start < new DateTime('today')
            || $end <= $start
        ) {
            return null;
        }

        return (int) $start->diff($end)->days;
    }

    private function calculateTotal(array $apartment, int $nights): string
    {
        $priceCents = (int) round((float) $apartment['price_per_night'] * 100);
        $totalCents = $priceCents * $nights;

        if ($nights < 1 || $totalCents < 1 || $totalCents > 9999999999) {
            throw new DomainException('Le montant total de cette réservation est invalide.');
        }

        return number_format($totalCents / 100, 2, '.', '');
    }

    private function parseReservationId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : 0;
    }

    private function returnTo(string $page, array $parameters = []): never
    {
        $parameters['page'] = $page;
        header(
            'Location: ' . BASE_URL . '/index.php?' .
            http_build_query($parameters)
        );
        exit;
    }

    private function deliverNotification(array $notification, string $subject): bool
    {
        return $this->notificationService->deliverEmail($notification, $subject);
    }

    private function completeNotification(
        array $notification,
        string $subject,
        string $successMessage
    ): void {
        if ($this->deliverNotification($notification, $subject)) {
            setFlash('success', $successMessage);
            return;
        }

        setFlash(
            'warning',
            $successMessage . ' La notification est disponible dans ImmoLoc, '
            . 'mais son email n’a pas pu être envoyé. Vérifiez la configuration SMTP.'
        );
    }

    public function myReservations(): void
    {
        $clientId = $this->requireActiveRole('client');
        $reservations = $this->reservationModel->getClientReservations($clientId);
        $pageTitle = 'Mes réservations - ImmoLoc';

        require_once __DIR__ . '/../views/client/reservations.php';
    }

    public function ownerReservations(): void
    {
        $ownerId = $this->requireActiveRole('owner');
        $reservations = $this->reservationModel->getOwnerReservations($ownerId);
        $pageTitle = 'Demandes de réservation - ImmoLoc';

        require_once __DIR__ . '/../views/owner/reservations.php';
    }

    public function create(): void
    {
        $clientId = $this->requireActiveRole('client');
        if (!$this->postWithValidCsrf()) {
            $this->returnTo('search');
        }

        $apartmentId = $this->parseReservationId($_POST['apartment_id'] ?? null);
        $startDate = isset($_POST['start_date']) && is_string($_POST['start_date'])
            ? trim($_POST['start_date'])
            : '';
        $endDate = isset($_POST['end_date']) && is_string($_POST['end_date'])
            ? trim($_POST['end_date'])
            : '';
        $guests = filter_var($_POST['guests_count'] ?? null, FILTER_VALIDATE_INT);
        $nights = $this->validDateRange($startDate, $endDate);

        if ($apartmentId < 1 || $nights === null
            || $guests === false || $guests < 1
        ) {
            setFlash('danger', 'Vérifiez les dates et le nombre de voyageurs.');
            $this->returnTo('apartment-detail', ['id' => $apartmentId]);
        }

        $notification = null;
        try {
            $this->db->beginTransaction();
            $apartment = $this->reservationModel->lockApartment($apartmentId);

            if (!$apartment || $apartment['status'] !== 'approved'
                || (int) $apartment['is_active'] !== 1
            ) {
                throw new DomainException('Cet appartement n’est plus disponible.');
            }
            if ((int) $apartment['owner_id'] === $clientId) {
                throw new DomainException('Vous ne pouvez pas réserver votre propre appartement.');
            }
            if ($guests > (int) $apartment['max_capacity']) {
                throw new DomainException('Le nombre de voyageurs dépasse la capacité du logement.');
            }
            if ($this->reservationModel->hasUnavailableOverlap(
                $apartmentId,
                $startDate,
                $endDate
            )) {
                throw new DomainException(
                    'Une demande ou une réservation existe déjà pour ces dates.'
                );
            }

            $totalPrice = $this->calculateTotal($apartment, $nights);
            $reservationId = $this->reservationModel->create(
                $apartmentId,
                $clientId,
                $startDate,
                $endDate,
                $guests,
                $totalPrice
            );
            $notification = $this->notificationService->create(
                (int) $apartment['owner_id'],
                'Nouvelle demande de réservation du ' . date('d/m/Y', strtotime($startDate))
                    . ' au ' . date('d/m/Y', strtotime($endDate)) . '.',
                'index.php?page=owner-reservations'
            );
            $this->db->commit();
        } catch (DomainException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            setFlash('warning', $exception->getMessage());
            $this->returnTo('apartment-detail', ['id' => $apartmentId]);
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $reference = strtoupper(bin2hex(random_bytes(4)));
            $errorInfo = $exception->errorInfo;
            $driverCode = is_array($errorInfo) ? (int) ($errorInfo[1] ?? 0) : 0;
            error_log(sprintf(
                '[reservation-create:%s] SQLSTATE=%s driver_code=%d: %s',
                $reference,
                $exception->getCode(),
                $driverCode,
                $exception->getMessage()
            ));

            if ($exception->getCode() === '42S22' || $driverCode === 1054) {
                setFlash(
                    'danger',
                    'La base de données n’est pas à jour. Exécutez la migration '
                    . 'database/migrations/2026_12_09_member4_communication.sql. '
                    . 'Référence : ' . $reference
                );
            } else {
                setFlash(
                    'danger',
                    'La demande n’a pas pu être enregistrée. Référence : '
                    . $reference . '. Consultez les journaux PHP/Apache pour le détail.'
                );
            }
            $this->returnTo('apartment-detail', ['id' => $apartmentId]);
        } catch (RuntimeException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $reference = strtoupper(bin2hex(random_bytes(4)));
            error_log(
                '[reservation-create:' . $reference . '] Notification creation failed: '
                . $exception->getMessage()
            );
            setFlash(
                'danger',
                'La demande n’a pas pu être enregistrée. Référence : '
                . $reference . '. Consultez les journaux PHP/Apache pour le détail.'
            );
            $this->returnTo('apartment-detail', ['id' => $apartmentId]);
        }

        $this->completeNotification(
            $notification,
            'Nouvelle demande de réservation',
            'Votre demande de réservation a été envoyée au propriétaire.'
        );
        $this->returnTo('my-reservations');
    }

    public function edit(): void
    {
        $clientId = $this->requireActiveRole('client');
        $reservationId = $this->parseReservationId($_GET['id'] ?? null);
        $reservation = $reservationId > 0
            ? $this->reservationModel->getForClientUpdate($reservationId, $clientId)
            : null;

        if (!$reservation || $reservation['status'] !== 'pending') {
            setFlash('warning', 'Seules les demandes en attente peuvent être modifiées.');
            $this->returnTo('my-reservations');
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            }

            $startDate = isset($_POST['start_date']) && is_string($_POST['start_date'])
                ? trim($_POST['start_date'])
                : '';
            $endDate = isset($_POST['end_date']) && is_string($_POST['end_date'])
                ? trim($_POST['end_date'])
                : '';
            $guests = filter_var($_POST['guests_count'] ?? null, FILTER_VALIDATE_INT);
            $nights = $this->validDateRange($startDate, $endDate);

            if ($nights === null) {
                $errors[] = 'Les dates doivent être valides et le départ doit suivre l’arrivée.';
            }
            if ($guests === false || $guests < 1) {
                $errors[] = 'Le nombre de voyageurs doit être supérieur à zéro.';
            }

            if (empty($errors)) {
                $notification = null;
                try {
                    $this->db->beginTransaction();
                    $apartment = $this->reservationModel->lockApartment(
                        (int) $reservation['apartment_id']
                    );
                    $lockedReservation = $this->reservationModel->lockForClient(
                        $reservationId,
                        $clientId
                    );

                    if (!$apartment || !$lockedReservation
                        || $lockedReservation['status'] !== 'pending'
                        || $apartment['status'] !== 'approved'
                        || (int) $apartment['is_active'] !== 1
                    ) {
                        throw new DomainException('Cette demande ne peut plus être modifiée.');
                    }
                    if ($guests > (int) $apartment['max_capacity']) {
                        throw new DomainException('Le nombre de voyageurs dépasse la capacité du logement.');
                    }
                    if ($this->reservationModel->hasUnavailableOverlap(
                        (int) $apartment['id'],
                        $startDate,
                        $endDate,
                        $reservationId
                    )) {
                        throw new DomainException('L’appartement est déjà réservé pour ces dates.');
                    }

                    $totalPrice = $this->calculateTotal($apartment, $nights);
                    $this->reservationModel->updatePending(
                        $reservationId,
                        $clientId,
                        $startDate,
                        $endDate,
                        $guests,
                        $totalPrice
                    );
                    $notification = $this->notificationService->create(
                        (int) $apartment['owner_id'],
                        'Un client a modifié une demande de réservation.',
                        'index.php?page=owner-reservations'
                    );
                    $this->db->commit();
                } catch (DomainException $exception) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    $errors[] = $exception->getMessage();
                } catch (PDOException $exception) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    error_log('Reservation update failed: ' . $exception->getMessage());
                    $errors[] = 'La demande n’a pas pu être modifiée. Veuillez réessayer.';
                } catch (RuntimeException $exception) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    error_log('Reservation update notification failed: ' . $exception->getMessage());
                    $errors[] = 'La demande n’a pas pu être modifiée. Veuillez réessayer.';
                }

                if (empty($errors)) {
                    $this->completeNotification(
                        $notification,
                        'Demande de réservation modifiée',
                        'Votre demande a été modifiée.'
                    );
                    $this->returnTo('my-reservations');
                }
            }

            $reservation['start_date'] = $startDate;
            $reservation['end_date'] = $endDate;
            $reservation['guests_count'] = $guests === false ? '' : (int) $guests;
        }

        $pageTitle = 'Modifier la réservation - ImmoLoc';
        require_once __DIR__ . '/../views/client/reservation_edit.php';
    }

    public function cancel(): void
    {
        $clientId = $this->requireActiveRole('client');
        if (!$this->postWithValidCsrf()) {
            $this->returnTo('my-reservations');
        }

        $reservationId = $this->parseReservationId($_POST['reservation_id'] ?? null);
        $apartmentId = $reservationId > 0
            ? $this->reservationModel->getApartmentId($reservationId)
            : null;

        if ($apartmentId === null) {
            setFlash('warning', 'Réservation introuvable.');
            $this->returnTo('my-reservations');
        }

        $notification = null;
        try {
            $this->db->beginTransaction();
            $apartment = $this->reservationModel->lockApartment($apartmentId);
            $reservation = $this->reservationModel->lockForClient(
                $reservationId,
                $clientId
            );

            if (!$apartment || !$reservation
                || !$this->reservationModel->cancelForClient($reservationId, $clientId)
            ) {
                throw new DomainException(
                    'Cette réservation ne peut plus être annulée. Les réservations confirmées '
                    . 'ne sont annulables qu’avant la date d’arrivée.'
                );
            }

            $notification = $this->notificationService->create(
                (int) $apartment['owner_id'],
                'Un client a annulé une réservation.',
                'index.php?page=owner-reservations'
            );
            $this->db->commit();
        } catch (DomainException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            setFlash('warning', $exception->getMessage());
            $this->returnTo('my-reservations');
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Reservation cancellation failed: ' . $exception->getMessage());
            setFlash('danger', 'La réservation n’a pas pu être annulée.');
            $this->returnTo('my-reservations');
        } catch (RuntimeException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Reservation cancellation notification failed: ' . $exception->getMessage());
            setFlash('danger', 'La réservation n’a pas pu être annulée.');
            $this->returnTo('my-reservations');
        }

        $this->completeNotification(
            $notification,
            'Réservation annulée',
            'Votre réservation a été annulée.'
        );
        $this->returnTo('my-reservations');
    }

    public function respond(): void
    {
        $ownerId = $this->requireActiveRole('owner');
        if (!$this->postWithValidCsrf()) {
            $this->returnTo('owner-reservations');
        }

        $reservationId = $this->parseReservationId($_POST['reservation_id'] ?? null);
        $decision = $_POST['decision'] ?? '';
        if ($reservationId < 1 || !in_array($decision, ['confirm', 'reject'], true)) {
            setFlash('warning', 'La demande ou la décision est invalide.');
            $this->returnTo('owner-reservations');
        }

        $apartmentId = $this->reservationModel->getApartmentId($reservationId);
        if ($apartmentId === null) {
            setFlash('warning', 'Réservation introuvable.');
            $this->returnTo('owner-reservations');
        }

        $notification = null;
        $newStatus = $decision === 'confirm' ? 'confirmed' : 'rejected';
        try {
            $this->db->beginTransaction();
            $apartment = $this->reservationModel->lockApartment($apartmentId);
            $reservation = $this->reservationModel->lockById($reservationId);

            if (!$apartment || (int) $apartment['owner_id'] !== $ownerId
                || !$reservation || $reservation['status'] !== 'pending'
            ) {
                throw new DomainException('Cette demande n’est plus en attente ou ne vous appartient pas.');
            }
            if ($decision === 'confirm') {
                if ($apartment['status'] !== 'approved'
                    || (int) $apartment['is_active'] !== 1
                ) {
                    throw new DomainException('Seul un appartement publié et actif peut être confirmé.');
                }
                if ($this->reservationModel->hasUnavailableOverlap(
                    $apartmentId,
                    $reservation['start_date'],
                    $reservation['end_date'],
                    $reservationId
                )) {
                    throw new DomainException('Une autre demande ou réservation chevauche ces dates.');
                }
            }

            if (!$this->reservationModel->setStatus($reservationId, $newStatus)) {
                throw new DomainException('La demande a déjà été traitée.');
            }
            $notification = $this->notificationService->create(
                (int) $reservation['client_id'],
                $decision === 'confirm'
                    ? 'Votre réservation a été confirmée par le propriétaire.'
                    : 'Votre demande de réservation a été refusée.',
                'index.php?page=my-reservations'
            );
            $this->db->commit();
        } catch (DomainException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            setFlash('warning', $exception->getMessage());
            $this->returnTo('owner-reservations');
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Reservation decision failed: ' . $exception->getMessage());
            setFlash('danger', 'La demande n’a pas pu être traitée.');
            $this->returnTo('owner-reservations');
        } catch (RuntimeException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Reservation decision notification failed: ' . $exception->getMessage());
            setFlash('danger', 'La demande n’a pas pu être traitée.');
            $this->returnTo('owner-reservations');
        }

        $subject = $decision === 'confirm'
            ? 'Réservation confirmée'
            : 'Demande de réservation refusée';
        $this->completeNotification(
            $notification,
            $subject,
            $decision === 'confirm'
                ? 'La réservation a été confirmée.'
                : 'La demande a été refusée.'
        );
        $this->returnTo('owner-reservations');
    }
}
