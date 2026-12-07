<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\Test;

class FakeAuthenticationTest extends CheckoutTestCase
{
    protected function usesN1coGateway($app): void
    {
        $app['config']->set('ecommerce-checkout.gateway', 'n1co');
    }

    #[Test]
    public function owner_sees_the_fake_challenge_page(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $response = $this->actingAs($user)
            ->get(route('checkout.fake-authentication', $order))
            ->assertOk()
            ->assertSee('Fake gateway challenge for order ' . $order->getKey(), false)
            ->assertSee('data-status="SUCCESS"', false)
            ->assertSee('data-status="FAILED"', false)
            ->assertSee('window.parent.postMessage', false);

        $this->assertMatchesRegularExpression('/"fake_auth_[A-Za-z0-9]{24}"/', $response->getContent());
    }

    #[Test]
    public function other_users_are_forbidden(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('checkout.fake-authentication', $order))
            ->assertForbidden();
    }

    #[Test]
    public function guests_are_rejected(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->get(route('checkout.fake-authentication', $order))->assertRedirect(route('login'));
    }

    #[Test]
    #[DefineEnvironment('usesN1coGateway')]
    public function route_is_not_registered_for_other_gateways(): void
    {
        $this->assertFalse(Route::has('checkout.fake-authentication'));
        $this->assertTrue(Route::has('checkout.approve'));
    }
}
