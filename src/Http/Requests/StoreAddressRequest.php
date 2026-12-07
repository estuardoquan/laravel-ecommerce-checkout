<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Requests;

class StoreAddressRequest extends CheckoutRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'line_1' => ['required', 'string', 'max:255'],
            'line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:20'],
        ];
    }
}
