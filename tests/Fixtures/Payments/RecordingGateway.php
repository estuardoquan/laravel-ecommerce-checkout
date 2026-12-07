<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Payments;

use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeResult;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;

/**
 * Gateway double: records calls and returns preset results.
 */
class RecordingGateway implements PaymentGateway
{
    /** @var array<int, array{card: Card, customer: array<string, mixed>}> */
    public array $paymentMethods = [];

    /** @var array<int, Charge> */
    public array $charges = [];

    public ?PaymentException $throw = null;

    public function __construct(public ?ChargeResult $result = null)
    {
        $this->result ??= ChargeResult::succeeded('rec_ch_1');
    }

    public function createPaymentMethod(Card $card, array $customer): PaymentMethod
    {
        if ($this->throw) {
            throw $this->throw;
        }

        $this->paymentMethods[] = ['card' => $card, 'customer' => $customer];

        return new PaymentMethod('rec_pm_1', $card->holder, $card->masked(), $card->expiration(), 'VISA', 'Recording Bank', 'GT');
    }

    public function charge(Charge $charge): ChargeResult
    {
        if ($this->throw) {
            throw $this->throw;
        }

        $this->charges[] = $charge;

        return $this->result;
    }
}
