import type { Component } from 'vue';

export type Key = number | string;

export type OrderStatus = 'pending' | 'paid';

export interface CheckoutPlu {
    id: Key;
    sku: string;
    slug: string | null;
    price: string;
}

export interface CheckoutLine {
    id: Key;
    product: {
        id: Key | null;
        name: string | null;
        multiplier: number;
    };
    quantity: number;
    units: number;
    unit_price: string;
    total: string;
    plus: CheckoutPlu[];
}

export interface CheckoutPaymentMethod {
    holder: string;
    number: string;
    expiration: string;
    brand: string | null;
    issuer: string | null;
    country_code: string | null;
}

export interface CheckoutOrder {
    id: Key;
    status: OrderStatus;
    created_at: string | null;
    paid_at: string | null;
    total: string;
    payment_method: CheckoutPaymentMethod | null;
    lines: CheckoutLine[];
}

export interface CheckoutAddress {
    id: Key;
    line_1: string;
    line_2: string | null;
    city: string;
    state: string;
    country: string;
    zip_code: string | null;
}

export interface CheckoutAuthentication {
    url: string;
}

export interface CheckoutPageProps {
    order: CheckoutOrder;
    addresses: CheckoutAddress[];
    selectedAddressId: Key | null;
    paymentMethod: CheckoutPaymentMethod | null;
    authentication: CheckoutAuthentication | null;
    currency: string;
    returnUrl: string | null;
    [key: string]: unknown;
}

/**
 * Address fields filled from a Google Maps place.
 */
export interface AddressDraft {
    line_1: string;
    line_2: string;
    city: string;
    state: string;
    country: string;
    zip_code: string;
}

export interface AddressTab {
    label: string;
    icon?: Component;
    disabled?: boolean;
}

export interface CheckoutStep {
    title: string;
    description: string;
    icon: Component;
}
