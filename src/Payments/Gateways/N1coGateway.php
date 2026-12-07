<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments\Gateways;

use EQ\Laravel\Ecommerce\Checkout\Contracts\PaymentGateway;
use EQ\Laravel\Ecommerce\Checkout\Payments\Card;
use EQ\Laravel\Ecommerce\Checkout\Payments\Charge;
use EQ\Laravel\Ecommerce\Checkout\Payments\ChargeResult;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentException;
use EQ\Laravel\Ecommerce\Checkout\Payments\PaymentMethod;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * n1co payment API, as called by the V1 CheckoutController:
 * POST /token, POST /paymentmethods, POST /charges.
 */
class N1coGateway implements PaymentGateway
{
    /**
     * @param  array{url?: ?string, client_id?: ?string, client_secret?: ?string, timeout?: int}  $config
     */
    public function __construct(protected array $config = []) {}

    public function createPaymentMethod(Card $card, array $customer): PaymentMethod
    {
        $response = $this->send('/paymentmethods', [
            'customer' => [
                'id' => $customer['id'],
                'name' => $customer['name'] ?? null,
                'email' => $customer['email'] ?? null,
                'phoneNumber' => '000',
            ],
            'card' => [
                'number' => $card->number,
                'expirationMonth' => (string) $card->expirationMonth,
                'expirationYear' => (string) $card->expirationYear,
                'cvv' => $card->cvv,
                'cardHolder' => $card->holder,
                'singleUse' => true,
            ],
        ]);

        if ($response->failed() || blank($response->json('id'))) {
            throw new PaymentException($this->errorMessage($response, 'The card could not be added.'));
        }

        return new PaymentMethod(
            id: (string) $response->json('id'),
            holder: $card->holder,
            number: $card->masked(),
            expiration: $card->expiration(),
            brand: $response->json('bin.brand'),
            issuer: $response->json('bin.issuerName'),
            countryCode: $response->json('bin.countryCode'),
        );
    }

    public function charge(Charge $charge): ChargeResult
    {
        $response = $this->send('/charges', [
            'order' => [
                'id' => $charge->orderKey,
                'amount' => (float) $charge->amount,
                'description' => null,
                'name' => $charge->description,
            ],
            'billingInfo' => [
                'countryCode' => $charge->paymentMethod->countryCode,
                'stateCode' => $charge->billingState,
                'zipCode' => $charge->billingZipCode ?: '00000',
            ],
            'cardId' => $charge->paymentMethod->id,
            'authenticationId' => $charge->authenticationId,
        ]);

        return match ($response->json('status')) {
            'SUCCEEDED' => ChargeResult::succeeded($response->json('id')),
            'AUTHENTICATION_REQUIRED' => filled($response->json('authentication.url'))
                ? ChargeResult::authenticationRequired($response->json('authentication.url'))
                : ChargeResult::failed('3-D Secure is not available.'),
            default => ChargeResult::failed($this->errorMessage($response, 'The payment was declined.')),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function send(string $path, array $data): Response
    {
        $authorization = $this->authorization();

        try {
            return $this->client()
                ->withHeader('Authorization', $authorization)
                ->post($path, $data);
        } catch (ConnectionException $e) {
            throw new PaymentException('The payment service could not be reached.', previous: $e);
        }
    }

    protected function authorization(): string
    {
        foreach (['url', 'client_id', 'client_secret'] as $key) {
            if (blank($this->config[$key] ?? null)) {
                throw new PaymentException('The payment service is not configured.');
            }
        }

        try {
            $response = $this->client()->post('/token', [
                'clientId' => $this->config['client_id'],
                'clientSecret' => $this->config['client_secret'],
            ]);
        } catch (ConnectionException $e) {
            throw new PaymentException('The payment service could not be reached.', previous: $e);
        }

        if ($response->failed() || blank($response->json('accessToken'))) {
            throw new PaymentException('The payment service rejected the credentials.');
        }

        return trim(($response->json('tokenType') ?: 'Bearer') . ' ' . $response->json('accessToken'));
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) $this->config['url'], '/'))
            ->asJson()
            ->acceptJson()
            ->timeout($this->config['timeout'] ?? 30);
    }

    protected function errorMessage(Response $response, string $default): string
    {
        $error = $response->json('error') ?? $response->json('message');

        if (is_string($error) && $error !== '') {
            return $error;
        }

        $errors = Arr::flatten((array) $response->json('errors', []));

        return is_string($errors[0] ?? null) ? $errors[0] : $default;
    }
}
