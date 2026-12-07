<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Controllers;

use EQ\Laravel\Ecommerce\Checkout\CheckoutPresenter;
use EQ\Laravel\Ecommerce\Checkout\CheckoutSession;
use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\Concerns\ValidatesOrderState;
use EQ\Laravel\Ecommerce\Checkout\Http\Requests\ApproveRequest;
use EQ\Laravel\Ecommerce\Checkout\Http\Requests\CheckoutRequest;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeResult;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeStatus;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutController extends Controller
{
    use ValidatesOrderState;

    public function show(CheckoutRequest $request): Response
    {
        $order = $request->checkoutOrder();
        $user = $request->user();
        $session = new CheckoutSession($request->session());

        $selected = $order->addresses()->first();

        $addresses = config('ecommerce.models.address')::query()
            ->whereMorphedTo('addressable', $user)
            ->latest()
            ->get();

        return Inertia::render('Checkout/Show', [
            'order' => CheckoutPresenter::order($order),
            'addresses' => $addresses->map(fn (Model $address) => CheckoutPresenter::address($address))->values(),
            'selectedAddressId' => $selected?->getKey(),
            'paymentMethod' => $session->paymentMethod($order)?->details(),
            'authentication' => $session->authentication($order),
            'currency' => config('ecommerce-checkout.currency'),
            'returnUrl' => $this->returnUrl($order),
        ]);
    }

    /**
     * Charge the order with the payment method and address chosen in the
     * earlier steps. Called again with authentication_id after 3-D Secure.
     */
    public function approve(ApproveRequest $request, PaymentGateway $gateway): SymfonyResponse
    {
        $order = $request->checkoutOrder();
        $session = new CheckoutSession($request->session());

        $this->ensurePayable($order);

        $paymentMethod = $session->paymentMethod($order) ?? throw ValidationException::withMessages([
            'payment' => 'Add a payment method before paying.',
        ]);

        $address = $order->addresses()->first() ?? throw ValidationException::withMessages([
            'address' => 'Select an address before paying.',
        ]);

        // One charge at a time per order; the status is checked again inside the lock.
        $lock = Cache::lock('ecommerce:checkout:' . $order->getKey(), 120);

        if (! $lock->get()) {
            throw ValidationException::withMessages([
                'payment' => 'A payment for this order is already being processed.',
            ]);
        }

        try {
            $order->refresh();

            $this->ensurePayable($order);

            $result = $gateway->charge(new Charge(
                orderKey: $order->getKey(),
                amount: $order->total(),
                currency: (string) config('ecommerce-checkout.currency'),
                description: $request->user()->getAttribute('name') . '|' . $order->getKey(),
                paymentMethod: $paymentMethod,
                billingState: $address->state,
                billingZipCode: $address->zip_code,
                authenticationId: $request->validated('authentication_id'),
            ));

            if ($result->status === ChargeStatus::Succeeded) {
                $order->forceFill([
                    'status' => OrderStatus::Paid,
                    'paid_at' => now(),
                    'payment_method' => $paymentMethod->details(),
                    'payment_reference' => $result->reference,
                ])->save();
            }
        } catch (PaymentException $e) {
            throw $this->paymentError($e);
        } finally {
            $lock->release();
        }

        return match ($result->status) {
            ChargeStatus::Succeeded => $this->paid($session, $order),
            ChargeStatus::AuthenticationRequired => $this->authenticationRequired($session, $order, $result),
            ChargeStatus::Failed => $this->failed($session, $order, $result),
        };
    }

    protected function paid(CheckoutSession $session, Model $order): SymfonyResponse
    {
        $session->forget($order);

        $url = $this->returnUrl($order);

        return $url !== null
            ? Inertia::location($url)
            : to_route('checkout.show', $order->getKey());
    }

    protected function authenticationRequired(CheckoutSession $session, Model $order, ChargeResult $result): SymfonyResponse
    {
        $session->flashAuthentication($order, (string) $result->authenticationUrl);

        return to_route('checkout.show', $order->getKey());
    }

    /**
     * @throws ValidationException
     */
    protected function failed(CheckoutSession $session, Model $order, ChargeResult $result): never
    {
        // Payment methods are single use; the customer enters the card again.
        $session->forgetPaymentMethod($order);

        throw ValidationException::withMessages([
            'payment' => $result->message ?? 'The payment was declined.',
        ]);
    }

    protected function returnUrl(Model $order): ?string
    {
        $url = config('ecommerce-checkout.return_url');

        return filled($url) ? str_replace('{order}', rawurlencode((string) $order->getKey()), $url) : null;
    }
}
