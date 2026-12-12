<?php

require_once __DIR__ . '/../models/ReservationPayment.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/StripePaymentService.php';
require_once __DIR__ . '/../services/EmailService.php';
require_once __DIR__ . '/../helpers/security.php';

class PaymentController
{
    private PDO $db;
    private ReservationPayment $paymentModel;
    private User $userModel;
    private StripePaymentService $stripe;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->paymentModel = new ReservationPayment($db);
        $this->userModel = new User($db);
        $this->stripe = new StripePaymentService();
    }

    private function parseReservationId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : 0;
    }

    private function jsonResponse(int $status, array $payload): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function activeApiClientId(): int
    {
        if (!isLoggedIn() || currentUserRole() !== 'client') {
            $this->jsonResponse(401, ['error' => 'Connectez-vous avec un compte client.']);
        }

        $clientId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($clientId);
        if (!$user || (int) $user['is_active'] !== 1 || $user['role'] !== 'client') {
            $this->jsonResponse(403, ['error' => 'Votre compte client est inactif.']);
        }

        return $clientId;
    }

    private function activePageClientId(): int
    {
        requireRole('client');
        $clientId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($clientId);
        if (!$user || (int) $user['is_active'] !== 1) {
            setFlash('danger', 'Votre compte est introuvable ou désactivé.');
            header('Location: ' . BASE_URL . '/index.php?page=logout');
            exit;
        }

        return $clientId;
    }

    private function paymentReturnUrl(int $reservationId): string
    {
        $appUrl = getenv('APP_URL');
        if (!is_string($appUrl) || trim($appUrl) === '') {
            $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            if (!preg_match('/\A(?:localhost|127\.0\.0\.1)(?::[0-9]{1,5})?\z/', $host)) {
                throw new InvalidArgumentException('Configurez APP_URL pour le domaine public du site.');
            }

            $scheme = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
                ? 'https'
                : 'http';
            $appUrl = $scheme . '://' . $host . BASE_URL;
        }

        $parts = parse_url($appUrl);
        if (!is_array($parts)) {
            throw new InvalidArgumentException('APP_URL doit être une URL publique HTTPS valide.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || (($parts['scheme'] ?? '') !== 'https' && !$isLocalHost)
        ) {
            throw new InvalidArgumentException('APP_URL doit être une URL publique HTTPS valide.');
        }

        return rtrim($appUrl, '/') . '/index.php?page=payment-result&reservation_id='
            . $reservationId;
    }

    public function checkout(): void
    {
        $clientId = $this->activePageClientId();
        $reservationId = $this->parseReservationId($_GET['id'] ?? null);
        $reservation = $reservationId > 0
            ? $this->paymentModel->getReservationForClient($reservationId, $clientId)
            : null;

        if (!$reservation || $reservation['reservation_status'] !== 'confirmed') {
            setFlash('warning', 'Seule une réservation confirmée peut être payée.');
            header('Location: ' . BASE_URL . '/index.php?page=my-reservations');
            exit;
        }
        if ($reservation['payment_status'] === 'succeeded') {
            setFlash('success', 'Cette réservation est déjà payée.');
            header('Location: ' . BASE_URL . '/index.php?page=my-reservations');
            exit;
        }

        $paymentError = null;
        $amountMinor = null;
        $chargedAmount = null;
        $returnUrl = null;
        $stripeConfig = [];
        if (!$this->stripe->isConfigured(true)) {
            $paymentError = 'Le paiement est temporairement indisponible : la configuration Stripe '
                . 'ou le taux de conversion DH est manquant.';
        } else {
            try {
                $stripeConfig = $this->stripe->getConfig(true);
                $amountMinor = $this->stripe->convertMadToMinorUnits(
                    (string) $reservation['total_price']
                );
                $chargedAmount = $this->stripe->formatMinorUnits($amountMinor);
                $returnUrl = $this->paymentReturnUrl($reservationId);
            } catch (DomainException $exception) {
                $paymentError = $exception->getMessage();
            } catch (InvalidArgumentException $exception) {
                error_log('Stripe return URL configuration error: ' . $exception->getMessage());
                $paymentError = 'Configurez APP_URL avec l’URL publique HTTPS de l’application '
                    . 'pour activer le formulaire de paiement.';
            }
        }

        $pageTitle = 'Paiement de la réservation - ImmoLoc';
        require __DIR__ . '/../views/client/payment.php';
    }

    public function createIntent(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(405, ['error' => 'Méthode non autorisée.']);
        }

        $clientId = $this->activeApiClientId();
        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $this->jsonResponse(400, ['error' => 'Requête de paiement invalide.']);
        }

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? null);
        if (!is_string($csrfToken) || !verifyCsrfToken($csrfToken)) {
            $this->jsonResponse(403, ['error' => 'Jeton de sécurité invalide. Rechargez la page.']);
        }

        $reservationId = $this->parseReservationId($payload['reservation_id'] ?? null);
        $reservation = $reservationId > 0
            ? $this->paymentModel->getReservationForClient($reservationId, $clientId)
            : null;
        if (!$reservation || $reservation['reservation_status'] !== 'confirmed') {
            $this->jsonResponse(409, [
                'error' => 'Le propriétaire doit confirmer la réservation avant le paiement.',
            ]);
        }
        if ($reservation['payment_status'] === 'succeeded') {
            $this->jsonResponse(409, ['error' => 'Cette réservation est déjà payée.']);
        }
        if ($reservation['payment_status'] === 'refunded') {
            $this->jsonResponse(409, [
                'error' => 'Cette réservation a déjà été remboursée et ne peut pas être payée à nouveau.',
            ]);
        }

        try {
            $config = $this->stripe->getConfig(true);
            $amountMinor = $this->stripe->convertMadToMinorUnits(
                (string) $reservation['total_price']
            );
            $existing = $this->paymentModel->getByReservationId($reservationId);

            if ($existing) {
                if ((int) $existing['amount_minor'] !== $amountMinor
                    || $existing['currency'] !== $config['currency']
                ) {
                    $this->jsonResponse(409, [
                        'error' => 'Le taux de conversion a changé depuis la création du paiement. '
                            . 'Veuillez contacter le support avant de réessayer.',
                    ]);
                }

                if ($existing['status'] === 'succeeded') {
                    $this->jsonResponse(409, ['error' => 'Cette réservation est déjà payée.']);
                }

                $intent = $this->stripe->createClient()->paymentIntents->retrieve(
                    $existing['stripe_payment_intent_id']
                );
                if (in_array($intent->status, [
                    'requires_payment_method',
                    'requires_confirmation',
                    'requires_action',
                ], true) && !empty($intent->client_secret)) {
                    $this->jsonResponse(200, ['clientSecret' => $intent->client_secret]);
                }
                if ($intent->status === 'succeeded') {
                    $this->jsonResponse(409, [
                        'error' => 'Le paiement est reçu et sa confirmation est en cours.',
                    ]);
                }
                $this->jsonResponse(409, [
                    'error' => 'Ce paiement ne peut pas être repris. Veuillez actualiser la page '
                        . 'ou contacter le support.',
                ]);
            }

            $intent = $this->stripe->createClient()->paymentIntents->create(
                [
                    'amount' => $amountMinor,
                    'currency' => $config['currency'],
                    'automatic_payment_methods' => ['enabled' => true],
                    'receipt_email' => $reservation['client_email'],
                    'description' => 'Réservation ImmoLoc #' . $reservationId,
                    'metadata' => [
                        'reservation_id' => (string) $reservationId,
                        'client_id' => (string) $clientId,
                    ],
                ],
                [
                    'idempotency_key' => sprintf(
                        'reservation-%d-%s-%d',
                        $reservationId,
                        $config['currency'],
                        $amountMinor
                    ),
                ]
            );

            try {
                $this->paymentModel->savePending(
                    $reservationId,
                    $intent->id,
                    $amountMinor,
                    $config['currency']
                );
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }

                $existing = $this->paymentModel->getByReservationId($reservationId);
                if (!$existing || $existing['stripe_payment_intent_id'] !== $intent->id) {
                    throw $exception;
                }
            }

            $this->jsonResponse(200, ['clientSecret' => $intent->client_secret]);
        } catch (DomainException $exception) {
            $this->jsonResponse(422, ['error' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            error_log('Stripe configuration error: ' . $exception->getMessage());
            $this->jsonResponse(503, [
                'error' => 'Le paiement est momentanément indisponible. Réessayez plus tard.',
            ]);
        } catch (\Stripe\Exception\ApiErrorException $exception) {
            error_log('Stripe PaymentIntent request failed: ' . $exception->getMessage());
            $this->jsonResponse(502, [
                'error' => 'Stripe n’a pas pu préparer le paiement. Réessayez plus tard.',
            ]);
        } catch (PDOException $exception) {
            error_log('Payment persistence failed: ' . $exception->getMessage());
            $this->jsonResponse(500, [
                'error' => 'Le paiement n’a pas pu être préparé. Réessayez plus tard.',
            ]);
        }
    }

    public function status(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->jsonResponse(405, ['error' => 'Méthode non autorisée.']);
        }

        $clientId = $this->activeApiClientId();
        $reservationId = $this->parseReservationId($_GET['id'] ?? null);
        $reservation = $reservationId > 0
            ? $this->paymentModel->getReservationForClient($reservationId, $clientId)
            : null;
        if (!$reservation) {
            $this->jsonResponse(404, ['error' => 'Réservation introuvable.']);
        }

        $this->jsonResponse(200, [
            'status' => in_array(
                $reservation['payment_status'],
                ['succeeded', 'refunded'],
                true
            ) ? $reservation['payment_status'] : 'pending',
        ]);
    }

    public function result(): void
    {
        $clientId = $this->activePageClientId();
        $reservationId = $this->parseReservationId($_GET['reservation_id'] ?? null);
        $reservation = $reservationId > 0
            ? $this->paymentModel->getReservationForClient($reservationId, $clientId)
            : null;
        if (!$reservation) {
            setFlash('warning', 'Réservation introuvable.');
            header('Location: ' . BASE_URL . '/index.php?page=my-reservations');
            exit;
        }

        $pageTitle = 'Confirmation du paiement - ImmoLoc';
        require __DIR__ . '/../views/client/payment_result.php';
    }
}
