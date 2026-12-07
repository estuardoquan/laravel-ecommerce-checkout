<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments;

use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PaymentMethodTest extends TestCase
{
    private function paymentMethod(): PaymentMethod
    {
        return new PaymentMethod('pm_1', 'Jane Doe', '**** **** **** 4242', '12/2030', 'VISA', 'Bank', 'GT');
    }

    #[Test]
    public function to_array_and_from_array_round_trip(): void
    {
        $restored = PaymentMethod::fromArray($this->paymentMethod()->toArray());

        $this->assertEquals($this->paymentMethod(), $restored);
    }

    #[Test]
    public function details_exclude_the_gateway_reference(): void
    {
        $details = $this->paymentMethod()->details();

        $this->assertArrayNotHasKey('id', $details);
        $this->assertSame([
            'holder' => 'Jane Doe',
            'number' => '**** **** **** 4242',
            'expiration' => '12/2030',
            'brand' => 'VISA',
            'issuer' => 'Bank',
            'country_code' => 'GT',
        ], $details);
    }

    #[Test]
    public function optional_details_default_to_null(): void
    {
        $paymentMethod = PaymentMethod::fromArray([
            'id' => 'pm_2',
            'holder' => 'Jane Doe',
            'number' => '**** **** **** 0005',
            'expiration' => '01/2029',
        ]);

        $this->assertNull($paymentMethod->brand);
        $this->assertNull($paymentMethod->issuer);
        $this->assertNull($paymentMethod->countryCode);
    }
}
