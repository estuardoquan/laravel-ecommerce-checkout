<?php

namespace EQ\Laravel\Ecommerce\Checkout;

use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Model;

/**
 * Checkout state kept in the session, one entry per order.
 */
class CheckoutSession
{
    public function __construct(protected Session $session) {}

    public function paymentMethod(Model $order): ?PaymentMethod
    {
        $data = $this->session->get($this->key($order, 'payment_method'));

        return is_array($data) ? PaymentMethod::fromArray($data) : null;
    }

    public function putPaymentMethod(Model $order, PaymentMethod $paymentMethod): void
    {
        $this->session->put($this->key($order, 'payment_method'), $paymentMethod->toArray());
    }

    public function forgetPaymentMethod(Model $order): void
    {
        $this->session->forget($this->key($order, 'payment_method'));
    }

    /**
     * Keep the 3-D Secure challenge URL for the next request only.
     */
    public function flashAuthentication(Model $order, string $url): void
    {
        $this->session->flash($this->key($order, 'authentication'), ['url' => $url]);
    }

    /**
     * @return array{url: string}|null
     */
    public function authentication(Model $order): ?array
    {
        $data = $this->session->get($this->key($order, 'authentication'));

        return is_array($data) && isset($data['url']) ? ['url' => (string) $data['url']] : null;
    }

    public function forget(Model $order): void
    {
        $this->session->forget($this->key($order));
    }

    protected function key(Model $order, ?string $name = null): string
    {
        return 'ecommerce.checkout.' . $order->getKey() . ($name === null ? '' : '.' . $name);
    }
}
