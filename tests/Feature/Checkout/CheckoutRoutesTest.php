<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\AddressController;
use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\CheckoutController;
use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\FakeAuthenticationController;
use EQ\Laravel\Ecommerce\Checkout\Http\Controllers\PaymentMethodController;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CheckoutRoutesTest extends CheckoutTestCase
{
    public static function routes(): array
    {
        return [
            'show' => ['checkout.show', 'GET', 'checkout/{order}', CheckoutController::class . '@show', false],
            'address.store' => ['checkout.address.store', 'POST', 'checkout/{order}/address', AddressController::class . '@store', false],
            'address.update' => ['checkout.address.update', 'PATCH', 'checkout/{order}/address', AddressController::class . '@update', false],
            'payment.update' => ['checkout.payment.update', 'PATCH', 'checkout/{order}/payment', PaymentMethodController::class . '@update', true],
            'approve' => ['checkout.approve', 'PATCH', 'checkout/{order}/approve', CheckoutController::class . '@approve', true],
            'fake-authentication' => ['checkout.fake-authentication', 'GET', 'checkout/{order}/authentication', FakeAuthenticationController::class, false],
        ];
    }

    #[Test]
    #[DataProvider('routes')]
    public function route_is_registered(string $name, string $method, string $uri, string $action, bool $throttled): void
    {
        $route = Route::getRoutes()->getByName($name);

        $this->assertNotNull($route, "Route [{$name}] is not registered.");
        $this->assertContains($method, $route->methods());
        $this->assertSame($uri, $route->uri());
        $this->assertSame($action, $route->getActionName());

        $middleware = $route->gatherMiddleware();

        $this->assertContains('web', $middleware);
        $this->assertContains('auth', $middleware);
        $this->assertSame($throttled, in_array('throttle:10,1', $middleware, true));
    }
}
