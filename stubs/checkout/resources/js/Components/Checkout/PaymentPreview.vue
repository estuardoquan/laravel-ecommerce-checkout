<script setup lang="ts">
import { computed } from 'vue';
import { formatCardNumber } from '@/lib/checkout';

const props = defineProps<{
    holder: string;
    number: string;
    month: string;
    year: string;
}>();

const number = computed(() => formatCardNumber(props.number) || '#### #### #### ####');
const month = computed(() => (props.month ? props.month.padStart(2, '0') : 'MM'));
const year = computed(() => (props.year ? props.year.slice(-2) : 'YY'));
</script>

<template>
    <div
        class="relative mx-auto h-47.5 w-85 rounded-xl bg-linear-to-r from-blue-500 to-indigo-600 p-5 font-mono text-white shadow-lg"
        aria-hidden="true"
    >
        <div class="absolute top-5 left-5 h-10 w-12 rounded-md bg-gray-300"></div>

        <div class="mt-16 text-xl tracking-wider">{{ number }}</div>

        <div class="mt-6 flex justify-between">
            <div>
                <div class="text-xs">Cardholder</div>
                <div class="text-sm uppercase">{{ holder || 'JOHN DOE' }}</div>
            </div>
            <div>
                <div class="text-xs">Expires</div>
                <div class="text-sm">{{ month }} / {{ year }}</div>
            </div>
        </div>
    </div>
</template>
