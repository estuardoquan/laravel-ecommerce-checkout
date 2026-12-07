<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Requests;

use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdatePaymentMethodRequest extends CheckoutRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'card_number' => preg_replace('/[\s-]+/', '', (string) $this->input('card_number')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $year = (int) Carbon::now()->format('Y');

        return [
            'card_holder' => ['required', 'string', 'max:255'],
            'card_number' => ['required', 'digits_between:12,19'],
            'expiration_month' => ['required', 'integer', 'between:1,12'],
            'expiration_year' => ['required', 'integer', 'between:' . $year . ',' . ($year + 20)],
            'cvv' => ['required', 'digits_between:3,4'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['expiration_month', 'expiration_year'])) {
                    return;
                }

                $expires = Carbon::create((int) $this->input('expiration_year'), (int) $this->input('expiration_month'), 1)
                    ->endOfMonth();

                if ($expires->isPast()) {
                    $validator->errors()->add('expiration_month', 'The card has expired.');
                }
            },
        ];
    }

    public function card(): Card
    {
        return new Card(
            holder: (string) $this->validated('card_holder'),
            number: (string) $this->validated('card_number'),
            expirationMonth: (int) $this->validated('expiration_month'),
            expirationYear: (int) $this->validated('expiration_year'),
            cvv: (string) $this->validated('cvv'),
        );
    }
}
