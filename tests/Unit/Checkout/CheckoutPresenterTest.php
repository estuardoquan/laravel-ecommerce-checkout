<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\CheckoutPresenter;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use PHPUnit\Framework\Attributes\Test;

class CheckoutPresenterTest extends CheckoutTestCase
{
    #[Test]
    public function presents_the_order_with_server_computed_totals(): void
    {
        $order = $this->orderFor(User::factory()->create(), [
            [2, 3, ['10.00', '5.50']],
            [1, 1, ['19.99']],
        ]);

        $data = CheckoutPresenter::order($order->fresh());

        $this->assertSame($order->getKey(), $data['id']);
        $this->assertSame('pending', $data['status']);
        $this->assertSame('112.99', $data['total']);
        $this->assertNull($data['paid_at']);
        $this->assertNull($data['payment_method']);
        $this->assertNotNull($data['created_at']);
        $this->assertCount(2, $data['lines']);

        $line = $data['lines'][0];
        $this->assertSame(2, $line['quantity']);
        $this->assertSame(3, $line['product']['multiplier']);
        $this->assertSame(6, $line['units']);
        $this->assertSame('15.50', $line['unit_price']);
        $this->assertSame('93.00', $line['total']);
        $this->assertSame(['5.50', '10.00'], collect($line['plus'])->pluck('price')->sort()->values()->all());
    }

    #[Test]
    public function dates_are_iso_8601(): void
    {
        $order = $this->orderFor(User::factory()->create(), [], ['status' => 'paid', 'paid_at' => '2026-12-01 10:00:00']);

        $data = CheckoutPresenter::order($order->fresh());

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $data['created_at']);
        $this->assertStringStartsWith('2026-12-01T10:00:00', $data['paid_at']);
        $this->assertSame('paid', $data['status']);
    }

    #[Test]
    public function presents_only_the_address_fields(): void
    {
        $address = $this->addressFor(User::factory()->create(), ['line_2' => 'Apt 2', 'zip_code' => '01010']);

        $this->assertSame([
            'id' => $address->getKey(),
            'line_1' => $address->line_1,
            'line_2' => 'Apt 2',
            'city' => $address->city,
            'state' => $address->state,
            'country' => $address->country,
            'zip_code' => '01010',
        ], CheckoutPresenter::address($address));
    }
}
