<?php

namespace App\Service\Boutique;

use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class StripeCheckoutService
{
    /**
     * @var array<string, true>
     */
    private const ZERO_DECIMAL_CURRENCIES = [
        'bif' => true,
        'clp' => true,
        'djf' => true,
        'gnf' => true,
        'jpy' => true,
        'kmf' => true,
        'krw' => true,
        'mga' => true,
        'pyg' => true,
        'rwf' => true,
        'ugx' => true,
        'vnd' => true,
        'vuv' => true,
        'xaf' => true,
        'xof' => true,
        'xpf' => true,
    ];

    private ?StripeClient $client = null;

    public function __construct(
        private readonly string $stripeSecretKey,
        private readonly string $stripeCurrency,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim($this->stripeSecretKey) !== '' && trim($this->stripeSecretKey) !== 'sk_test_replace_me';
    }

    public function isSimulationMode(): bool
    {
        return trim($this->stripeSecretKey) === 'sk_test_replace_me';
    }

    public function getCurrency(): string
    {
        return strtolower(trim($this->stripeCurrency));
    }

    /**
     * @param array<int, array{name: string, quantity: int, unit_price: float}> $lineItems
     * @param array<string, string> $metadata
     *
     * @throws ApiErrorException
     */
    public function createCheckoutSession(
        array $lineItems,
        ?string $customerEmail,
        string $successUrl,
        string $cancelUrl,
        array $metadata = [],
    ): object {
        if ($this->isSimulationMode()) {
            $sessionId = 'cs_sim_'.uniqid();
            $mockUrl = $this->urlGenerator->generate('app_boutique_client_checkout_stripe_mock', [
                'session_id' => $sessionId,
                'success_url' => str_replace('{CHECKOUT_SESSION_ID}', $sessionId, $successUrl),
                'cancel_url' => $cancelUrl,
            ], UrlGeneratorInterface::ABSOLUTE_URL);

            return (object) [
                'id' => $sessionId,
                'url' => $mockUrl,
            ];
        }

        $payload = [];

        foreach ($lineItems as $item) {
            $payload[] = [
                'quantity' => max(1, (int) $item['quantity']),
                'price_data' => [
                    'currency' => $this->getCurrency(),
                    'unit_amount' => $this->convertToMinorUnits((float) $item['unit_price']),
                    'product_data' => [
                        'name' => trim((string) $item['name']) !== '' ? trim((string) $item['name']) : 'Produit boutique',
                    ],
                ],
            ];
        }

        return $this->getClient()->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'line_items' => $payload,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'customer_email' => $customerEmail ?: null,
            'metadata' => $metadata,
        ]);
    }

    /**
     * @throws ApiErrorException
     */
    public function retrieveCheckoutSession(string $sessionId): object
    {
        if (str_starts_with($sessionId, 'cs_sim_')) {
            return (object) [
                'id' => $sessionId,
                'payment_status' => 'paid',
            ];
        }

        return $this->getClient()->checkout->sessions->retrieve($sessionId, []);
    }

    private function getClient(): StripeClient
    {
        if (!$this->client instanceof StripeClient) {
            $this->client = new StripeClient($this->stripeSecretKey);
        }

        return $this->client;
    }

    private function convertToMinorUnits(float $amount): int
    {
        $currency = $this->getCurrency();

        if (isset(self::ZERO_DECIMAL_CURRENCIES[$currency])) {
            return (int) round($amount);
        }

        return (int) round($amount * 100);
    }
}
