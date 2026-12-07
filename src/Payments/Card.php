<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments;

final class Card
{
    public function __construct(
        public readonly string $holder,
        #[\SensitiveParameter] public readonly string $number,
        public readonly int $expirationMonth,
        public readonly int $expirationYear,
        #[\SensitiveParameter] public readonly string $cvv,
    ) {}

    public function lastFour(): string
    {
        return substr($this->number, -4);
    }

    /**
     * Card number with every digit but the last four hidden.
     */
    public function masked(): string
    {
        return '**** **** **** ' . $this->lastFour();
    }

    /**
     * Expiration as MM/YYYY.
     */
    public function expiration(): string
    {
        return sprintf('%02d/%04d', $this->expirationMonth, $this->expirationYear);
    }

    public function __debugInfo(): array
    {
        return [
            'holder' => $this->holder,
            'number' => $this->masked(),
            'expiration' => $this->expiration(),
        ];
    }
}
