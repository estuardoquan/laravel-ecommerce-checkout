<script setup lang="ts">
import { BookUser, CreditCard, ShoppingBag } from '@lucide/vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AddressContainer from '@/Components/Addresses/AddressContainer.vue';
import CheckoutComplete from '@/Components/Checkout/CheckoutComplete.vue';
import CheckoutPayment from '@/Components/Checkout/CheckoutPayment.vue';
import CheckoutStepper from '@/Components/Checkout/CheckoutStepper.vue';
import CheckoutSummary from '@/Components/Checkout/CheckoutSummary.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { CheckoutPageProps, CheckoutStep } from '@/types/checkout';

const props = defineProps<CheckoutPageProps>();

const page = usePage();

const steps: CheckoutStep[] = [
    { title: 'Address', icon: BookUser, description: 'Add address information' },
    { title: 'Payment', icon: CreditCard, description: 'Add payment information' },
    { title: 'Checkout', icon: ShoppingBag, description: 'Confirm your order' },
];

const address = computed(() => props.addresses.find((a) => a.id === props.selectedAddressId) ?? null);

/** Highest step that can be opened: payment needs an address, checkout needs both. */
const available = computed(() => (!address.value ? 1 : !props.paymentMethod ? 2 : 3));

// The page is mounted again after every successful action; it opens on the first step still missing.
const step = ref(available.value);

const addressUrl = computed(() => ({
    store: route('checkout.address.store', props.order.id),
    select: route('checkout.address.update', props.order.id),
}));
</script>

<template>
    <Head title="Checkout" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl leading-tight font-semibold text-gray-800 dark:text-gray-200">Checkout</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="bg-card p-3 text-card-foreground shadow-sm sm:rounded-lg">
                    <CheckoutComplete
                        v-if="order.status === 'paid'"
                        class="my-6"
                        :order="order"
                        :currency="currency"
                        :return-url="returnUrl"
                    />

                    <template v-else>
                        <CheckoutStepper v-model="step" :steps="steps" :available="available" />

                        <div class="p-3">
                            <AddressContainer
                                v-if="step === 1"
                                class="m-auto md:w-2/3 2xl:w-1/2"
                                :addresses="addresses"
                                :selected-id="selectedAddressId"
                                :store-url="addressUrl.store"
                                :select-url="addressUrl.select"
                                :error="page.props.errors.address_id"
                                @selected="step = 2"
                            />

                            <CheckoutPayment
                                v-if="step === 2"
                                class="m-auto md:w-1/2 2xl:w-1/3"
                                :submit-url="route('checkout.payment.update', order.id)"
                                :current="paymentMethod"
                                @continue="step = 3"
                            />

                            <CheckoutSummary
                                v-if="step === 3"
                                class="m-auto md:w-2/3 2xl:w-1/3"
                                :order="order"
                                :address="address"
                                :payment-method="paymentMethod"
                                :authentication="authentication"
                                :currency="currency"
                                :approve-url="route('checkout.approve', order.id)"
                                @step="(value) => (step = value)"
                            />
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
