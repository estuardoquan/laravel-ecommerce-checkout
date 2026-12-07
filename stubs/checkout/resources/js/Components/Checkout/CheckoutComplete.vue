<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/Components/ui/card';
import { formatCurrency, formatDate } from '@/lib/checkout';
import type { CheckoutOrder } from '@/types/checkout';

defineProps<{
    order: CheckoutOrder;
    currency: string;
    returnUrl: string | null;
}>();
</script>

<template>
    <Card class="mx-auto max-w-lg">
        <CardHeader class="items-center text-center">
            <CircleCheck class="mx-auto size-10 text-primary" />
            <CardTitle>Payment received</CardTitle>
            <CardDescription>Order {{ order.id }}</CardDescription>
        </CardHeader>
        <CardContent class="space-y-2 text-sm">
            <p class="flex justify-between">
                <span class="text-muted-foreground">Total</span>
                <span class="font-medium">{{ formatCurrency(order.total, currency) }}</span>
            </p>
            <p v-if="order.paid_at" class="flex justify-between">
                <span class="text-muted-foreground">Paid</span>
                <span>{{ formatDate(order.paid_at) }}</span>
            </p>
            <p v-if="order.payment_method" class="flex justify-between">
                <span class="text-muted-foreground">Card</span>
                <span>{{ order.payment_method.number }}</span>
            </p>
        </CardContent>
        <CardFooter class="justify-center">
            <Button v-if="returnUrl" as="a" :href="returnUrl">Back to the store</Button>
            <Button v-else as-child>
                <Link :href="route('dashboard')">Go to dashboard</Link>
            </Button>
        </CardFooter>
    </Card>
</template>
