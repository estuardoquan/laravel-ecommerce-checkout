<?php

namespace EQ\Laravel\Ecommerce\Checkout\Contracts;

use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeResult;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;

interface PaymentGateway
{
    /**
     * Register a card with the gateway and return a reusable reference to it.
     *
     * @param  array{id: int|string, name: ?string, email: ?string}  $customer
     *
     * @throws PaymentException
     */
    public function createPaymentMethod(Card $card, array $customer): PaymentMethod;

    /**
     * Charge a payment method.
     *
     * @throws PaymentException
     */
    public function charge(Charge $charge): ChargeResult;
}
