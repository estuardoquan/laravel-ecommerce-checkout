<script setup lang="ts">
import { Search } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { Input } from '@/Components/ui/input';
import { Spinner } from '@/Components/ui/spinner';

defineProps<{
    searching: boolean;
}>();

const emit = defineEmits<{
    search: [value: string];
}>();

const finished = useDebounceFn((value: string | number) => emit('search', String(value).trim()), 500);
</script>

<template>
    <div class="relative">
        <Input
            type="search"
            placeholder="Ex: 15 calle 21-43 zona 10 Guatemala"
            class="pl-9"
            @update:model-value="finished"
        />
        <span class="absolute inset-y-0 start-0 flex items-center px-2.5 text-muted-foreground">
            <Spinner v-if="searching" />
            <Search v-else class="size-4" />
        </span>
    </div>
</template>
