<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PaymentPreview from '@/Components/Checkout/PaymentPreview.vue';
import { Button } from '@/Components/ui/button';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/Components/ui/select';
import { formatCardNumber } from '@/lib/checkout';
import type { CheckoutPaymentMethod } from '@/types/checkout';

const props = defineProps<{
    submitUrl: string;
    current: CheckoutPaymentMethod | null;
}>();

const emit = defineEmits<{
    continue: [];
}>();

const page = usePage();

const form = useForm({
    card_holder: '',
    card_number: '',
    expiration_month: '',
    expiration_year: '',
    cvv: '',
});

const now = new Date();
const currentYear = now.getFullYear();
// 1-based, like the month options and the server.
const currentMonth = now.getMonth() + 1;

const months = Array.from({ length: 12 }, (_, i) => i + 1);
const years = Array.from({ length: 21 }, (_, i) => currentYear + i);

/** A month earlier than the current one, in the current year, has expired. */
const monthDisabled = (month: number) => form.expiration_year === String(currentYear) && month < currentMonth;
const yearDisabled = (year: number) =>
    year === currentYear && form.expiration_month !== '' && Number(form.expiration_month) < currentMonth;

const cardNumber = computed({
    get: () => formatCardNumber(form.card_number),
    set: (value: string | number) => (form.card_number = String(value).replace(/\D/g, '').slice(0, 19)),
});

const cvv = computed({
    get: () => form.cvv,
    set: (value: string | number) => (form.cvv = String(value).replace(/\D/g, '').slice(0, 4)),
});

/** Gateway errors not tied to a field. */
const paymentError = computed(() => page.props.errors.payment);

function submit(): void {
    form.patch(props.submitUrl, {
        preserveScroll: true,
        preserveState: 'errors',
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <div class="space-y-6">
        <div v-if="current" class="flex items-center justify-between gap-4 rounded-md border p-3 text-sm">
            <div>
                <p class="font-medium">{{ current.holder }}</p>
                <p class="text-muted-foreground">{{ current.number }} · {{ current.expiration }}</p>
            </div>
            <Button type="button" @click="emit('continue')">Use this card</Button>
        </div>

        <PaymentPreview
            :holder="form.card_holder"
            :number="form.card_number"
            :month="form.expiration_month"
            :year="form.expiration_year"
        />

        <form class="space-y-6" @submit.prevent="submit">
            <FieldGroup>
                <Field :data-invalid="!!form.errors.card_holder">
                    <FieldLabel for="card_holder">Cardholder name</FieldLabel>
                    <Input
                        id="card_holder"
                        v-model="form.card_holder"
                        type="text"
                        autocomplete="cc-name"
                        placeholder="John Doe"
                        required
                        :aria-invalid="!!form.errors.card_holder"
                    />
                    <FieldError :errors="[form.errors.card_holder]" />
                </Field>

                <div class="grid grid-cols-[1fr_6rem] gap-4">
                    <Field :data-invalid="!!form.errors.card_number">
                        <FieldLabel for="card_number">Card number</FieldLabel>
                        <Input
                            id="card_number"
                            v-model="cardNumber"
                            type="text"
                            inputmode="numeric"
                            autocomplete="cc-number"
                            placeholder="1234 5678 9012 3456"
                            required
                            :aria-invalid="!!form.errors.card_number"
                        />
                        <FieldError :errors="[form.errors.card_number]" />
                    </Field>

                    <Field :data-invalid="!!form.errors.cvv">
                        <FieldLabel for="cvv">CVV</FieldLabel>
                        <Input
                            id="cvv"
                            v-model="cvv"
                            type="password"
                            inputmode="numeric"
                            autocomplete="cc-csc"
                            placeholder="123"
                            required
                            :aria-invalid="!!form.errors.cvv"
                        />
                        <FieldError :errors="[form.errors.cvv]" />
                    </Field>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:ml-auto sm:w-1/2">
                    <Field :data-invalid="!!form.errors.expiration_month">
                        <FieldLabel for="expiration_month">Month</FieldLabel>
                        <Select v-model="form.expiration_month">
                            <SelectTrigger id="expiration_month" class="w-full" :aria-invalid="!!form.errors.expiration_month">
                                <SelectValue placeholder="MM" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem
                                        v-for="month in months"
                                        :key="month"
                                        :value="String(month)"
                                        :disabled="monthDisabled(month)"
                                    >
                                        {{ String(month).padStart(2, '0') }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <FieldError :errors="[form.errors.expiration_month]" />
                    </Field>

                    <Field :data-invalid="!!form.errors.expiration_year">
                        <FieldLabel for="expiration_year">Year</FieldLabel>
                        <Select v-model="form.expiration_year">
                            <SelectTrigger id="expiration_year" class="w-full" :aria-invalid="!!form.errors.expiration_year">
                                <SelectValue placeholder="YYYY" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem
                                        v-for="year in years"
                                        :key="year"
                                        :value="String(year)"
                                        :disabled="yearDisabled(year)"
                                    >
                                        {{ year }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <FieldError :errors="[form.errors.expiration_year]" />
                    </Field>
                </div>
            </FieldGroup>

            <FieldError v-if="paymentError" :errors="[paymentError]" />

            <Button type="submit" class="w-full" :disabled="form.processing">
                {{ current ? 'Use this new card' : 'Continue' }}
            </Button>
        </form>
    </div>
</template>
