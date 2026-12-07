<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments;

/**
 * A card registered with the gateway. Holds no card number or CVV, only the
 * gateway's reference and the details shown to the customer.
 */
final class PaymentMethod
{
    public function __construct(
        public readonly string $id,
        public readonly string $holder,
        public readonly string $number,
        public readonly string $expiration,
        public readonly ?string $brand = null,
        public readonly ?string $issuer = null,
        public readonly ?string $countryCode = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            holder: (string) $data['holder'],
            number: (string) $data['number'],
            expiration: (string) $data['expiration'],
            brand: $data['brand'] ?? null,
            issuer: $data['issuer'] ?? null,
            countryCode: $data['country_code'] ?? null,
        );
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return ['id' => $this->id] + $this->details();
    }

    /**
     * The details that may be shown to the customer or stored on the order.
     *
     * @return array<string, string|null>
     */
    public function details(): array
    {
        return [
            'holder' => $this->holder,
            'number' => $this->number,
            'expiration' => $this->expiration,
            'brand' => $this->brand,
            'issuer' => $this->issuer,
            'country_code' => $this->countryCode,
        ];
    }
}
