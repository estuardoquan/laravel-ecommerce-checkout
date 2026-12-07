<?php

namespace EQ\Laravel\Ecommerce\Checkout;

use EQ\Laravel\Ecommerce\Checkout\Commands\InitCommand;
use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class CheckoutServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/ecommerce-checkout.php',
            'ecommerce-checkout'
        );

        $this->registerPaymentGateway();
    }

    public function boot(): void
    {
        $this->offerPublishing();

        $this->registerCommands();

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'ecommerce-checkout');

        $this->keepCardDataOutOfSession();
    }

    protected function offerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/ecommerce-checkout.php' => config_path('ecommerce-checkout.php'),
        ], 'ecommerce-checkout-config');
    }

    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            InitCommand::class,
        ]);
    }

    protected function registerPaymentGateway(): void
    {
        $this->app->bind(PaymentGateway::class, function ($app) {
            $name = $app['config']->get('ecommerce-checkout.gateway');
            $config = $app['config']->get("ecommerce-checkout.gateways.{$name}");

            if (! is_array($config) || empty($config['class'])) {
                throw new InvalidArgumentException("Payment gateway [{$name}] is not configured in ecommerce-checkout.gateways.");
            }

            return $app->make($config['class'], ['config' => $config]);
        });
    }

    /**
     * A failed validation flashes the request input to the session; the card
     * number and CVV must not be part of it.
     */
    protected function keepCardDataOutOfSession(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function ($handler) {
            if (method_exists($handler, 'dontFlash')) {
                $handler->dontFlash(['card_number', 'cvv']);
            }
        });
    }
}
