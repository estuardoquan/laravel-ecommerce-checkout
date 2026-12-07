<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Requests;

use Illuminate\Validation\Rule;

class SelectAddressRequest extends CheckoutRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $address = new (config('ecommerce.models.address'));

        return [
            'address_id' => [
                'required',
                // Only addresses owned by the current user.
                Rule::exists(config('ecommerce.models.address'), $address->getKeyName())
                    ->where('model_type', $user->getMorphClass())
                    ->where('model_id', $user->getKey()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'address_id.exists' => 'The selected address is not one of your addresses.',
        ];
    }
}
