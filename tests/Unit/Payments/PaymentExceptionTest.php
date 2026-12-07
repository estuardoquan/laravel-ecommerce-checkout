<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments;

use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PaymentExceptionTest extends TestCase
{
    #[Test]
    public function keeps_message_field_and_previous_exception(): void
    {
        $previous = new RuntimeException('connection refused');
        $exception = new PaymentException('The card number is invalid.', 'card_number', $previous);

        $this->assertSame('The card number is invalid.', $exception->getMessage());
        $this->assertSame('card_number', $exception->field);
        $this->assertSame($previous, $exception->getPrevious());
    }

    #[Test]
    public function field_defaults_to_null(): void
    {
        $this->assertNull((new PaymentException('Declined'))->field);
    }
}
