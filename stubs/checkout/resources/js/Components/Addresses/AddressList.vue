<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { CheckoutAddress, Key } from '@/types/checkout';

defineProps<{
    addresses: CheckoutAddress[];
    selectedId: Key | null;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    select: [id: Key];
}>();
</script>

<template>
    <ul v-if="addresses.length" class="flex flex-col divide-y rounded-md border">
        <li v-for="address in addresses" :key="address.id">
            <button
                type="button"
                class="flex w-full items-center justify-between gap-4 p-3 text-left transition-colors hover:bg-muted/50 disabled:pointer-events-none disabled:opacity-50"
                :disabled="disabled"
                :aria-pressed="address.id === selectedId"
                @click="emit('select', address.id)"
            >
                <div class="text-sm">
                    <p class="font-medium">{{ address.line_1 }}</p>
                    <p v-if="address.line_2" class="text-muted-foreground">{{ address.line_2 }}</p>
                    <p class="text-muted-foreground">
                        {{ [address.city, address.state, address.country, address.zip_code].filter(Boolean).join(', ') }}
                    </p>
                </div>
                <Check v-if="address.id === selectedId" class="size-5 shrink-0 text-primary" />
            </button>
        </li>
    </ul>
    <p v-else class="py-6 text-center text-sm text-muted-foreground">
        No saved addresses. Add a new one.
    </p>
</template>
