<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Requests;

class ApproveRequest extends CheckoutRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'authentication_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
