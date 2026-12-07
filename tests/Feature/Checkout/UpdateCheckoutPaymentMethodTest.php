<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Checkout;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Tests\CheckoutTestCase;
use EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Payments\RecordingGateway;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class UpdateCheckoutPaymentMethodTest extends CheckoutTestCase
{
    private const CARD = [
        'card_holder' => 'Jane Doe',
        'card_number' => '4242 4242 4242 4242',
        'expiration_month' => '12',
        'expiration_year' => '2030',
        'cvv' => '123',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
    }

    private function key(int|string $order, string $name = 'payment_method'): string
    {
        return "ecommerce.checkout.{$order}.{$name}";
    }

    #[Test]
    public function stores_a_masked_payment_method_for_the_order(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), self::CARD)
            ->assertRedirect(route('checkout.show', $order))
            ->assertSessionHasNoErrors();

        $stored = session($this->key($order->getKey()));

        $this->assertStringStartsWith('fake_pm_4242_', $stored['id']);
        $this->assertSame('**** **** **** 4242', $stored['number']);
        $this->assertSame('12/2030', $stored['expiration']);
        $this->assertSame('Jane Doe', $stored['holder']);
        $this->assertStringNotContainsString('4242424242424242', json_encode(session()->all()));
        $this->assertArrayNotHasKey('cvv', $stored);
    }

    #[Test]
    public function sends_validated_card_fields_and_the_customer_to_the_gateway(): void
    {
        $gateway = new RecordingGateway;
        $this->app->instance(PaymentGateway::class, $gateway);

        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)->patch(route('checkout.payment.update', $order), [...self::CARD, 'extra' => 'ignored']);

        $this->assertCount(1, $gateway->paymentMethods);
        $card = $gateway->paymentMethods[0]['card'];
        $this->assertSame('4242424242424242', $card->number);
        $this->assertSame(12, $card->expirationMonth);
        $this->assertSame(2030, $card->expirationYear);
        $this->assertSame('123', $card->cvv);
        $this->assertSame([
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
        ], $gateway->paymentMethods[0]['customer']);
    }

    public static function invalidCards(): array
    {
        return [
            'missing holder' => [['card_holder' => ''], 'card_holder'],
            'short number' => [['card_number' => '42424242424'], 'card_number'],
            'long number' => [['card_number' => '42424242424242424242'], 'card_number'],
            'letters in number' => [['card_number' => '4242abcd42424242'], 'card_number'],
            'month 0' => [['expiration_month' => '0'], 'expiration_month'],
            'month 13' => [['expiration_month' => '13'], 'expiration_month'],
            'past year' => [['expiration_year' => '2025'], 'expiration_year'],
            'year too far' => [['expiration_year' => '2047'], 'expiration_year'],
            'short cvv' => [['cvv' => '12'], 'cvv'],
            'long cvv' => [['cvv' => '12345'], 'cvv'],
        ];
    }

    #[Test]
    #[DataProvider('invalidCards')]
    public function card_fields_are_validated(array $override, string $field): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), [...self::CARD, ...$override])
            ->assertSessionHasErrors($field);

        $this->assertNull(session($this->key($order->getKey())));
    }

    #[Test]
    public function cards_expiring_this_month_are_accepted(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), [...self::CARD, 'expiration_month' => '12', 'expiration_year' => '2026'])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function cards_that_expired_last_month_are_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), [...self::CARD, 'expiration_month' => '11', 'expiration_year' => '2026'])
            ->assertSessionHasErrors(['expiration_month' => 'The card has expired.']);
    }

    #[Test]
    public function gateway_field_errors_are_reported_on_the_field(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), [...self::CARD, 'card_number' => '4242424242424241'])
            ->assertSessionHasErrors(['card_number' => 'The card number is invalid.']);
    }

    #[Test]
    public function other_gateway_errors_are_reported_on_payment(): void
    {
        $gateway = new RecordingGateway;
        $gateway->throw = new PaymentException('The payment service could not be reached.');
        $this->app->instance(PaymentGateway::class, $gateway);

        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), self::CARD)
            ->assertSessionHasErrors(['payment' => 'The payment service could not be reached.']);
    }

    #[Test]
    public function card_number_and_cvv_are_not_flashed_to_the_session(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user)
            ->from(route('checkout.show', $order))
            ->patch(route('checkout.payment.update', $order), [...self::CARD, 'expiration_month' => '13'])
            ->assertSessionHasErrors('expiration_month');

        $this->assertSame('Jane Doe', session()->getOldInput('card_holder'));
        $this->assertNull(session()->getOldInput('card_number'));
        $this->assertNull(session()->getOldInput('cvv'));
    }

    #[Test]
    public function other_users_are_forbidden(): void
    {
        $order = $this->orderFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->patch(route('checkout.payment.update', $order), self::CARD)
            ->assertForbidden();
    }

    #[Test]
    public function paid_orders_are_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, [[1, 1, ['10.00']]], ['status' => 'paid']);

        $this->actingAs($user)
            ->patch(route('checkout.payment.update', $order), self::CARD)
            ->assertSessionHasErrors(['order' => 'This order has already been paid.']);

        $this->assertNull(session($this->key($order->getKey())));
    }

    #[Test]
    public function is_rate_limited_to_10_requests_per_minute(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $this->actingAs($user);

        for ($i = 0; $i < 10; $i++) {
            $this->patch(route('checkout.payment.update', $order), [])->assertRedirect();
        }

        $this->patch(route('checkout.payment.update', $order), [])->assertStatus(429);
    }
}
