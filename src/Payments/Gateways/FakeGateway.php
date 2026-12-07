<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments\Gateways;

use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeResult;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Gateway that talks to no payment service. Refuses to run in production.
 *
 * Behaviour by card number (any number that passes the Luhn check works):
 * - ending in 0002: the charge is declined.
 * - ending in 3220: the charge requires 3-D Secure; the challenge page is the
 *   `checkout.fake-authentication` route.
 * - anything else: the charge succeeds.
 */
class FakeGateway implements PaymentGateway
{
    public const DECLINED = '0002';

    public const AUTHENTICATION_REQUIRED = '3220';

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(protected array $config = [])
    {
        if (app()->isProduction()) {
            throw new PaymentException('The fake payment gateway cannot be used in production.');
        }
    }

    public function createPaymentMethod(Card $card, array $customer): PaymentMethod
    {
        if (! $this->passesLuhn($card->number)) {
            throw new PaymentException('The card number is invalid.', 'card_number');
        }

        return new PaymentMethod(
            id: 'fake_pm_' . $card->lastFour() . '_' . Str::random(16),
            holder: $card->holder,
            number: $card->masked(),
            expiration: $card->expiration(),
            brand: $this->brand($card->number),
            issuer: 'Fake Bank',
            countryCode: $this->config['country_code'] ?? null,
        );
    }

    public function charge(Charge $charge): ChargeResult
    {
        if (! str_starts_with($charge->paymentMethod->id, 'fake_pm_')) {
            throw new PaymentException('The payment method was not created by the fake gateway.');
        }

        $lastFour = substr($charge->paymentMethod->id, strlen('fake_pm_'), 4);

        if ($lastFour === self::DECLINED) {
            return ChargeResult::failed('The card was declined.');
        }

        if ($lastFour === self::AUTHENTICATION_REQUIRED) {
            if ($charge->authenticationId === null) {
                if (! Route::has('checkout.fake-authentication')) {
                    return ChargeResult::failed('3-D Secure is not available.');
                }

                return ChargeResult::authenticationRequired(
                    route('checkout.fake-authentication', ['order' => $charge->orderKey])
                );
            }

            if (! str_starts_with($charge->authenticationId, 'fake_auth_')) {
                return ChargeResult::failed('3-D Secure authentication failed.');
            }
        }

        return ChargeResult::succeeded('fake_ch_' . Str::random(24));
    }

    protected function passesLuhn(string $number): bool
    {
        $sum = 0;

        foreach (array_reverse(str_split($number)) as $i => $digit) {
            $digit = (int) $digit;

            if ($i % 2 === 1) {
                $digit *= 2;

                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
        }

        return $sum % 10 === 0;
    }

    protected function brand(string $number): ?string
    {
        return match (true) {
            str_starts_with($number, '4') => 'VISA',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $number) => 'MASTERCARD',
            (bool) preg_match('/^3[47]/', $number) => 'AMEX',
            default => null,
        };
    }
}
