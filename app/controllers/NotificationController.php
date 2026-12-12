<?php

require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../helpers/security.php';

class NotificationController
{
    private Notification $notificationModel;

    public function __construct(PDO $db)
    {
        $this->notificationModel = new Notification($db);
    }

    public function index(): void
    {
        requireLogin();
        $userId = (int) $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? null;
            if (!is_string($token) || !verifyCsrfToken($token)) {
                setFlash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
                $this->redirectToList();
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'mark_all') {
                $this->notificationModel->markAllRead($userId);
                setFlash('success', 'Toutes les notifications ont été marquées comme lues.');
                $this->redirectToList();
            }
            if (!in_array($action, ['mark_one', 'open'], true)) {
                setFlash('warning', 'Action de notification inconnue.');
                $this->redirectToList();
            }

            $notificationId = filter_var(
                $_POST['notification_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            if ($notificationId === false || $notificationId < 1) {
                setFlash('warning', 'Notification introuvable.');
                $this->redirectToList();
            }

            $notification = $this->notificationModel->getOneForUser(
                (int) $notificationId,
                $userId
            );
            if (!$notification) {
                setFlash('warning', 'Notification introuvable.');
                $this->redirectToList();
            }

            $this->notificationModel->markRead((int) $notificationId, $userId);
            if ($action === 'open' && is_string($notification['link'])) {
                $relativeLink = ltrim($notification['link'], '/');
                if (str_starts_with($relativeLink, 'index.php?page=')) {
                    header('Location: ' . BASE_URL . '/' . $relativeLink);
                    exit;
                }
            }

            setFlash('success', 'Notification marquée comme lue.');
            $this->redirectToList();
        }

        $notificationLoadError = null;
        try {
            $notifications = $this->notificationModel->getForUser($userId);
        } catch (PDOException $exception) {
            $reference = strtoupper(bin2hex(random_bytes(4)));
            error_log(
                '[notifications-list:' . $reference . '] '
                . $exception->getMessage()
            );
            http_response_code(503);
            $notifications = [];
            $notificationLoadError = 'La base de données doit être mise à jour. '
                . 'Exécutez database/migrations/2026_12_09_member4_communication.sql. '
                . 'Référence : ' . $reference;
        }
        $pageTitle = 'Notifications - ImmoLoc';
        require_once __DIR__ . '/../views/notifications/index.php';
    }

    public function summary(): void
    {
        requireLogin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'unread_notifications' => $this->notificationModel->countUnread(
                (int) $_SESSION['user_id']
            )
        ]);
        exit;
    }

    public function trackEmailOpen(): void
    {
        $token = $_GET['token'] ?? '';
        if (is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1) {
            try {
                $this->notificationModel->markReadByTokenHash(hash('sha256', $token));
            } catch (PDOException $exception) {
                error_log('Email notification tracking failed: ' . $exception->getMessage());
            }
        }

        header('Content-Type: image/gif');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=');
        exit;
    }

    private function redirectToList(): never
    {
        header('Location: ' . BASE_URL . '/index.php?page=notifications');
        exit;
    }
}
