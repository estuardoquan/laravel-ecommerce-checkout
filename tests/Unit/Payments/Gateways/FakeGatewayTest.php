<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments\Gateways;

use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeStatus;
use EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\FakeGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use PHPUnit\Framework\Attributes\Test;

class FakeGatewayTest extends CheckoutTestCase
{
    private const CUSTOMER = ['id' => 1, 'name' => 'Jane Doe', 'email' => 'jane@example.com'];

    private function paymentMethod(string $number): PaymentMethod
    {
        return (new FakeGateway)->createPaymentMethod(new Card('Jane Doe', $number, 12, 2030, '123'), self::CUSTOMER);
    }

    private function charge(PaymentMethod $paymentMethod, ?string $authenticationId = null): Charge
    {
        return new Charge(7, '10.00', 'GTQ', 'Jane Doe|7', $paymentMethod, 'GT-GU', '01010', $authenticationId);
    }

    #[Test]
    public function creates_a_masked_payment_method(): void
    {
        $paymentMethod = $this->paymentMethod('4242424242424242');

        $this->assertStringStartsWith('fake_pm_4242_', $paymentMethod->id);
        $this->assertSame('**** **** **** 4242', $paymentMethod->number);
        $this->assertSame('12/2030', $paymentMethod->expiration);
        $this->assertSame('VISA', $paymentMethod->brand);
        $this->assertSame('Fake Bank', $paymentMethod->issuer);
    }

    #[Test]
    public function detects_mastercard_and_amex(): void
    {
        $this->assertSame('MASTERCARD', $this->paymentMethod('5555555555554444')->brand);
        $this->assertSame('AMEX', $this->paymentMethod('378282246310005')->brand);
    }

    #[Test]
    public function country_code_comes_from_config(): void
    {
        $paymentMethod = (new FakeGateway(['country_code' => 'GT']))
            ->createPaymentMethod(new Card('Jane Doe', '4242424242424242', 12, 2030, '123'), self::CUSTOMER);

        $this->assertSame('GT', $paymentMethod->countryCode);
    }

    #[Test]
    public function rejects_numbers_that_fail_the_luhn_check(): void
    {
        try {
            $this->paymentMethod('4242424242424241');
            $this->fail('PaymentException was not thrown.');
        } catch (PaymentException $e) {
            $this->assertSame('card_number', $e->field);
            $this->assertSame('The card number is invalid.', $e->getMessage());
        }
    }

    #[Test]
    public function charges_succeed_for_other_cards(): void
    {
        $result = (new FakeGateway)->charge($this->charge($this->paymentMethod('4242424242424242')));

        $this->assertSame(ChargeStatus::Succeeded, $result->status);
        $this->assertStringStartsWith('fake_ch_', $result->reference);
    }

    #[Test]
    public function cards_ending_in_0002_are_declined(): void
    {
        $result = (new FakeGateway)->charge($this->charge($this->paymentMethod('4000000000000002')));

        $this->assertSame(ChargeStatus::Failed, $result->status);
        $this->assertSame('The card was declined.', $result->message);
    }

    #[Test]
    public function cards_ending_in_3220_require_authentication(): void
    {
        $result = (new FakeGateway)->charge($this->charge($this->paymentMethod('4000000000003220')));

        $this->assertSame(ChargeStatus::AuthenticationRequired, $result->status);
        $this->assertSame(route('checkout.fake-authentication', ['order' => 7]), $result->authenticationUrl);
    }

    #[Test]
    public function cards_ending_in_3220_succeed_with_a_fake_authentication_id(): void
    {
        $result = (new FakeGateway)->charge($this->charge($this->paymentMethod('4000000000003220'), 'fake_auth_abc'));

        $this->assertSame(ChargeStatus::Succeeded, $result->status);
    }

    #[Test]
    public function cards_ending_in_3220_fail_with_another_authentication_id(): void
    {
        $result = (new FakeGateway)->charge($this->charge($this->paymentMethod('4000000000003220'), 'other_auth'));

        $this->assertSame(ChargeStatus::Failed, $result->status);
        $this->assertSame('3-D Secure authentication failed.', $result->message);
    }

    #[Test]
    public function rejects_payment_methods_from_other_gateways(): void
    {
        $this->expectException(PaymentException::class);

        (new FakeGateway)->charge($this->charge(new PaymentMethod('n1co_1', 'Jane Doe', '**** **** **** 4242', '12/2030')));
    }

    #[Test]
    public function refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('The fake payment gateway cannot be used in production.');

        new FakeGateway;
    }
}
