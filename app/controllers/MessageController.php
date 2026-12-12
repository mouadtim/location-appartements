<?php

require_once __DIR__ . '/../models/Conversation.php';
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../models/ApartmentSearchModel.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/NotificationService.php';
require_once __DIR__ . '/../helpers/security.php';

class MessageController
{
    private PDO $db;
    private Conversation $conversationModel;
    private Message $messageModel;
    private ApartmentSearchModel $apartmentModel;
    private Notification $notificationModel;
    private User $userModel;
    private NotificationService $notificationService;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->conversationModel = new Conversation($db);
        $this->messageModel = new Message($db);
        $this->apartmentModel = new ApartmentSearchModel($db);
        $this->notificationModel = new Notification($db);
        $this->userModel = new User($db);
        $this->notificationService = new NotificationService($db);
    }

    private function requireParticipant(): int
    {
        requireRole(['owner', 'client']);
        $userId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($userId);

        if (!$user || (int) $user['is_active'] !== 1) {
            setFlash('danger', 'Votre compte est introuvable ou désactivé.');
            header('Location: ' . BASE_URL . '/index.php?page=logout');
            exit;
        }

        return $userId;
    }

    private function readJsonBody(): array
    {
        $rawBody = file_get_contents('php://input');
        if (!is_string($rawBody) || $rawBody === '') {
            return [];
        }

        $data = json_decode($rawBody, true);

        return is_array($data) ? $data : [];
    }

    private function respondJson(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function csrfIsValid(array $data): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);

        return is_string($token) && verifyCsrfToken($token);
    }

    private function countSummary(int $userId): array
    {
        $counts = $this->conversationModel->getUnreadCounts($userId);

        return [
            'conversation_counts' => $counts,
            'unread_messages' => array_sum($counts),
            'unread_notifications' => $this->notificationModel->countUnread($userId)
        ];
    }

    public function index(): void
    {
        $userId = $this->requireParticipant();
        $conversations = $this->conversationModel->getForUserList($userId);
        $selectedConversation = null;
        $apartment = null;
        $messages = [];

        $conversationId = filter_var(
            $_GET['conversation_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if ($conversationId !== false && $conversationId !== null) {
            $selectedConversation = $this->conversationModel->getForUser(
                (int) $conversationId,
                $userId
            );
            if (!$selectedConversation) {
                setFlash('warning', 'Conversation introuvable.');
                header('Location: ' . BASE_URL . '/index.php?page=messages');
                exit;
            }
            $messages = $this->messageModel->getForConversation(
                (int) $conversationId
            );
        } elseif (isset($_GET['apartment_id'])) {
            if (currentUserRole() !== 'client') {
                setFlash('warning', 'Seul un client peut démarrer une conversation.');
                header('Location: ' . BASE_URL . '/index.php?page=messages');
                exit;
            }

            $apartmentId = filter_var(
                $_GET['apartment_id'],
                FILTER_VALIDATE_INT
            );
            $apartment = $apartmentId !== false && $apartmentId > 0
                ? $this->apartmentModel->findApprovedById((int) $apartmentId)
                : null;

            if (!$apartment || (int) $apartment['owner_id'] === $userId) {
                setFlash('warning', 'Appartement introuvable.');
                header('Location: ' . BASE_URL . '/index.php?page=messages');
                exit;
            }

            $existing = $this->conversationModel->findForClientApartment(
                (int) $apartment['id'],
                $userId
            );
            if ($existing) {
                $selectedConversation = $existing;
                $messages = $this->messageModel->getForConversation(
                    (int) $existing['id']
                );
            }
        }

        $pageTitle = 'Messagerie - ImmoLoc';
        require_once __DIR__ . '/../views/messages/index.php';
    }

    public function api(): void
    {
        $userId = $this->requireParticipant();
        $data = $_SERVER['REQUEST_METHOD'] === 'POST'
            ? $this->readJsonBody()
            : [];
        $action = $_GET['action'] ?? $_POST['action'] ?? ($data['action'] ?? '');

        if ($action === 'summary' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->respondJson($this->countSummary($userId));
        }

        if ($action === 'conversations' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $summary = $this->countSummary($userId);
            $summary['conversations'] = $this->conversationModel->getForUserList($userId);
            $this->respondJson($summary);
        }

        if ($action === 'poll' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $conversationId = filter_var(
                $_GET['conversation_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            $lastMessageId = filter_var(
                $_GET['after_id'] ?? 0,
                FILTER_VALIDATE_INT
            );
            if ($conversationId === false || $conversationId < 1
                || $lastMessageId === false || $lastMessageId < 0
            ) {
                $this->respondJson(['error' => 'Paramètres de conversation invalides.'], 400);
            }

            if (!$this->conversationModel->getForUser((int) $conversationId, $userId)) {
                $this->respondJson(['error' => 'Conversation introuvable.'], 404);
            }

            $messages = $this->messageModel->getAfter(
                (int) $conversationId,
                (int) $lastMessageId
            );
            $summary = $this->countSummary($userId);
            $summary['messages'] = $messages;
            $summary['read_message_ids'] = $this->messageModel->getReadOwnMessageIds(
                (int) $conversationId,
                $userId
            );
            $summary['conversations'] = $this->conversationModel->getForUserList($userId);
            $this->respondJson($summary);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->respondJson(['error' => 'Méthode non autorisée.'], 405);
        }

        if (!$this->csrfIsValid($data)) {
            $this->respondJson(['error' => 'Jeton de sécurité invalide.'], 403);
        }

        if ($action === 'mark-read') {
            $conversationId = filter_var(
                $data['conversation_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            $ids = $data['message_ids'] ?? null;
            if ($conversationId === false || $conversationId < 1
                || !is_array($ids) || count($ids) > 100
            ) {
                $this->respondJson(['error' => 'La liste de messages est invalide.'], 400);
            }
            if (!$this->conversationModel->getForUser((int) $conversationId, $userId)) {
                $this->respondJson(['error' => 'Conversation introuvable.'], 404);
            }

            $messageIds = [];
            foreach ($ids as $id) {
                $validId = filter_var($id, FILTER_VALIDATE_INT);
                if ($validId === false || $validId < 1) {
                    $this->respondJson(['error' => 'Un identifiant de message est invalide.'], 400);
                }
                $messageIds[] = (int) $validId;
            }

            $this->messageModel->markRead(
                (int) $conversationId,
                $userId,
                array_values(array_unique($messageIds))
            );
            $this->respondJson($this->countSummary($userId));
        }

        if ($action === 'send') {
            $this->sendMessage($data, $userId);
        }

        $this->respondJson(['error' => 'Action inconnue.'], 400);
    }

    private function sendMessage(array $data, int $userId): never
    {
        $content = $data['content'] ?? null;
        if (!is_string($content)) {
            $this->respondJson(['error' => 'Le message est invalide.'], 400);
        }
        $content = trim($content);
        if ($content === '' || mb_strlen($content) > 4000) {
            $this->respondJson(
                ['error' => 'Un message doit contenir entre 1 et 4 000 caractères.'],
                400
            );
        }

        $conversationId = filter_var(
            $data['conversation_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $apartmentId = filter_var(
            $data['apartment_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $notification = null;
        $notifyByEmail = false;
        $messageId = 0;
        $conversation = null;

        try {
            $this->db->beginTransaction();

            if ($conversationId !== false && $conversationId > 0) {
                $conversation = $this->conversationModel->getForUser(
                    (int) $conversationId,
                    $userId
                );
            } elseif (currentUserRole() === 'client'
                && $apartmentId !== false && $apartmentId > 0
            ) {
                $apartment = $this->apartmentModel->findApprovedById(
                    (int) $apartmentId
                );
                if ($apartment && (int) $apartment['owner_id'] !== $userId) {
                    $conversationId = $this->conversationModel->findOrCreateForClient(
                        (int) $apartmentId,
                        (int) $apartment['owner_id'],
                        $userId
                    );
                    $conversation = $this->conversationModel->getForUser(
                        (int) $conversationId,
                        $userId
                    );
                }
            }

            if (!$conversation) {
                throw new DomainException('Conversation introuvable ou accès refusé.');
            }

            $messageId = $this->messageModel->create(
                (int) $conversation['id'],
                $userId,
                $content
            );
            $recipientId = (int) $conversation['owner_id'] === $userId
                ? (int) $conversation['client_id']
                : (int) $conversation['owner_id'];
            $notification = $this->notificationService->create(
                $recipientId,
                'Nouveau message concernant « ' . $conversation['apartment_title'] . ' ».',
                'index.php?page=messages&conversation_id=' . (int) $conversation['id']
            );

            if (currentUserRole() === 'client') {
                $notifyByEmail = $this->conversationModel->claimFirstContactEmail(
                    (int) $conversation['owner_id'],
                    $userId
                );
            } else {
                $notifyByEmail = true;
            }

            $this->db->commit();
        } catch (DomainException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->respondJson(['error' => $exception->getMessage()], 404);
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Message send failed: ' . $exception->getMessage());
            $this->respondJson(['error' => 'Le message n’a pas pu être envoyé.'], 500);
        } catch (RuntimeException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Message notification creation failed: ' . $exception->getMessage());
            $this->respondJson(['error' => 'Le message n’a pas pu être envoyé.'], 500);
        }

        $emailSent = null;
        if ($notifyByEmail) {
            $emailSent = $this->notificationService->deliverEmail(
                $notification,
                currentUserRole() === 'client'
                    ? 'Un nouveau client vous a écrit'
                    : 'Nouveau message de votre propriétaire'
            );
            if (currentUserRole() === 'client') {
                try {
                    $this->conversationModel->completeFirstContactEmail(
                        (int) $conversation['owner_id'],
                        $userId,
                        $emailSent
                    );
                } catch (PDOException $exception) {
                    error_log(
                        'Could not record first-contact email delivery: '
                        . $exception->getMessage()
                    );
                }
            }
        }

        $summary = $this->countSummary($userId);
        $summary['conversations'] = $this->conversationModel->getForUserList($userId);
        $summary['conversation_id'] = (int) $conversation['id'];
        $summary['message'] = [
            'id' => $messageId,
            'conversation_id' => (int) $conversation['id'],
            'sender_id' => $userId,
            'sender_name' => (string) $_SESSION['user_name'],
            'content' => $content,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $summary['message_email_sent'] = $emailSent;
        $this->respondJson($summary, 201);
    }
}
