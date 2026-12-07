<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Controllers;

use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\Concerns\ValidatesOrderState;
use EQ\Laravel\Ecommerce\Checkout\Http\Requests\SelectAddressRequest;
use EQ\Laravel\Ecommerce\Checkout\Http\Requests\StoreAddressRequest;
use Illuminate\Http\RedirectResponse;

class AddressController extends Controller
{
    use ValidatesOrderState;

    /**
     * Save a new address to the customer's address book and use it for the order.
     */
    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $order = $request->checkoutOrder();

        $this->ensurePending($order);

        $address = new (config('ecommerce.models.address'))($request->validated());
        $address->addressable()->associate($request->user());
        $address->save();

        $order->addresses()->sync([$address->getKey()]);

        return to_route('checkout.show', $order->getKey());
    }

    /**
     * Use one of the customer's saved addresses for the order.
     */
    public function update(SelectAddressRequest $request): RedirectResponse
    {
        $order = $request->checkoutOrder();

        $this->ensurePending($order);

        $order->addresses()->sync([$request->validated('address_id')]);

        return to_route('checkout.show', $order->getKey());
    }
}
