<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use EQ\Laravel\Ecommerce\Models\Address;
use PHPUnit\Framework\Attributes\Test;

class StoreCheckoutAddressTest extends CheckoutTestCase
{
    private const ADDRESS = [
        'line_1' => '15 calle 21-43 zona 10',
        'line_2' => 'Apt 2',
        'city' => 'Guatemala',
        'state' => 'GT-GU',
        'country' => 'Guatemala',
        'zip_code' => '01010',
    ];

    #[Test]
    public function saves_the_address_to_the_users_address_book_and_the_order(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->post(route('checkout.address.store', $order), self::ADDRESS)
            ->assertRedirect(route('checkout.show', $order));

        $address = Address::query()->where('line_1', self::ADDRESS['line_1'])->sole();

        $this->assertDatabaseHas('addresses', [
            ...self::ADDRESS,
            'id' => $address->getKey(),
            'model_type' => $user->getMorphClass(),
            'model_id' => $user->getKey(),
        ]);
        $this->assertDatabaseHas('model_has_addresses', [
            'address_id' => $address->getKey(),
            'model_type' => $order->getMorphClass(),
            'model_id' => $order->getKey(),
        ]);
    }

    #[Test]
    public function replaces_the_address_already_on_the_order(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $previous = $this->addressFor($user);
        $order->addresses()->attach($previous);

        $this->actingAs($user)->post(route('checkout.address.store', $order), self::ADDRESS);

        $this->assertSame(1, $order->addresses()->count());
        $this->assertFalse($order->addresses()->first()->is($previous));
        $this->assertDatabaseHas('addresses', ['id' => $previous->getKey()]);
    }

    #[Test]
    public function line_2_and_zip_code_are_optional(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->post(route('checkout.address.store', $order), [...self::ADDRESS, 'line_2' => null, 'zip_code' => null])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('addresses', ['line_1' => self::ADDRESS['line_1'], 'line_2' => null, 'zip_code' => null]);
    }

    #[Test]
    public function required_fields_are_validated(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->from(route('checkout.show', $order))
            ->post(route('checkout.address.store', $order), [])
            ->assertRedirect(route('checkout.show', $order))
            ->assertSessionHasErrors(['line_1', 'city', 'state', 'country'])
            ->assertSessionDoesntHaveErrors(['line_2', 'zip_code']);

        $this->assertDatabaseCount('addresses', 0);
    }

    #[Test]
    public function zip_code_is_limited_to_20_characters(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->post(route('checkout.address.store', $order), [...self::ADDRESS, 'zip_code' => str_repeat('1', 21)])
            ->assertSessionHasErrors('zip_code');
    }

    #[Test]
    public function other_users_are_forbidden(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('checkout.address.store', $order), self::ADDRESS)
            ->assertForbidden();

        $this->assertDatabaseCount('addresses', 0);
    }

    #[Test]
    public function paid_orders_are_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, [[1, 1, ['10.00']]], ['status' => 'paid']);

        $this->actingAs($user)
            ->post(route('checkout.address.store', $order), self::ADDRESS)
            ->assertSessionHasErrors(['order' => 'This order has already been paid.']);

        $this->assertDatabaseCount('addresses', 0);
    }
}
