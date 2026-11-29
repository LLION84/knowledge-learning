<?php

namespace App\Service;

use Stripe\Checkout\Session;
use Stripe\Stripe;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Talks to Stripe (test mode): creates payment pages and checks if they were paid.
 */
class StripeService
{
    /**
     * The secret key is read from the STRIPE_SECRET_KEY environment variable (.env.local).
     */
    public function __construct(
        #[Autowire('%env(STRIPE_SECRET_KEY)%')]
        private string $secretKey,
    ) {}

    /**
     * Creates a Stripe Checkout payment page for one product.
     *
     * @param array<string, string> $metadata data kept by Stripe and given back after payment
     *                                        (what was bought, by whom)
     */
    public function createCheckoutSession(string $productName, string $price, string $successUrl, string $cancelUrl, array $metadata): Session
    {
        $this->init();

        return Session::create([
            'mode' => 'payment',
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => ['name' => $productName],
                    'unit_amount' => $this->toCents($price),
                ],
                'quantity' => 1,
            ]],
            'metadata' => $metadata,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);
    }

    /**
     * Gets a Checkout session from Stripe, only if it has been paid (otherwise null).
     */
    public function getPaidSession(string $sessionId): ?Session
    {
        $this->init();

        $session = Session::retrieve($sessionId);

        return $session->payment_status === 'paid' ? $session : null;
    }

    /**
     * Converts a price in euros ("26.00") to cents (2600), the unit used by Stripe.
     */
    public function toCents(string $price): int
    {
        return (int) round((float) $price * 100);
    }

    /**
     * Configures the Stripe library before each call.
     */
    private function init(): void
    {
        Stripe::setApiKey($this->secretKey);

        // Use PHP's certificate file (avoids SSL errors caused by some antivirus software, e.g. Avast)
        if ($caFile = ini_get('curl.cainfo')) {
            Stripe::setCABundlePath($caFile);
        }
    }
}
