<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Payments\RecordingGateway;
use EQ\Laravel\Ecommerce\Enums\OrderStatus;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;

class ApproveCheckoutTest extends CheckoutTestCase
{
    private function paymentKey(int|string $order): string
    {
        return "ecommerce.checkout.{$order}.payment_method";
    }

    #[Test]
    public function pays_the_order_with_the_fake_gateway(): void
    {
        [, $order] = $this->readyToPay();

        $this->patch(route('checkout.approve', $order))
            ->assertRedirect(route('checkout.show', $order))
            ->assertSessionHasNoErrors();

        $order->refresh();

        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertStringStartsWith('fake_ch_', $order->payment_reference);
        $this->assertSame('**** **** **** 4242', $order->payment_method['number']);
        $this->assertArrayNotHasKey('id', $order->payment_method);
        $this->assertNull(session('ecommerce.checkout.' . $order->getKey()));
    }

    #[Test]
    public function charges_the_server_computed_total_and_the_order_address(): void
    {
        $gateway = new RecordingGateway;
        $this->app->instance(PaymentGateway::class, $gateway);

        [$user, $order] = $this->readyToPay('fake_pm_4242_testtesttesttest', [[2, 3, ['10.00', '5.50']], [1, 1, ['19.99']]]);

        $this->patch(route('checkout.approve', $order), ['authentication_id' => 'auth_1']);

        $this->assertCount(1, $gateway->charges);
        $charge = $gateway->charges[0];
        $this->assertSame($order->getKey(), $charge->orderKey);
        $this->assertSame('112.99', $charge->amount);
        $this->assertSame('GTQ', $charge->currency);
        $this->assertSame($user->name . '|' . $order->getKey(), $charge->description);
        $this->assertSame('fake_pm_4242_testtesttesttest', $charge->paymentMethod->id);
        $this->assertSame('GT-GU', $charge->billingState);
        $this->assertSame('01010', $charge->billingZipCode);
        $this->assertSame('auth_1', $charge->authenticationId);
        $this->assertSame('rec_ch_1', $order->fresh()->payment_reference);
    }

    #[Test]
    public function redirects_to_the_return_url_when_configured(): void
    {
        config(['ecommerce-checkout.return_url' => 'https://shop.test/orders/{order}']);

        [, $order] = $this->readyToPay();

        $this->patch(route('checkout.approve', $order))
            ->assertRedirect('https://shop.test/orders/' . $order->getKey());
    }

    #[Test]
    public function inertia_requests_get_an_external_location_for_the_return_url(): void
    {
        config(['ecommerce-checkout.return_url' => 'https://shop.test/orders/{order}']);

        [, $order] = $this->readyToPay();

        $this->withHeaders(['X-Inertia' => 'true'])
            ->patch(route('checkout.approve', $order))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://shop.test/orders/' . $order->getKey());
    }

    #[Test]
    public function declined_cards_report_the_error_and_drop_the_payment_method(): void
    {
        [, $order] = $this->readyToPay('fake_pm_0002_testtesttesttest');

        $this->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['payment' => 'The card was declined.']);

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertNull(session($this->paymentKey($order->getKey())));
    }

    #[Test]
    public function authentication_required_flashes_the_challenge_url(): void
    {
        [, $order] = $this->readyToPay('fake_pm_3220_testtesttesttest');

        $this->patch(route('checkout.approve', $order))
            ->assertRedirect(route('checkout.show', $order))
            ->assertSessionHas(
                'ecommerce.checkout.' . $order->getKey() . '.authentication.url',
                route('checkout.fake-authentication', $order),
            );

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertNotNull(session($this->paymentKey($order->getKey())));
    }

    #[Test]
    public function challenge_url_is_shown_on_the_next_page_only(): void
    {
        [, $order] = $this->readyToPay('fake_pm_3220_testtesttesttest');

        $this->patch(route('checkout.approve', $order));

        $this->get(route('checkout.show', $order))
            ->assertInertia(fn ($page) => $page->where('authentication.url', route('checkout.fake-authentication', $order)));

        $this->get(route('checkout.show', $order))
            ->assertInertia(fn ($page) => $page->where('authentication', null));
    }

    #[Test]
    public function pays_after_fake_authentication(): void
    {
        [, $order] = $this->readyToPay('fake_pm_3220_testtesttesttest');

        $this->patch(route('checkout.approve', $order));
        $this->patch(route('checkout.approve', $order), ['authentication_id' => 'fake_auth_abc'])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    #[Test]
    public function payment_method_is_required(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $order->addresses()->attach($this->addressFor($user));

        $this->actingAs($user)
            ->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['payment' => 'Add a payment method before paying.']);
    }

    #[Test]
    public function address_is_required(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->withSession($this->paymentMethodSession($order))
            ->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['address' => 'Select an address before paying.']);
    }

    #[Test]
    public function paid_orders_are_not_charged_again(): void
    {
        $gateway = new RecordingGateway;
        $this->app->instance(PaymentGateway::class, $gateway);

        [, $order] = $this->readyToPay();
        $order->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();

        $this->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['order' => 'This order has already been paid.']);

        $this->assertSame([], $gateway->charges);
    }

    #[Test]
    public function orders_without_items_are_not_charged(): void
    {
        $gateway = new RecordingGateway;
        $this->app->instance(PaymentGateway::class, $gateway);

        [, $order] = $this->readyToPay('fake_pm_4242_testtesttesttest', []);

        $this->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['order' => 'This order has nothing to pay for.']);

        $this->assertSame([], $gateway->charges);
    }

    #[Test]
    public function a_payment_in_progress_blocks_another(): void
    {
        $gateway = new RecordingGateway;
        $this->app->instance(PaymentGateway::class, $gateway);

        [, $order] = $this->readyToPay();
        $lock = Cache::lock('ecommerce:checkout:' . $order->getKey(), 120);
        $lock->get();

        $this->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['payment' => 'A payment for this order is already being processed.']);

        $this->assertSame([], $gateway->charges);

        $lock->release();
    }

    #[Test]
    public function the_lock_is_released_after_a_gateway_error(): void
    {
        $gateway = new RecordingGateway;
        $gateway->throw = new PaymentException('The payment service could not be reached.');
        $this->app->instance(PaymentGateway::class, $gateway);

        [, $order] = $this->readyToPay();

        $this->patch(route('checkout.approve', $order))
            ->assertSessionHasErrors(['payment' => 'The payment service could not be reached.']);

        $this->assertTrue(Cache::lock('ecommerce:checkout:' . $order->getKey(), 1)->get());
    }

    #[Test]
    public function other_users_are_forbidden(): void
    {
        [, $order] = $this->readyToPay();

        $this->actingAs(User::factory()->create())
            ->patch(route('checkout.approve', $order))
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    #[Test]
    public function authentication_id_is_limited_to_255_characters(): void
    {
        [, $order] = $this->readyToPay();

        $this->patch(route('checkout.approve', $order), ['authentication_id' => str_repeat('a', 256)])
            ->assertSessionHasErrors('authentication_id');
    }
}
