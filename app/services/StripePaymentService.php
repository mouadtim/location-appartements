<?php

class StripePaymentService
{
    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../config/stripe.php';
    }

    public function isConfigured(bool $requireWebhookSecret = false): bool
    {
        $secretIsTest = str_starts_with($this->config['secret_key'], 'sk_test_');
        $secretIsLive = str_starts_with($this->config['secret_key'], 'sk_live_');
        $publishableIsTest = str_starts_with($this->config['publishable_key'], 'pk_test_');
        $publishableIsLive = str_starts_with($this->config['publishable_key'], 'pk_live_');
        $keysMatch = ($secretIsTest && $publishableIsTest)
            || ($secretIsLive && $publishableIsLive);
        $validRate = is_numeric($this->config['mad_to_currency_rate'])
            && (float) $this->config['mad_to_currency_rate'] > 0;

        return $keysMatch
            && (!$requireWebhookSecret || str_starts_with($this->config['webhook_secret'], 'whsec_'))
            && in_array($this->config['currency'], ['eur', 'usd'], true)
            && $validRate
            && class_exists(\Stripe\StripeClient::class);
    }

    public function getConfig(bool $requireWebhookSecret = false): array
    {
        if (!$this->isConfigured($requireWebhookSecret)) {
            throw new RuntimeException('La configuration Stripe est incomplète ou invalide.');
        }

        return $this->config;
    }

    public function createClient(): \Stripe\StripeClient
    {
        $config = $this->getConfig();

        return new \Stripe\StripeClient($config['secret_key']);
    }

    public function convertMadToMinorUnits(string $amountMad): int
    {
        $config = $this->getConfig();
        $madCents = (int) round((float) $amountMad * 100);
        $amountMinor = (int) round(
            $madCents * (float) $config['mad_to_currency_rate']
        );

        if ($amountMinor < 50 || $amountMinor > 99999999) {
            throw new DomainException(
                'Le montant converti est sous le minimum Stripe ou dépasse le maximum autorisé.'
            );
        }

        return $amountMinor;
    }

    public function formatMinorUnits(int $amountMinor): string
    {
        $config = $this->getConfig();

        return number_format($amountMinor / 100, 2, ',', ' ')
            . ' ' . strtoupper($config['currency']);
    }
}
