<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments;

final class Charge
{
    /**
     * @param  string  $amount  Decimal string with two places, e.g. "1234.50".
     */
    public function __construct(
        public readonly int|string $orderKey,
        public readonly string $amount,
        public readonly string $currency,
        public readonly string $description,
        public readonly PaymentMethod $paymentMethod,
        public readonly ?string $billingState = null,
        public readonly ?string $billingZipCode = null,
        public readonly ?string $authenticationId = null,
    ) {}
}
