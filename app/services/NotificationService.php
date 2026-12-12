<?php

require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/EmailService.php';

class NotificationService
{
    private Notification $notificationModel;
    private EmailService $emailService;

    public function __construct(PDO $db)
    {
        $this->notificationModel = new Notification($db);
        $this->emailService = new EmailService();
    }

    public function create(int $userId, string $content, ?string $link): array
    {
        return $this->notificationModel->create($userId, $content, $link);
    }

    public function deliverEmail(array $notification, string $subject): bool
    {
        $sent = $this->emailService->sendNotification(
            (string) $notification['email'],
            (string) $notification['full_name'],
            $subject,
            (string) $notification['content'],
            $notification['link'],
            (string) $notification['tracking_token']
        );

        if (!$sent) {
            return false;
        }

        try {
            $statusRecorded = $this->notificationModel->markEmailSent(
                (int) $notification['id']
            );
        } catch (PDOException $exception) {
            error_log(
                'Email was sent but its notification delivery status could not be recorded: '
                . $exception->getMessage()
            );
            return true;
        }

        if (!$statusRecorded) {
            error_log(sprintf(
                'Email was sent but its notification delivery status could not be recorded '
                . 'for notification %d.',
                (int) $notification['id']
            ));
        }

        return true;
    }
}
