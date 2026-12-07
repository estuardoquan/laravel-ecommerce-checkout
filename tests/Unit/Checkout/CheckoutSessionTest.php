<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Checkout;

use EQ\Laravel\Ecommerce\Checkout\CheckoutSession;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use EQ\Laravel\Ecommerce\Models\Order;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CheckoutSessionTest extends TestCase
{
    private Store $store;

    private CheckoutSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = new Store('test', new ArraySessionHandler(10));
        $this->session = new CheckoutSession($this->store);
    }

    private function order(int $id): Order
    {
        return (new Order)->forceFill(['id' => $id]);
    }

    private function paymentMethod(): PaymentMethod
    {
        return new PaymentMethod('pm_1', 'Jane Doe', '**** **** **** 4242', '12/2030', 'VISA', 'Bank', 'GT');
    }

    #[Test]
    public function payment_method_is_stored_per_order(): void
    {
        $this->session->putPaymentMethod($this->order(1), $this->paymentMethod());

        $this->assertEquals($this->paymentMethod(), $this->session->paymentMethod($this->order(1)));
        $this->assertNull($this->session->paymentMethod($this->order(2)));
        $this->assertSame('pm_1', $this->store->get('ecommerce.checkout.1.payment_method.id'));
    }

    #[Test]
    public function forget_payment_method_keeps_other_orders(): void
    {
        $this->session->putPaymentMethod($this->order(1), $this->paymentMethod());
        $this->session->putPaymentMethod($this->order(2), $this->paymentMethod());

        $this->session->forgetPaymentMethod($this->order(1));

        $this->assertNull($this->session->paymentMethod($this->order(1)));
        $this->assertNotNull($this->session->paymentMethod($this->order(2)));
    }

    #[Test]
    public function forget_clears_everything_for_the_order(): void
    {
        $this->session->putPaymentMethod($this->order(1), $this->paymentMethod());
        $this->session->flashAuthentication($this->order(1), 'https://bank.test/3ds');

        $this->session->forget($this->order(1));

        $this->assertNull($this->store->get('ecommerce.checkout.1'));
    }

    #[Test]
    public function authentication_lasts_for_the_next_request_only(): void
    {
        $this->session->flashAuthentication($this->order(1), 'https://bank.test/3ds');

        // End of the request that flashed it.
        $this->store->ageFlashData();
        $this->assertSame(['url' => 'https://bank.test/3ds'], $this->session->authentication($this->order(1)));

        // End of the next request.
        $this->store->ageFlashData();
        $this->assertNull($this->session->authentication($this->order(1)));
    }

    #[Test]
    public function authentication_is_null_when_absent_or_malformed(): void
    {
        $this->assertNull($this->session->authentication($this->order(1)));

        $this->store->put('ecommerce.checkout.1.authentication', ['other' => 'value']);

        $this->assertNull($this->session->authentication($this->order(1)));
    }
}
