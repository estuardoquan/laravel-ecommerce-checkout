<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Unit\Payments\Gateways;

use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeStatus;
use EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\N1coGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use EQ\Laravel\Ecommerce\Checkout\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class N1coGatewayTest extends TestCase
{
    private const CONFIG = [
        'url' => 'https://n1co.test/api/',
        'client_id' => 'client',
        'client_secret' => 'secret',
        'timeout' => 5,
    ];

    private const CUSTOMER = ['id' => 9, 'name' => 'Jane Doe', 'email' => 'jane@example.com'];

    private function gateway(array $config = self::CONFIG): N1coGateway
    {
        return new N1coGateway($config);
    }

    private function card(): Card
    {
        return new Card('Jane Doe', '4242424242424242', 3, 2031, '123');
    }

    private function charge(?string $authenticationId = null, ?string $zipCode = '01010'): Charge
    {
        $paymentMethod = new PaymentMethod('pm_1', 'Jane Doe', '**** **** **** 4242', '03/2031', 'VISA', 'Bank', 'GT');

        return new Charge(7, '112.99', 'GTQ', 'Jane Doe|7', $paymentMethod, 'GT-GU', $zipCode, $authenticationId);
    }

    private function fakeToken(array $more = []): void
    {
        Http::fake([
            'https://n1co.test/api/token' => Http::response(['tokenType' => 'Bearer', 'accessToken' => 'abc']),
            ...$more,
        ]);
    }

    #[Test]
    public function requires_url_client_id_and_client_secret(): void
    {
        Http::fake();

        foreach (['url', 'client_id', 'client_secret'] as $key) {
            try {
                $this->gateway([...self::CONFIG, $key => null])->charge($this->charge());
                $this->fail("PaymentException was not thrown without {$key}.");
            } catch (PaymentException $e) {
                $this->assertSame('The payment service is not configured.', $e->getMessage());
            }
        }

        Http::assertNothingSent();
    }

    #[Test]
    public function requests_a_token_with_the_client_credentials(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response(['status' => 'SUCCEEDED', 'id' => 'ch_1'])]);

        $this->gateway()->charge($this->charge());

        Http::assertSent(fn (Request $request) => $request->url() === 'https://n1co.test/api/token'
            && $request['clientId'] === 'client'
            && $request['clientSecret'] === 'secret');
    }

    #[Test]
    public function rejected_credentials_throw(): void
    {
        Http::fake(['https://n1co.test/api/token' => Http::response(['error' => 'invalid_client'], 401)]);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('The payment service rejected the credentials.');

        $this->gateway()->charge($this->charge());
    }

    #[Test]
    public function unreachable_service_throws(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('The payment service could not be reached.');

        $this->gateway()->charge($this->charge());
    }

    #[Test]
    public function creates_a_single_use_payment_method(): void
    {
        $this->fakeToken(['https://n1co.test/api/paymentmethods' => Http::response([
            'id' => 'pm_1',
            'bin' => ['brand' => 'VISA', 'issuerName' => 'Bank', 'countryCode' => 'GT'],
        ])]);

        $paymentMethod = $this->gateway()->createPaymentMethod($this->card(), self::CUSTOMER);

        $this->assertSame('pm_1', $paymentMethod->id);
        $this->assertSame('**** **** **** 4242', $paymentMethod->number);
        $this->assertSame('03/2031', $paymentMethod->expiration);
        $this->assertSame('VISA', $paymentMethod->brand);
        $this->assertSame('Bank', $paymentMethod->issuer);
        $this->assertSame('GT', $paymentMethod->countryCode);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://n1co.test/api/paymentmethods'
            && $request->hasHeader('Authorization', 'Bearer abc')
            && $request['customer'] === ['id' => 9, 'name' => 'Jane Doe', 'email' => 'jane@example.com', 'phoneNumber' => '000']
            && $request['card'] === [
                'number' => '4242424242424242',
                'expirationMonth' => '3',
                'expirationYear' => '2031',
                'cvv' => '123',
                'cardHolder' => 'Jane Doe',
                'singleUse' => true,
            ]);
    }

    #[Test]
    public function payment_method_errors_use_the_service_message(): void
    {
        $this->fakeToken(['https://n1co.test/api/paymentmethods' => Http::response(['error' => 'Card rejected'], 422)]);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('Card rejected');

        $this->gateway()->createPaymentMethod($this->card(), self::CUSTOMER);
    }

    #[Test]
    public function payment_method_errors_fall_back_to_the_first_listed_error(): void
    {
        $this->fakeToken(['https://n1co.test/api/paymentmethods' => Http::response(['errors' => ['card.number' => ['Invalid number']]], 422)]);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('Invalid number');

        $this->gateway()->createPaymentMethod($this->card(), self::CUSTOMER);
    }

    #[Test]
    public function charges_send_the_order_billing_info_and_card(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response(['status' => 'SUCCEEDED', 'id' => 'ch_1'])]);

        $result = $this->gateway()->charge($this->charge('auth_1'));

        $this->assertSame(ChargeStatus::Succeeded, $result->status);
        $this->assertSame('ch_1', $result->reference);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://n1co.test/api/charges'
            && $request->hasHeader('Authorization', 'Bearer abc')
            && $request['order'] === ['id' => 7, 'amount' => 112.99, 'description' => null, 'name' => 'Jane Doe|7']
            && $request['billingInfo'] === ['countryCode' => 'GT', 'stateCode' => 'GT-GU', 'zipCode' => '01010']
            && $request['cardId'] === 'pm_1'
            && $request['authenticationId'] === 'auth_1');
    }

    #[Test]
    public function missing_zip_code_is_sent_as_00000(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response(['status' => 'SUCCEEDED'])]);

        $this->gateway()->charge($this->charge(null, null));

        Http::assertSent(fn (Request $request) => $request->url() === 'https://n1co.test/api/charges'
            && $request['billingInfo']['zipCode'] === '00000');
    }

    #[Test]
    public function authentication_required_returns_the_challenge_url(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response([
            'status' => 'AUTHENTICATION_REQUIRED',
            'authentication' => ['url' => 'https://bank.test/3ds'],
        ])]);

        $result = $this->gateway()->charge($this->charge());

        $this->assertSame(ChargeStatus::AuthenticationRequired, $result->status);
        $this->assertSame('https://bank.test/3ds', $result->authenticationUrl);
    }

    #[Test]
    public function authentication_required_without_url_fails(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response(['status' => 'AUTHENTICATION_REQUIRED'])]);

        $result = $this->gateway()->charge($this->charge());

        $this->assertSame(ChargeStatus::Failed, $result->status);
        $this->assertSame('3-D Secure is not available.', $result->message);
    }

    #[Test]
    public function other_statuses_fail_with_the_service_message(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response(['status' => 'DECLINED', 'message' => 'Insufficient funds'])]);

        $result = $this->gateway()->charge($this->charge());

        $this->assertSame(ChargeStatus::Failed, $result->status);
        $this->assertSame('Insufficient funds', $result->message);
    }

    #[Test]
    public function other_statuses_without_message_fail_with_the_default_message(): void
    {
        $this->fakeToken(['https://n1co.test/api/charges' => Http::response(['status' => 'DECLINED'])]);

        $this->assertSame('The payment was declined.', $this->gateway()->charge($this->charge())->message);
    }
}
