<script setup lang="ts">
import { cn } from 'cn';
import type { AddressTab } from '@/types/checkout';

defineProps<{
    tabs: AddressTab[];
}>();

const selected = defineModel<number>({ required: true });
</script>

<template>
    <div class="flex justify-center">
        <div class="inline-flex gap-1 rounded-lg bg-muted p-1" role="tablist">
            <button
                v-for="(tab, i) in tabs"
                :key="tab.label"
                type="button"
                role="tab"
                :aria-selected="selected === i"
                :disabled="tab.disabled"
                :class="
                    cn(
                        'flex items-center gap-1.5 rounded-md px-3.5 py-1.5 text-sm transition-colors disabled:opacity-50',
                        selected === i
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:bg-background/60 hover:text-foreground',
                    )
                "
                @click="selected = i"
            >
                <component :is="tab.icon" v-if="tab.icon" class="size-4" />
                <span>{{ tab.label }}</span>
            </button>
        </div>
    </div>
</template>
