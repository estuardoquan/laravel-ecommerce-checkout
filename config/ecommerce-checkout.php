<?php

return [

    /*
     * Key of the gateway in "gateways" used to add cards and charge orders.
     * "fake" refuses to run when APP_ENV is production.
     */

    'gateway' => env('ECOMMERCE_PAYMENT_GATEWAY', 'fake'),

    /*
     * ISO 4217 code used to display amounts on the checkout pages.
     */

    'currency' => env('ECOMMERCE_CURRENCY', 'GTQ'),

    /*
     * Where the customer is sent after a successful payment. "{order}" is
     * replaced with the order key. When null, the checkout page shows the
     * paid order.
     */

    'return_url' => env('ECOMMERCE_CHECKOUT_RETURN_URL'),

    'gateways' => [

        'fake' => [
            'class' => \EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\FakeGateway::class,
            'country_code' => null,
        ],

        'n1co' => [
            'class' => \EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\N1coGateway::class,
            'url' => env('N1CO_API_URL'),
            'client_id' => env('N1CO_CLIENT_ID'),
            'client_secret' => env('N1CO_CLIENT_SECRET'),
            'timeout' => 30,
        ],
    ],
];
