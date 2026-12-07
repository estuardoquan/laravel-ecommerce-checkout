<?php

namespace EQ\Laravel\Ecommerce\Checkout\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Resolves the {order} route parameter with config('ecommerce.models.order')
 * and allows only the order's owner.
 */
class CheckoutRequest extends FormRequest
{
    protected ?Model $checkoutOrder = null;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $this->checkoutOrder()->user()->is($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function checkoutOrder(): Model
    {
        if ($this->checkoutOrder !== null) {
            return $this->checkoutOrder;
        }

        $class = config('ecommerce.models.order');
        $value = $this->route('order');

        $order = $value instanceof Model ? $value : (new $class)->resolveRouteBinding($value);

        if ($order === null) {
            throw (new ModelNotFoundException)->setModel($class, [$value]);
        }

        return $this->checkoutOrder = $order;
    }
}
