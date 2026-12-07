<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticationFrame from '@/Components/Checkout/AuthenticationFrame.vue';
import { Button } from '@/Components/ui/button';
import { FieldError } from '@/Components/ui/field';
import { Separator } from '@/Components/ui/separator';
import { formatCurrency, formatDate } from '@/lib/checkout';
import type {
    CheckoutAddress,
    CheckoutAuthentication,
    CheckoutOrder,
    CheckoutPaymentMethod,
} from '@/types/checkout';

const props = defineProps<{
    order: CheckoutOrder;
    address: CheckoutAddress | null;
    paymentMethod: CheckoutPaymentMethod | null;
    authentication: CheckoutAuthentication | null;
    currency: string;
    approveUrl: string;
}>();

const emit = defineEmits<{
    step: [step: number];
}>();

const page = usePage();

const form = useForm<{ authentication_id: string | null }>({
    authentication_id: null,
});

const challenge = ref<CheckoutAuthentication | null>(props.authentication);
const challengeError = ref('');

const errors = computed(() =>
    [page.props.errors.order, page.props.errors.address, page.props.errors.payment, challengeError.value].filter(
        (error): error is string => !!error,
    ),
);

const disabled = computed(() => !props.address || !props.paymentMethod || form.processing || challenge.value !== null);

function submit(): void {
    challengeError.value = '';

    form.patch(props.approveUrl, {
        preserveScroll: true,
        preserveState: 'errors',
        onFinish: () => (form.authentication_id = null),
    });
}

function authenticated(id: string): void {
    challenge.value = null;
    form.authentication_id = id;
    submit();
}

function failed(message: string): void {
    challenge.value = null;
    challengeError.value = message;
}
</script>

<template>
    <div class="space-y-6">
        <p>Check the details below before paying.</p>
        <Separator />

        <section class="space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold">Address</h3>
                <Button type="button" variant="link" size="sm" @click="emit('step', 1)">Change</Button>
            </div>
            <div v-if="address" class="text-sm text-muted-foreground">
                <p>{{ address.line_1 }}</p>
                <p v-if="address.line_2">{{ address.line_2 }}</p>
                <p>{{ [address.city, address.state, address.country, address.zip_code].filter(Boolean).join(', ') }}</p>
            </div>
            <p v-else class="text-sm text-destructive">Add an address.</p>
        </section>

        <section class="space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold">Payment</h3>
                <Button type="button" variant="link" size="sm" @click="emit('step', 2)">Change</Button>
            </div>
            <div v-if="paymentMethod" class="flex items-end justify-between text-sm text-muted-foreground">
                <div>
                    <p>{{ paymentMethod.holder }}</p>
                    <p>{{ paymentMethod.number }}</p>
                    <p>{{ paymentMethod.expiration }}</p>
                </div>
                <div class="text-right">
                    <p v-if="paymentMethod.brand">{{ paymentMethod.brand }}</p>
                    <p v-if="paymentMethod.issuer">{{ paymentMethod.issuer }}</p>
                    <p v-if="paymentMethod.country_code">{{ paymentMethod.country_code }}</p>
                </div>
            </div>
            <p v-else class="text-sm text-destructive">Add a payment method.</p>
        </section>

        <Separator />

        <section class="space-y-3 text-sm">
            <p>
                <span class="font-semibold">Order:</span>
                <span class="text-muted-foreground"> {{ order.id }}</span>
            </p>
            <p v-if="order.created_at">
                <span class="font-semibold">Created:</span>
                <span class="text-muted-foreground"> {{ formatDate(order.created_at) }}</span>
            </p>
        </section>

        <ul class="divide-y rounded-md border">
            <li v-for="line in order.lines" :key="line.id" class="flex items-end justify-between gap-4 p-4">
                <div class="text-sm">
                    <p class="font-medium">{{ line.product.name }}</p>
                    <p v-for="plu in line.plus" :key="plu.id" class="text-muted-foreground">sku: {{ plu.sku }}</p>
                </div>
                <p class="shrink-0 text-sm">
                    <span class="text-muted-foreground">x{{ line.units }}</span>
                    {{ formatCurrency(line.total, currency) }}
                </p>
            </li>
        </ul>

        <p class="flex justify-between text-base font-semibold">
            <span>Total</span>
            <span>{{ formatCurrency(order.total, currency) }}</span>
        </p>

        <FieldError v-if="errors.length" :errors="errors" />

        <Button type="button" class="w-full" :disabled="disabled" @click="submit">
            {{ form.processing ? 'Processing…' : `Pay ${formatCurrency(order.total, currency)}` }}
        </Button>

        <AuthenticationFrame v-if="challenge" :url="challenge.url" @authenticated="authenticated" @failed="failed" />
    </div>
</template>
