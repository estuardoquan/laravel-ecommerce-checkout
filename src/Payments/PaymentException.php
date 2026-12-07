<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments;

use RuntimeException;
use Throwable;

/**
 * A gateway error whose message can be shown to the customer.
 */
class PaymentException extends RuntimeException
{
    /**
     * @param  string|null  $field  Form field the message belongs to; null for the payment as a whole.
     */
    public function __construct(string $message, public readonly ?string $field = null, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
