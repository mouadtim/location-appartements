<?php

require_once __DIR__ . '/../models/ReservationPayment.php';
require_once __DIR__ . '/../services/StripePaymentService.php';
require_once __DIR__ . '/../services/EmailService.php';

class StripeWebhookController
{
    private PDO $db;
    private ReservationPayment $paymentModel;
    private StripePaymentService $stripe;
    private EmailService $emailService;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->paymentModel = new ReservationPayment($db);
        $this->stripe = new StripePaymentService();
        $this->emailService = new EmailService();
    }

    public function handle(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }

        if (!$this->stripe->isConfigured(true)) {
            error_log('Stripe webhook rejected: Stripe keys or webhook secret are not configured.');
            http_response_code(500);
            return;
        }

        $config = $this->stripe->getConfig();
        $payload = (string) file_get_contents('php://input');
        $signature = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        if ($signature === '') {
            http_response_code(400);
            return;
        }

        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload,
                $signature,
                $config['webhook_secret']
            );
        } catch (\UnexpectedValueException $exception) {
            http_response_code(400);
            return;
        } catch (\Stripe\Exception\SignatureVerificationException $exception) {
            http_response_code(400);
            return;
        }

        if ($event->type !== 'payment_intent.succeeded') {
            http_response_code(200);
            return;
        }

        $intent = $event->data->object;
        $payment = $this->paymentModel->getForWebhook((string) $intent->id);
        if (!$payment) {
            error_log('Stripe webhook received an unknown PaymentIntent.');
            http_response_code(500);
            return;
        }

        $metadataReservationId = (int) ($intent->metadata->reservation_id ?? 0);
        if ($metadataReservationId !== (int) $payment['reservation_id']
            || (int) $intent->amount !== (int) $payment['amount_minor']
            || strtolower((string) $intent->currency) !== strtolower($payment['currency'])
        ) {
            error_log('Stripe webhook PaymentIntent details do not match the stored payment.');
            http_response_code(400);
            return;
        }

        if ($payment['status'] === 'refunded') {
            http_response_code(200);
            return;
        }

        if ($payment['status'] !== 'succeeded') {
            if ($payment['reservation_status'] === 'cancelled') {
                $this->refundCancelledReservation($payment);
                return;
            }

            $this->db->beginTransaction();
            $reservationStatus = $this->paymentModel->lockReservationStatus(
                (int) $payment['reservation_id']
            );
            if ($reservationStatus === 'confirmed') {
                $this->paymentModel->markSucceeded((int) $payment['id']);
                $this->db->commit();
            } elseif ($reservationStatus === 'cancelled') {
                $this->db->commit();
                $payment['reservation_status'] = 'cancelled';
                $this->refundCancelledReservation($payment);
                return;
            } else {
                $this->db->rollBack();
                error_log('Stripe payment succeeded for a reservation that is not payable.');
                http_response_code(409);
                return;
            }
        }

        $payment = $this->paymentModel->getForWebhook((string) $intent->id);
        if (!$payment) {
            http_response_code(500);
            return;
        }

        if ($payment['reservation_status'] === 'cancelled') {
            $this->refundCancelledReservation($payment);
            return;
        }
        if ($payment['status'] !== 'succeeded') {
            error_log('Stripe payment succeeded for a reservation that is not payable.');
            http_response_code(409);
            return;
        }

        $details = [
            'client_email' => $payment['client_email'],
            'client_name' => $payment['client_name'],
            'owner_email' => $payment['owner_email'],
            'owner_name' => $payment['owner_name'],
            'apartment_title' => $payment['apartment_title'],
            'city' => $payment['city'],
            'dates' => date('d/m/Y', strtotime($payment['start_date']))
                . ' au ' . date('d/m/Y', strtotime($payment['end_date'])),
            'amount_mad' => number_format((float) $payment['total_price'], 2, ',', ' '),
            'amount_charged' => $this->stripe->formatMinorUnits((int) $payment['amount_minor']),
        ];

        if (empty($payment['client_email_sent_at'])) {
            if (!$this->paymentModel->claimEmailDelivery((int) $payment['id'], 'client')) {
                http_response_code(500);
                return;
            }
            if (!$this->emailService->sendPaymentReceipt($details, 'client')) {
                $this->paymentModel->releaseEmailClaim((int) $payment['id'], 'client');
                http_response_code(500);
                return;
            }
            $this->paymentModel->markEmailSent((int) $payment['id'], 'client');
        }

        if (empty($payment['owner_email_sent_at'])) {
            if (!$this->paymentModel->claimEmailDelivery((int) $payment['id'], 'owner')) {
                http_response_code(500);
                return;
            }
            if (!$this->emailService->sendPaymentReceipt($details, 'owner')) {
                $this->paymentModel->releaseEmailClaim((int) $payment['id'], 'owner');
                http_response_code(500);
                return;
            }
            $this->paymentModel->markEmailSent((int) $payment['id'], 'owner');
        }

        http_response_code(200);
    }

    private function refundCancelledReservation(array $payment): void
    {
        try {
            $this->stripe->createClient()->refunds->create(
                ['payment_intent' => $payment['stripe_payment_intent_id']],
                ['idempotency_key' => 'reservation-' . $payment['reservation_id'] . '-refund']
            );
            $this->paymentModel->markRefunded((int) $payment['id']);
            http_response_code(200);
        } catch (\Stripe\Exception\ApiErrorException $exception) {
            error_log('Stripe refund for cancelled reservation failed: ' . $exception->getMessage());
            http_response_code(500);
        }
    }
}
