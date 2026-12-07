<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use PHPUnit\Framework\Attributes\Test;

class SelectCheckoutAddressTest extends CheckoutTestCase
{
    #[Test]
    public function owner_can_use_a_saved_address(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $address = $this->addressFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.address.update', $order), ['address_id' => $address->getKey()])
            ->assertRedirect(route('checkout.show', $order));

        $this->assertTrue($order->addresses()->sole()->is($address));
    }

    #[Test]
    public function selecting_again_replaces_the_previous_address(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $first = $this->addressFor($user);
        $second = $this->addressFor($user);

        $this->actingAs($user)->patch(route('checkout.address.update', $order), ['address_id' => $first->getKey()]);
        $this->actingAs($user)->patch(route('checkout.address.update', $order), ['address_id' => $second->getKey()]);

        $this->assertTrue($order->addresses()->sole()->is($second));
    }

    #[Test]
    public function another_users_address_is_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $foreign = $this->addressFor(User::factory()->create());

        $this->actingAs($user)
            ->patch(route('checkout.address.update', $order), ['address_id' => $foreign->getKey()])
            ->assertSessionHasErrors(['address_id' => 'The selected address is not one of your addresses.']);

        $this->assertSame(0, $order->addresses()->count());
    }

    #[Test]
    public function address_id_is_required_and_must_exist(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.address.update', $order), [])
            ->assertSessionHasErrors('address_id');

        $this->actingAs($user)
            ->patch(route('checkout.address.update', $order), ['address_id' => 999999])
            ->assertSessionHasErrors('address_id');
    }

    #[Test]
    public function other_users_are_forbidden(): void
    {
        $owner = User::factory()->create();
        $order = $this->orderFor($owner);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->patch(route('checkout.address.update', $order), ['address_id' => $this->addressFor($intruder)->getKey()])
            ->assertForbidden();

        $this->assertSame(0, $order->addresses()->count());
    }

    #[Test]
    public function paid_orders_are_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, [[1, 1, ['10.00']]], ['status' => 'paid']);

        $this->actingAs($user)
            ->patch(route('checkout.address.update', $order), ['address_id' => $this->addressFor($user)->getKey()])
            ->assertSessionHasErrors(['order' => 'This order has already been paid.']);

        $this->assertSame(0, $order->addresses()->count());
    }
}
