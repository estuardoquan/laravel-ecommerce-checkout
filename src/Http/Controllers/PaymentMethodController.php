<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Controllers;

use EQ\Laravel\Ecommerce\Checkout\CheckoutSession;
use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\Concerns\ValidatesOrderState;
use EQ\Laravel\Ecommerce\Checkout\Http\Requests\UpdatePaymentMethodRequest;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use Illuminate\Http\RedirectResponse;

class PaymentMethodController extends Controller
{
    use ValidatesOrderState;

    /**
     * Register the card with the gateway. Only the gateway's reference and the
     * masked details are kept, in the session, for this order.
     */
    public function update(UpdatePaymentMethodRequest $request, PaymentGateway $gateway): RedirectResponse
    {
        $order = $request->checkoutOrder();
        $user = $request->user();

        $this->ensurePending($order);

        try {
            $paymentMethod = $gateway->createPaymentMethod($request->card(), [
                'id' => $user->getKey(),
                'name' => $user->getAttribute('name'),
                'email' => $user->getAttribute('email'),
            ]);
        } catch (PaymentException $e) {
            throw $this->paymentError($e);
        }

        (new CheckoutSession($request->session()))->putPaymentMethod($order, $paymentMethod);

        return to_route('checkout.show', $order->getKey());
    }
}
