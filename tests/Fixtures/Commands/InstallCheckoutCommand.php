<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Commands;

use EQ\Laravel\Ecommerce\Checkout\Commands\InitCommand;

/**
 * Runs only InitCommand::installCheckout(), without vendor:publish.
 */
class InstallCheckoutCommand extends InitCommand
{
    protected $signature = 'ecommerce:test-install-checkout';

    public function handle(): int
    {
        $this->installCheckout();

        return self::SUCCESS;
    }
}
