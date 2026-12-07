<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments;

use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CardTest extends TestCase
{
    private function card(): Card
    {
        return new Card('Jane Doe', '4242424242424242', 3, 2031, '987');
    }

    #[Test]
    public function masked_number_shows_only_the_last_four_digits(): void
    {
        $this->assertSame('4242', $this->card()->lastFour());
        $this->assertSame('**** **** **** 4242', $this->card()->masked());
    }

    #[Test]
    public function expiration_is_formatted_as_month_and_four_digit_year(): void
    {
        $this->assertSame('03/2031', $this->card()->expiration());
    }

    #[Test]
    public function debug_output_hides_the_number_and_cvv(): void
    {
        $output = print_r($this->card(), true);

        $this->assertStringNotContainsString('4242424242424242', $output);
        $this->assertStringNotContainsString('987', $output);
        $this->assertStringContainsString('**** **** **** 4242', $output);
    }

    #[Test]
    public function number_and_cvv_are_sensitive_parameters(): void
    {
        $parameters = (new \ReflectionMethod(Card::class, '__construct'))->getParameters();
        $sensitive = array_map(
            fn (\ReflectionParameter $parameter) => $parameter->getName(),
            array_filter($parameters, fn (\ReflectionParameter $parameter) => $parameter->getAttributes(\SensitiveParameter::class) !== []),
        );

        $this->assertSame(['number', 'cvv'], array_values($sensitive));
    }
}
