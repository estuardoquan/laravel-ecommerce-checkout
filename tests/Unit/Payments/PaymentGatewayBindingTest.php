<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments;

use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\FakeGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\N1coGateway;
use EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Payments\RecordingGateway;
use EQ\Laravel\Ecommerce\Checkout\Tests\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;

class PaymentGatewayBindingTest extends TestCase
{
    #[Test]
    public function checkout_config_defaults(): void
    {
        $this->assertSame('fake', config('ecommerce-checkout.gateway'));
        $this->assertSame('GTQ', config('ecommerce-checkout.currency'));
        $this->assertNull(config('ecommerce-checkout.return_url'));
        $this->assertSame(FakeGateway::class, config('ecommerce-checkout.gateways.fake.class'));
        $this->assertSame(N1coGateway::class, config('ecommerce-checkout.gateways.n1co.class'));
    }

    #[Test]
    public function resolves_the_fake_gateway_by_default(): void
    {
        $this->assertInstanceOf(FakeGateway::class, $this->app->make(PaymentGateway::class));
    }

    #[Test]
    public function resolves_the_configured_gateway(): void
    {
        config(['ecommerce-checkout.gateway' => 'n1co']);

        $this->assertInstanceOf(N1coGateway::class, $this->app->make(PaymentGateway::class));
    }

    #[Test]
    public function resolves_a_custom_gateway_class_with_its_config(): void
    {
        config([
            'ecommerce-checkout.gateway' => 'custom',
            'ecommerce-checkout.gateways.custom' => ['class' => RecordingGateway::class],
        ]);

        $this->assertInstanceOf(RecordingGateway::class, $this->app->make(PaymentGateway::class));
    }

    #[Test]
    public function passes_the_gateway_config_to_the_gateway(): void
    {
        config(['ecommerce-checkout.gateways.fake.country_code' => 'SV']);

        $paymentMethod = $this->app->make(PaymentGateway::class)->createPaymentMethod(
            new Card('Jane Doe', '4242424242424242', 12, 2030, '123'),
            ['id' => 1, 'name' => 'Jane Doe', 'email' => 'jane@example.com'],
        );

        $this->assertSame('SV', $paymentMethod->countryCode);
    }

    #[Test]
    public function unknown_gateways_throw(): void
    {
        config(['ecommerce-checkout.gateway' => 'missing']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Payment gateway [missing] is not configured in ecommerce-checkout.gateways.');

        $this->app->make(PaymentGateway::class);
    }
}
