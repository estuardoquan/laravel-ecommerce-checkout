<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments;

final class ChargeResult
{
    private function __construct(
        public readonly ChargeStatus $status,
        public readonly ?string $reference = null,
        public readonly ?string $authenticationUrl = null,
        public readonly ?string $message = null,
    ) {}

    public static function succeeded(?string $reference = null): self
    {
        return new self(ChargeStatus::Succeeded, reference: $reference);
    }

    /**
     * The customer has to complete a 3-D Secure challenge at the given URL.
     * The page posts {"Status": "SUCCESS"|"FAILED", "AuthenticationId": "..."}
     * to the parent window.
     */
    public static function authenticationRequired(string $url): self
    {
        return new self(ChargeStatus::AuthenticationRequired, authenticationUrl: $url);
    }

    public static function failed(string $message): self
    {
        return new self(ChargeStatus::Failed, message: $message);
    }
}
