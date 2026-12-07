<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Controllers\Concerns;

use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

trait ValidatesOrderState
{
    /**
     * @throws ValidationException
     */
    protected function ensurePending(Model $order): void
    {
        if ($order->isPaid()) {
            throw ValidationException::withMessages([
                'order' => 'This order has already been paid.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    protected function ensurePayable(Model $order): void
    {
        $this->ensurePending($order);

        if ($order->totalInCents() <= 0) {
            throw ValidationException::withMessages([
                'order' => 'This order has nothing to pay for.',
            ]);
        }
    }

    protected function paymentError(PaymentException $e): ValidationException
    {
        return ValidationException::withMessages([
            $e->field ?? 'payment' => $e->getMessage(),
        ]);
    }
}
