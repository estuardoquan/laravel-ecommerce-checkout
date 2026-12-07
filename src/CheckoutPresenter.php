<?php

namespace EQ\Laravel\Ecommerce\Checkout;

use EQ\Laravel\Ecommerce\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * Props for the Checkout/Show page.
 */
class CheckoutPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function order(Model $order): array
    {
        $order->loadMissing(['orderDetails.product', 'orderDetails.plus']);

        return [
            'id' => $order->getKey(),
            'status' => $order->status->value,
            'created_at' => $order->created_at?->toIso8601String(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'total' => $order->total(),
            'payment_method' => $order->payment_method,
            'lines' => $order->orderDetails->map(fn (Model $detail) => [
                'id' => $detail->getKey(),
                'product' => [
                    'id' => $detail->product?->getKey(),
                    'name' => $detail->product?->name,
                    'multiplier' => (int) ($detail->product?->multiplier ?? 1),
                ],
                'quantity' => $detail->quantity,
                'units' => $detail->units(),
                'unit_price' => Money::format($detail->unitPriceInCents()),
                'total' => Money::format($detail->totalInCents()),
                'plus' => $detail->plus->map(fn (Model $plu) => [
                    'id' => $plu->getKey(),
                    'sku' => $plu->sku,
                    'slug' => $plu->slug,
                    'price' => Money::format(Money::toCents($plu->price)),
                ])->values(),
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function address(Model $address): array
    {
        return [
            'id' => $address->getKey(),
            'line_1' => $address->line_1,
            'line_2' => $address->line_2,
            'city' => $address->city,
            'state' => $address->state,
            'country' => $address->country,
            'zip_code' => $address->zip_code,
        ];
    }
}
