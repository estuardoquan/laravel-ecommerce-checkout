<?php

namespace EQ\Laravel\Ecommerce\Checkout\Payments;

enum ChargeStatus: string
{
    case Succeeded = 'succeeded';
    case AuthenticationRequired = 'authentication_required';
    case Failed = 'failed';
}
