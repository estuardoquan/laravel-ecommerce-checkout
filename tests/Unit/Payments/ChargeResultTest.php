<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments;

use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeResult;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ChargeResultTest extends TestCase
{
    #[Test]
    public function succeeded_keeps_the_gateway_reference(): void
    {
        $result = ChargeResult::succeeded('ch_1');

        $this->assertSame(ChargeStatus::Succeeded, $result->status);
        $this->assertSame('ch_1', $result->reference);
        $this->assertNull($result->authenticationUrl);
        $this->assertNull($result->message);
    }

    #[Test]
    public function authentication_required_keeps_the_challenge_url(): void
    {
        $result = ChargeResult::authenticationRequired('https://bank.test/3ds');

        $this->assertSame(ChargeStatus::AuthenticationRequired, $result->status);
        $this->assertSame('https://bank.test/3ds', $result->authenticationUrl);
    }

    #[Test]
    public function failed_keeps_the_message(): void
    {
        $result = ChargeResult::failed('Declined');

        $this->assertSame(ChargeStatus::Failed, $result->status);
        $this->assertSame('Declined', $result->message);
        $this->assertNull($result->reference);
    }
}
