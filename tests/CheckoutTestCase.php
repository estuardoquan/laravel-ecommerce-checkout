<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests;

use App\Models\User;
use EQ\Laravel\Ecommerce\Models\Address;
use EQ\Laravel\Ecommerce\Models\Order;
use EQ\Laravel\Ecommerce\Models\OrderDetail;
use EQ\Laravel\Ecommerce\Models\Plu;
use EQ\Laravel\Ecommerce\Models\Product;
use Inertia\ServiceProvider as InertiaServiceProvider;

/**
 * Package test case with the checkout routes (stubs/checkout/routes/checkout.php
 * under the "web" middleware group), a "login" route standing in for the one
 * laravel-auth installs (guests are redirected to route('login')), Inertia,
 * and a root view.
 */
abstract class CheckoutTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            InertiaServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $config = $app['config'];

        $config->set('view.paths', [
            __DIR__ . '/Fixtures/resources/views',
            ...$config->get('view.paths', []),
        ]);

        // assertInertia()->component() checks the page stub exists.
        $config->set('inertia.pages.paths', [__DIR__ . '/../stubs/checkout/resources/js/Pages']);
    }

    protected function defineWebRoutes($router): void
    {
        $router->get('login', fn () => 'login')->name('login');

        $router->group([], __DIR__ . '/../stubs/checkout/routes/checkout.php');
    }

    /**
     * Order owned by $user. Each line is [quantity, product multiplier, [PLU prices]].
     *
     * @param  array<int, array{0: int, 1: int, 2: array<int, string>}>  $lines
     */
    protected function orderFor(User $user, array $lines = [[1, 1, ['10.00']]], array $attributes = []): Order
    {
        $order = Order::factory()->for($user)->create($attributes);

        foreach ($lines as [$quantity, $multiplier, $prices]) {
            $product = Product::factory()->create(['multiplier' => $multiplier]);

            $detail = OrderDetail::factory()
                ->for($order)
                ->for($product)
                ->create(['quantity' => $quantity]);

            foreach ($prices as $price) {
                $detail->plus()->attach(Plu::factory()->create(['price' => $price]));
            }
        }

        return $order;
    }

    protected function addressFor(User $user, array $attributes = []): Address
    {
        return Address::factory()->for($user, 'addressable')->create($attributes);
    }

    /**
     * Session data for a payment method stored by PaymentMethodController.
     *
     * @return array<string, array<string, string|null>>
     */
    protected function paymentMethodSession(Order $order, string $id = 'fake_pm_4242_testtesttesttest'): array
    {
        return [
            'ecommerce.checkout.' . $order->getKey() . '.payment_method' => [
                'id' => $id,
                'holder' => 'Jane Doe',
                'number' => '**** **** **** ' . substr($id, strlen('fake_pm_'), 4),
                'expiration' => '12/2030',
                'brand' => 'VISA',
                'issuer' => 'Fake Bank',
                'country_code' => 'GT',
            ],
        ];
    }

    /**
     * Order with items, an attached address and a payment method in the session.
     *
     * @return array{0: User, 1: Order}
     */
    protected function readyToPay(string $paymentMethodId = 'fake_pm_4242_testtesttesttest', array $lines = [[1, 1, ['10.00']]]): array
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, $lines);
        $order->addresses()->attach($this->addressFor($user, ['state' => 'GT-GU', 'zip_code' => '01010']));

        $this->actingAs($user)->withSession($this->paymentMethodSession($order, $paymentMethodId));

        return [$user, $order];
    }
}
