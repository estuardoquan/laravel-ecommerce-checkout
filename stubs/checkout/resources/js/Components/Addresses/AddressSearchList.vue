<script setup lang="ts">
import { cn } from 'cn';

defineProps<{
    results: google.maps.places.Place[];
    selected: google.maps.places.Place | null;
    searching: boolean;
}>();

const emit = defineEmits<{
    select: [place: google.maps.places.Place];
}>();
</script>

<template>
    <ul v-if="results.length" class="divide-y">
        <li v-for="result in results" :key="result.id">
            <button
                type="button"
                :class="
                    cn(
                        'w-full p-3 text-left transition-colors hover:bg-muted/50',
                        selected?.id === result.id && 'bg-muted',
                    )
                "
                @click="emit('select', result)"
            >
                <p class="text-sm font-medium">{{ result.displayName }}</p>
                <p class="text-xs text-muted-foreground">{{ result.formattedAddress }}</p>
            </button>
        </li>
    </ul>
    <div v-else-if="!searching" class="p-3">
        <p class="text-sm font-medium">Search for an address or click on the map</p>
        <p class="text-xs text-muted-foreground">Then select a result</p>
    </div>
</template>
