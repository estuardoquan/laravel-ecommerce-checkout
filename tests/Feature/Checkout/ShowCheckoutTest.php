<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;

class ShowCheckoutTest extends CheckoutTestCase
{
    #[Test]
    public function guests_are_rejected(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->get(route('checkout.show', $order))->assertRedirect(route('login'));
    }

    #[Test]
    public function other_users_are_forbidden(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('checkout.show', $order))
            ->assertForbidden();
    }

    #[Test]
    public function missing_orders_are_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('checkout.show', 999999))
            ->assertNotFound();
    }

    #[Test]
    public function owner_sees_the_checkout_page(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, [[2, 3, ['10.00', '5.50']], [1, 1, ['19.99']]]);

        $this->actingAs($user)
            ->get(route('checkout.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checkout/Show')
                ->where('order.id', $order->getKey())
                ->where('order.status', 'pending')
                ->where('order.total', '112.99')
                ->has('order.lines', 2)
                ->where('order.lines.0.units', 6)
                ->where('order.lines.0.total', '93.00')
                ->where('selectedAddressId', null)
                ->where('paymentMethod', null)
                ->where('authentication', null)
                ->where('currency', 'GTQ')
                ->where('returnUrl', null)
                ->missing('token'));
    }

    #[Test]
    public function lists_only_the_users_addresses(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $own = $this->addressFor($user);
        $this->addressFor(User::factory()->create());

        $this->actingAs($user)
            ->get(route('checkout.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->has('addresses', 1)
                ->where('addresses.0.id', $own->getKey()));
    }

    #[Test]
    public function marks_the_address_attached_to_the_order(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $address = $this->addressFor($user);
        $order->addresses()->attach($address);

        $this->actingAs($user)
            ->get(route('checkout.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('selectedAddressId', $address->getKey()));
    }

    #[Test]
    public function shows_the_session_payment_method_without_the_gateway_reference(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->withSession($this->paymentMethodSession($order))
            ->get(route('checkout.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->where('paymentMethod.number', '**** **** **** 4242')
                ->where('paymentMethod.holder', 'Jane Doe')
                ->missing('paymentMethod.id'));
    }

    #[Test]
    public function payment_method_of_another_order_is_not_shown(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $other = $this->orderFor($user);

        $this->actingAs($user)
            ->withSession($this->paymentMethodSession($other))
            ->get(route('checkout.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('paymentMethod', null));
    }

    #[Test]
    public function return_url_has_the_order_key(): void
    {
        config(['ecommerce-checkout.return_url' => 'https://shop.test/orders/{order}']);

        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->get(route('checkout.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('returnUrl', 'https://shop.test/orders/' . $order->getKey()));
    }

    #[Test]
    public function paid_orders_show_the_paid_state(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, [[1, 1, ['10.00']]], [
            'status' => 'paid',
            'paid_at' => now(),
            'payment_method' => ['holder' => 'Jane Doe', 'number' => '**** **** **** 4242'],
        ]);

        $this->actingAs($user)
            ->get(route('checkout.show', $order))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Checkout/Show')
                ->where('order.status', 'paid')
                ->where('order.payment_method.number', '**** **** **** 4242')
                ->whereNot('order.paid_at', null));
    }
}
